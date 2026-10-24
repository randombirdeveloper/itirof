<?php

declare(strict_types=1);

namespace Tests\Unit\Config;

use App\Config\ConfigRepository;
use App\Config\EnvironmentLoader;
use App\Config\FileConfig;
use App\Config\FileLoader;
use App\Enums\ConfigKey;
use App\Enums\Environment;
use App\Enums\HttpStatus;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Enums\LogChannel;
use App\Exceptions\ConfigException;
use App\Exceptions\FileAccessException;
use PHPUnit\Framework\TestCase;

final class FileLoaderAndConfigTest extends TestCase
{
    public function test_file_loader_loads_allowed_files_and_blocks_path_traversal(): void
    {
        $loader = new FileLoader(new FileConfig());
        $configArray = $loader->loadPhpArray('config/app.php');

        self::assertSame('framework', $configArray[ConfigKey::APP_NAME->value]);
        self::assertTrue($loader->exists('config/app.php'));
        self::assertFalse($loader->exists('/etc/passwd'));

        try {
            $loader->readFile('../etc/passwd');
            self::fail('Expected traversal to be rejected');
        } catch (FileAccessException $exception) {
            self::assertSame(LangKey::ERROR_FILE_OUTSIDE_ROOT, $exception->langKey);
        }

        try {
            $loader->readFile('/etc/hosts');
            self::fail('Expected outside-root file to be rejected');
        } catch (FileAccessException $exception) {
            self::assertSame(LangKey::ERROR_FILE_OUTSIDE_ROOT, $exception->langKey);
        }
    }

    public function test_config_repository_and_base_enums_provide_typed_values_and_labels(): void
    {
        $envLoader = new EnvironmentLoader(overrides: ['CUSTOM_VAR' => 'value']);
        self::assertSame('value', $envLoader->get('CUSTOM_VAR'));

        $config = new ConfigRepository([
            ConfigKey::APP_ENV->value => Environment::TESTING->value,
            ConfigKey::SECURITY_RATE_LIMIT->value => '120',
            ConfigKey::APP_DEBUG->value => 'true',
        ]);

        self::assertSame(Environment::TESTING, $config->environment());
        self::assertSame(Locale::EN, $config->defaultLocale());
        self::assertSame(120, $config->getInt(ConfigKey::SECURITY_RATE_LIMIT));
        self::assertTrue($config->getBool(ConfigKey::APP_DEBUG));
        self::assertCount(2, $config->supportedLocales());

        self::assertSame(LangKey::HTTP_OK->value, HttpStatus::OK->label());
        self::assertSame(LangKey::LOG_CHANNEL_SECURITY->value, LogChannel::SECURITY->label());
        self::assertSame(LangKey::ENV_PRODUCTION->value, Environment::PRODUCTION->label());
        self::assertSame(LangKey::LOCALE_TR->value, Locale::TR->label());
        self::assertSame(LangKey::CONFIG_KEY_LABEL->value, ConfigKey::APP_NAME->label());

        try {
            new ConfigRepository([
                ConfigKey::APP_ENV->value => Environment::PRODUCTION->value,
                ConfigKey::APP_KEY->value => EnvironmentLoader::DEFAULT_APP_KEY,
                ConfigKey::DB_PASSWORD->value => 'prod-db-secret',
                ConfigKey::REDIS_PASSWORD->value => 'prod-redis-secret',
            ]);
            self::fail('Expected default app_key rejection in production');
        } catch (ConfigException $exception) {
            self::assertSame(LangKey::ERROR_CONFIG_INVALID, $exception->langKey);
        }

        try {
            new ConfigRepository([
                ConfigKey::APP_ENV->value => Environment::PRODUCTION->value,
                ConfigKey::APP_KEY->value => 'real-production-signing-key-at-least-32-bytes',
                ConfigKey::DB_PASSWORD->value => '',
                ConfigKey::REDIS_PASSWORD->value => 'prod-redis-secret',
            ]);
            self::fail('Expected empty db_password rejection in production');
        } catch (ConfigException $exception) {
            self::assertSame(LangKey::ERROR_CONFIG_INVALID, $exception->langKey);
        }
    }

    public function test_environment_loader_parses_dotenv_quotes_equals_and_precedence(): void
    {
        $tempRoot = sys_get_temp_dir() . '/itrf_dotenv_' . bin2hex(random_bytes(4));
        mkdir($tempRoot, 0775, true);
        $envFile = $tempRoot . '/.env';

        $dotEnvContent = implode("\n", [
            '',
            'PLAIN_VAL=from_dotenv',
            'DOUBLE_QUOTED="hello=world=1"',
            "SINGLE_QUOTED='single=val=='",
            'export EXPORTED_KEY="exported_value"',
            'OVERRIDE_ME=dotenv_level',
            'ENV_SUPER_ME=dotenv_level',
            'GETENV_ME=dotenv_level',
            'APP_KEY="dotenv-secret-signing-key-32-bytes-long"',
            '',
        ]);
        file_put_contents($envFile, $dotEnvContent);

        $_ENV['ENV_SUPER_ME'] = 'env_super_level';
        putenv('GETENV_ME=getenv_level');

        try {
            $fileConfig = new FileConfig($tempRoot);
            $loader = new EnvironmentLoader(
                $fileConfig,
                new FileLoader($fileConfig),
                ['OVERRIDE_ME' => 'override_level'],
            );

            self::assertSame('from_dotenv', $loader->get('PLAIN_VAL'));
            self::assertSame('hello=world=1', $loader->get('DOUBLE_QUOTED'));
            self::assertSame('single=val==', $loader->get('SINGLE_QUOTED'));
            self::assertSame('exported_value', $loader->get('EXPORTED_KEY'));
            self::assertSame('override_level', $loader->get('OVERRIDE_ME'));
            self::assertSame('env_super_level', $loader->get('ENV_SUPER_ME'));
            self::assertSame('getenv_level', $loader->get('GETENV_ME'));
            self::assertSame('fallback_val', $loader->get('MISSING_KEY', 'fallback_val'));
            self::assertSame('dotenv-secret-signing-key-32-bytes-long', $loader->secret('app_key', '', true));

            $prodFileLoader = new EnvironmentLoader(
                $fileConfig,
                new FileLoader($fileConfig),
                ['APP_ENV' => 'production', 'CACHE_DRIVER' => 'file'],
            );
            self::assertSame('', $prodFileLoader->secret('redis_password', '', false));

            unlink($envFile);
            $missingLoader = new EnvironmentLoader($fileConfig, new FileLoader($fileConfig));
            self::assertSame('default_after_delete', $missingLoader->get('PLAIN_VAL', 'default_after_delete'));
        } finally {
            unset($_ENV['ENV_SUPER_ME']);
            putenv('GETENV_ME');
            if (is_file($envFile)) {
                unlink($envFile);
            }
            if (is_dir($tempRoot)) {
                rmdir($tempRoot);
            }
        }
    }
}
