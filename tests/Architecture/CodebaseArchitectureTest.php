<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Config\FileConfig;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use ReflectionEnum;
use SplFileInfo;

final class CodebaseArchitectureTest extends TestCase
{
    public function test_every_php_file_declares_strict_types_and_has_no_comments(): void
    {
        foreach ($this->phpFiles() as $file) {
            if (!is_string($file)) {
                continue;
            }
            $code = (string) file_get_contents($file);
            self::assertStringContainsString('declare(strict_types=1);', $code, $file);

            $tokens = token_get_all($code);
            foreach ($tokens as $token) {
                if (!is_array($token)) {
                    self::assertNotSame('@', $token, 'Error suppression operator forbidden in ' . $file);
                    continue;
                }

                self::assertNotContains(
                    $token[0],
                    [T_COMMENT, T_DOC_COMMENT],
                    'Comment or docblock found in ' . $file . ' at line ' . $token[2],
                );
            }
        }
    }

    public function test_every_project_file_is_at_most_300_lines(): void
    {
        foreach ($this->allCheckedFiles() as $file) {
            if (!is_string($file) || str_contains($file, '/extensions/pagebuilder/assets/dist/vendor/') || str_contains($file, '/public/assets/dist/vendor/') || preg_match('/\.(?:ttf|woff2?|eot|otf|gz|png|jpg|jpeg|gif|webp|avif|ico)$/i', $file) === 1) {
                continue;
            }
            $lines = file($file);
            $count = is_array($lines) ? count($lines) : 0;
            self::assertLessThanOrEqual(300, $count, 'File exceeds 300 lines (' . $count . '): ' . $file);
        }
    }

    public function test_config_and_docker_files_contain_no_comments(): void
    {
        $root = FileConfig::rootPath();
        $extraTargets = [
            '/.gitignore', '/.dockerignore', '/.editorconfig', '/.env.example',
            '/public/.htaccess', '/public/.user.ini', '/docker-compose.yml',
            '/docker-compose.override.yml', '/docker-compose.prod.yml',
            '/phpstan.neon', '/phpunit.xml', '/.github/workflows/ci.yml', '/.github/dependabot.yml',
        ];
        $targets = array_merge(
            $this->filesInDirectory($root . '/docker'),
            $this->filesInDirectory($root . '/deploy'),
            array_map(static fn(string $rel): string => $root . $rel, $extraTargets),
        );

        foreach ($targets as $file) {
            if (!is_string($file) || !is_file($file)) {
                continue;
            }
            $lines = file($file, FILE_IGNORE_NEW_LINES) ?: [];
            foreach ($lines as $index => $line) {
                $trimmed = ltrim($line);
                self::assertFalse(
                    str_starts_with($trimmed, '#') || str_starts_with($trimmed, '//') || str_contains($trimmed, '<!--'),
                    'Comment found in ' . $file . ' at line ' . ($index + 1),
                );
            }
        }

        $dockerignore = (string) file_get_contents($root . '/.dockerignore');
        foreach (['.git', 'secrets', '.env*', 'tests', 'vendor', 'storage/*'] as $ignored) {
            self::assertStringContainsString($ignored, $dockerignore);
        }
        $phpDockerfile = (string) file_get_contents($root . '/docker/php/Dockerfile');
        self::assertStringContainsString('composer install --no-dev', $phpDockerfile);
        self::assertFileExists($root . '/LICENSE');
        self::assertFileExists($root . '/.github/dependabot.yml');
        self::assertFileEquals($root . '/deploy/hosting/htaccess.apache', $root . '/public/.htaccess');
        self::assertFileEquals($root . '/deploy/hosting/user.ini', $root . '/public/.user.ini');
        self::assertStringContainsString('unix:/run/php/php-fpm.sock', (string) file_get_contents($root . '/deploy/hosting/nginx.vps.conf'));
        self::assertFileExists($root . '/deploy/hosting/build.sh');
        self::assertFileExists($root . '/docs/HOSTING.md');

        $extDocs = (string) file_get_contents($root . '/docs/EXTENSIONS.md');
        preg_match_all('/```json\s*(\{.*?\})\s*```/s', $extDocs, $jsonBlocks);
        self::assertGreaterThanOrEqual(2, count($jsonBlocks[1]));
        $extManifest = json_decode($jsonBlocks[1][0], true);
        $themeManifest = json_decode($jsonBlocks[1][1], true);
        self::assertIsArray($extManifest);
        self::assertIsArray($themeManifest);
        $validator = new \App\Extensions\ManifestValidator();
        $validator->validateExtension($extManifest);
        $validator->validateTheme($themeManifest);
    }

    public function test_no_forbidden_functions_or_manual_includes_in_app(): void
    {
        $forbidden = ['eval', 'exec', 'shell_exec', 'system', 'passthru', 'proc_open', 'popen', 'unserialize', 'extract'];
        $includeTokens = [T_INCLUDE, T_INCLUDE_ONCE, T_REQUIRE, T_REQUIRE_ONCE];

        foreach ($this->filesInDirectory(FileConfig::resolve(FileConfig::APP), '.php') as $file) {
            if (!is_string($file)) {
                continue;
            }
            $tokens = token_get_all((string) file_get_contents($file));
            $isFileLoader = str_ends_with($file, 'FileLoader.php');
            $prevTokenId = null;

            foreach ($tokens as $token) {
                if (!is_array($token)) {
                    continue;
                }
                if (!$isFileLoader) {
                    self::assertNotContains($token[0], $includeTokens, 'Manual include/require in ' . $file);
                }
                if ($token[0] === T_STRING && $prevTokenId !== T_OBJECT_OPERATOR && $prevTokenId !== T_DOUBLE_COLON && $prevTokenId !== T_FUNCTION) {
                    self::assertNotContains(strtolower($token[1]), $forbidden, 'Forbidden function ' . $token[1] . ' in ' . $file);
                }
                if ($token[0] !== T_WHITESPACE) {
                    $prevTokenId = $token[0];
                }
            }
        }
    }

    public function test_no_raw_sql_or_direct_pdo_outside_database_layer(): void
    {
        $sqlPatterns = ['/SELECT\s+.+\s+FROM\s+/i', '/INSERT\s+INTO\s+/i', '/UPDATE\s+\w+\s+SET\s+/i', '/DELETE\s+FROM\s+/i', '/(?:CREATE|ALTER|DROP|TRUNCATE)\s+TABLE\s+/i'];
        $dbLayerDir = FileConfig::resolve(FileConfig::APP, 'Database');

        foreach ($this->phpFiles() as $file) {
            if (!is_string($file) || str_starts_with($file, $dbLayerDir) || str_ends_with($file, 'CodebaseArchitectureTest.php')) {
                continue;
            }
            $code = (string) file_get_contents($file);
            self::assertDoesNotMatchRegularExpression('/\buse\s+PDO\b|\bnew\s+\\\\?PDO\b|\bPDO::/', $code, 'Direct PDO usage in ' . $file);
            if (str_contains($file, '/migrations/')) {
                self::assertStringContainsString('SchemaBuilder', $code, 'Migration must use SchemaBuilder in ' . $file);
            }
            foreach ($sqlPatterns as $pattern) {
                self::assertDoesNotMatchRegularExpression($pattern, $code, 'Raw SQL pattern in ' . $file);
            }
        }
    }

    public function test_layer_dependencies_and_backed_enums_and_middleware_attributes(): void
    {
        $files = $this->filesInDirectory(FileConfig::resolve(FileConfig::APP), '.php');
        self::assertNotEmpty($files);

        foreach ($files as $file) {
            if (!is_string($file)) {
                continue;
            }
            $code = (string) file_get_contents($file);
            self::assertDoesNotMatchRegularExpression('/(?<!App\\\\)(?<!App\\\\\\\\)\bExtensions(?:\\\\|\\\\\\\\)[A-Za-z_]|(?:extensions|vendor)\/(?:menu|pagebuilder|confession|example)\b/i', $code, $file);
            if (!str_ends_with($file, 'SecurityServiceProvider.php')) {
                self::assertDoesNotMatchRegularExpression('/new\s+\\\\?(?:App\\\\Cache\\\\)?RedisCache\s*\(/', $code, $file);
            }
            if (str_contains($file, '/Services/')) {
                self::assertDoesNotMatchRegularExpression('/use\s+(App\\\\Controllers|Twig)\\\\/', $code, $file);
            }
            if (str_contains($file, '/Repositories/') || str_contains($file, '/Entities/')) {
                self::assertDoesNotMatchRegularExpression('/use\s+App\\\\(Controllers|Services)\\\\/', $code, $file);
            }
            if (str_contains($file, '/Enums/') && ($className = $this->classNameFromFile($file)) !== null && enum_exists($className)) {
                self::assertTrue((new ReflectionEnum($className))->isBacked(), 'Enum must be backed: ' . $className);
            }
            if (str_contains($file, '/Middleware/') && ($className = $this->classNameFromFile($file)) !== null && class_exists($className)) {
                $reflection = new ReflectionClass($className);
                if ($reflection->implementsInterface('Psr\\Http\\Server\\MiddlewareInterface')) {
                    self::assertNotEmpty($reflection->getAttributes('App\\Attributes\\MiddlewareMeta'), 'Missing MiddlewareMeta on ' . $className);
                }
            }
        }

        foreach ($this->phpFiles() as $file) {
            if (is_string($file) && str_contains($file, '/Controllers/')) {
                $code = (string) file_get_contents($file);
                self::assertDoesNotMatchRegularExpression('/use\s+(?:App|Extensions\\\\[A-Za-z0-9_]+)\\\\(?:Repositories|Entities)\\\\/', $code, 'Controller must not import Repository or Entity in ' . $file);
                self::assertStringNotContainsString('getParsedBody(', $code, 'Controller must use Request DTO instead of getParsedBody in ' . $file);
            }
        }
    }

    public function test_twig_and_js_files_obey_template_and_asset_rules(): void
    {
        $root = FileConfig::rootPath();
        self::assertNotSame('', $root);
        $formDir = $root . '/resources/views/components/form/';
        $glyphRegex = '/[\x{2190}-\x{27BF}\x{1F300}-\x{1F9FF}]/u';

        foreach (['resources', 'themes', 'extensions', 'assets'] as $dir) {
            foreach ($this->filesInDirectory($root . '/' . $dir) as $file) {
                if (!is_string($file) || str_contains($file, '/extensions/pagebuilder/assets/dist/vendor/') || preg_match('/\.(?:ttf|woff2?|eot|otf|gz|png|jpg|jpeg|gif|webp|avif|ico)$/i', $file) === 1) {
                    continue;
                }
                $content = (string) file_get_contents($file);
                self::assertDoesNotMatchRegularExpression('/\bicon-[a-z0-9-]+/i', $content, 'Custom icon-* class forbidden in ' . $file);
                self::assertDoesNotMatchRegularExpression($glyphRegex, $content, 'Unicode/emoji glyph forbidden in ' . $file);
                if (str_ends_with($file, '.twig')) {
                    self::assertStringNotContainsString('<?', $content, $file);
                    self::assertStringNotContainsString('{#', $content, $file);
                    self::assertStringNotContainsString('<!--', $content, $file);
                    self::assertDoesNotMatchRegularExpression('/\bstyle\s*=|<style\b|\bon[a-z]+\s*=/i', $content, 'Inline style or event handler forbidden in ' . $file);
                    if (!str_starts_with($file, $formDir)) {
                        self::assertDoesNotMatchRegularExpression('/<(?:input|textarea|select)\b|<button[^>]*\btype=["\']submit["\']/i', $content, 'Raw form tag outside components/form in ' . $file);
                    }
                }
                if (str_ends_with($file, '.js')) {
                    self::assertStringNotContainsString('innerHTML', $content, $file);
                    self::assertStringNotContainsString('//', $content, $file);
                    self::assertStringNotContainsString('/*', $content, $file);
                }
            }
        }

        self::assertStringContainsString('data-module="UiSelect"', (string) file_get_contents($formDir . 'select.twig'));
        self::assertStringContainsString('data-module="UiInput"', (string) file_get_contents($formDir . 'input.twig'));
        self::assertStringContainsString('data-module="UiTextarea"', (string) file_get_contents($formDir . 'textarea.twig'));
        self::assertStringContainsString('ui-check-shell', (string) file_get_contents($formDir . 'checkbox.twig'));
    }

    private function classNameFromFile(string $file): ?string
    {
        $code = (string) file_get_contents($file);
        if (!preg_match('/namespace\s+([^;]+);/', $code, $nsMatch) || !preg_match('/\b(?:class|enum)\s+(\w+)/', $code, $classMatch)) {
            return null;
        }

        return trim($nsMatch[1]) . '\\' . trim($classMatch[1]);
    }

    private function phpFiles(): array
    {
        $root = FileConfig::rootPath();
        $files = [];
        foreach (['app', 'tests', 'config', 'database', 'bin', 'public', 'resources', 'extensions', 'themes'] as $dir) {
            $files = array_merge($files, $this->filesInDirectory($root . '/' . $dir, '.php'));
        }

        return $files;
    }

    private function allCheckedFiles(): array
    {
        $root = FileConfig::rootPath();
        $candidates = [
            $root . '/MEMORY.md', $root . '/README.md', $root . '/CHANGELOG.md', $root . '/docs/HOSTING.md',
            $root . '/docs/EXTENSIONS.md', $root . '/docs/PAGEBUILDER.md', $root . '/docs/ADMIN_PANEL.md',
            $root . '/docs/UI_COMPONENTS.md', $root . '/docs/COMMUNITY_EXTENSIONS.md', $root . '/docs/MULTISITE.md',
            $root . '/docs/ROADMAP.md',
            $root . '/docker-compose.yml', $root . '/docker-compose.override.yml', $root . '/docker-compose.prod.yml',
        ];
        foreach (['app', 'tests', 'config', 'database', 'bin', 'public', 'resources', 'extensions', 'themes', 'assets', 'docker', 'deploy'] as $dir) {
            $candidates = array_merge($candidates, $this->filesInDirectory($root . '/' . $dir));
        }

        return array_values(array_filter($candidates, static fn(mixed $f): bool => is_string($f) && is_file($f)));
    }

    private function filesInDirectory(string $directory, string $extension = ''): array
    {
        if (!is_dir($directory)) {
            return [];
        }
        $result = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));
        foreach ($iterator as $item) {
            if ($item instanceof SplFileInfo && $item->isFile()) {
                $path = $item->getPathname();
                if ($extension === '' || str_ends_with($path, $extension)) {
                    $result[] = $path;
                }
            }
        }
        sort($result);

        return $result;
    }
}
