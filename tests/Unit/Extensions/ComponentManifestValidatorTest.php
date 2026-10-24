<?php

declare(strict_types=1);

namespace Tests\Unit\Extensions;

use App\Config\FileConfig;
use App\Enums\LangKey;
use App\Enums\PropType;
use App\Exceptions\ExtensionException;
use App\Extensions\ComponentDefinition;
use App\Extensions\ComponentManifestValidator;
use App\Extensions\ManifestValidator;
use App\Extensions\PropDefinition;
use App\I18n\Translator;
use PHPUnit\Framework\TestCase;

final class ComponentManifestValidatorTest extends TestCase
{
    private string $tempDir = '';
    private string $viewsDir = '';
    private string $langDir = '';
    private Translator $translator;
    private ComponentManifestValidator $validator;

    protected function setUp(): void
    {
        $fc = new FileConfig();
        $this->tempDir = $fc->path(FileConfig::STORAGE_CACHE, 'comp_val_' . bin2hex(random_bytes(4)));
        $this->viewsDir = $this->tempDir . '/views';
        $this->langDir = $this->tempDir . '/lang';

        mkdir($this->viewsDir . '/components', 0o755, true);
        mkdir($this->langDir . '/en', 0o755, true);
        mkdir($this->langDir . '/tr', 0o755, true);

        file_put_contents($this->viewsDir . '/components/hero.twig', "<section>{{ props.title }}</section>\n");
        file_put_contents($this->viewsDir . '/components/button.twig', "<a href=\"{{ props.url }}\">{{ props.label }}</a>\n");

        $enContent = <<<'PHP'
<?php

declare(strict_types=1);

return [
    'theme.component.hero' => 'Hero',
    'theme.component.button' => 'Button',
    'theme.prop.title' => 'Title',
    'theme.prop.align' => 'Alignment',
    'theme.prop.url' => 'URL',
    'theme.prop.menu' => 'Menu',
    'theme.prop.en_only' => 'English Only',
];
PHP;
        $trContent = <<<'PHP'
<?php

declare(strict_types=1);

return [
    'theme.component.hero' => 'Kahraman',
    'theme.component.button' => 'Düğme',
    'theme.prop.title' => 'Başlık',
    'theme.prop.align' => 'Hizalama',
    'theme.prop.url' => 'Bağlantı',
    'theme.prop.menu' => 'Menü',
];
PHP;
        file_put_contents($this->langDir . '/en/theme.php', $enContent . "\n");
        file_put_contents($this->langDir . '/tr/theme.php', $trContent . "\n");

        $this->translator = new Translator();
        $this->translator->registerNamespace('theme.test', $this->langDir);
        $this->validator = new ComponentManifestValidator();
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempDir);
    }

    public function test_valid_components_and_theme_manifest_pass_and_roundtrip_definitions(): void
    {
        $rawComponents = [
            [
                'name' => 'button',
                'label' => 'theme.component.button',
                'view' => 'components/button.twig',
                'props' => [
                    ['name' => 'url', 'type' => 'url', 'label' => 'theme.prop.url', 'default' => '/en/home', 'max' => 200],
                ],
            ],
            [
                'name' => 'hero',
                'label' => 'theme.component.hero',
                'view' => 'components/hero.twig',
                'accepts' => ['button', '*'],
                'props' => [
                    ['name' => 'title', 'type' => 'text', 'label' => 'theme.prop.title', 'required' => true, 'translatable' => true, 'default' => 'Hello'],
                    ['name' => 'align', 'type' => 'enum', 'label' => 'theme.prop.align', 'options' => ['start', 'center'], 'default' => 'start'],
                    ['name' => 'menu', 'type' => 'choice', 'label' => 'theme.prop.menu', 'source' => 'menu.slugs', 'default' => 'main'],
                ],
            ],
        ];

        $definitions = $this->validator->validateComponents($rawComponents, [$this->viewsDir], $this->translator);
        self::assertCount(2, $definitions);

        $hero = $definitions[1];
        self::assertInstanceOf(ComponentDefinition::class, $hero);
        self::assertSame('hero', $hero->name);
        self::assertTrue($hero->acceptsComponent('button'));
        self::assertTrue($hero->acceptsComponent('anything'));

        $titleProp = $hero->prop('title');
        self::assertInstanceOf(PropDefinition::class, $titleProp);
        self::assertSame(PropType::TEXT, $titleProp->type);
        self::assertTrue($titleProp->required);
        self::assertTrue($titleProp->translatable);

        $rehydrated = ComponentDefinition::fromArray($hero->toArray());
        self::assertSame($hero->toArray(), $rehydrated->toArray());

        $manifestValidator = new ManifestValidator($this->validator);
        $manifestValidator->validateTheme([
            'name' => 'vendor/test-theme',
            'version' => '1.0.0',
            'type' => 'theme',
            'parent' => null,
            'views' => 'views',
            'hooks_provided' => [
                'head.end', 'body.start', 'header.before', 'header.after',
                'main.before', 'main.after', 'footer.before', 'footer.after', 'body.end',
            ],
            'components' => $rawComponents,
        ], [$this->viewsDir], $this->translator);
    }

    public function test_validator_rejects_each_invalid_component_and_prop_case(): void
    {
        $baseButton = [
            'name' => 'button',
            'label' => 'theme.component.button',
            'view' => 'components/button.twig',
            'props' => [],
        ];

        $cases = [
            'unknown_component_key' => [[array_merge($baseButton, ['extra' => true])]],
            'invalid_component_name' => [[array_merge($baseButton, ['name' => '123-Bad'])]],
            'duplicate_component_name' => [[$baseButton, $baseButton]],
            'unknown_accepts_target' => [[array_merge($baseButton, ['accepts' => ['nonexistent']])]],
            'traversal_view_path' => [[array_merge($baseButton, ['view' => '../outside.twig'])]],
            'missing_view_file' => [[array_merge($baseButton, ['view' => 'components/missing.twig'])]],
            'non_twig_view_file' => [[array_merge($baseButton, ['view' => 'components/hero.php'])]],
            'missing_component_label_in_tr' => [[array_merge($baseButton, ['label' => 'theme.prop.en_only'])]],
            'unknown_prop_key' => [[array_merge($baseButton, ['props' => [
                ['name' => 'title', 'type' => 'string', 'label' => 'theme.prop.title', 'unknown' => 1],
            ]])]],
            'invalid_prop_name' => [[array_merge($baseButton, ['props' => [
                ['name' => 'Bad-Name', 'type' => 'string', 'label' => 'theme.prop.title'],
            ]])]],
            'duplicate_prop_name' => [[array_merge($baseButton, ['props' => [
                ['name' => 'title', 'type' => 'string', 'label' => 'theme.prop.title'],
                ['name' => 'title', 'type' => 'text', 'label' => 'theme.prop.title'],
            ]])]],
            'unknown_prop_type' => [[array_merge($baseButton, ['props' => [
                ['name' => 'title', 'type' => 'richtext', 'label' => 'theme.prop.title'],
            ]])]],
            'empty_enum_options' => [[array_merge($baseButton, ['props' => [
                ['name' => 'align', 'type' => 'enum', 'label' => 'theme.prop.align', 'options' => []],
            ]])]],
            'options_on_non_enum' => [[array_merge($baseButton, ['props' => [
                ['name' => 'title', 'type' => 'string', 'label' => 'theme.prop.title', 'options' => ['a']],
            ]])]],
            'missing_choice_source' => [[array_merge($baseButton, ['props' => [
                ['name' => 'menu', 'type' => 'choice', 'label' => 'theme.prop.menu'],
            ]])]],
            'source_on_non_choice' => [[array_merge($baseButton, ['props' => [
                ['name' => 'title', 'type' => 'string', 'label' => 'theme.prop.title', 'source' => 'menu.slugs'],
            ]])]],
            'mismatched_int_default' => [[array_merge($baseButton, ['props' => [
                ['name' => 'count', 'type' => 'int', 'label' => 'theme.prop.title', 'default' => '10'],
            ]])]],
            'mismatched_bool_default' => [[array_merge($baseButton, ['props' => [
                ['name' => 'active', 'type' => 'bool', 'label' => 'theme.prop.title', 'default' => 1],
            ]])]],
            'enum_default_not_in_options' => [[array_merge($baseButton, ['props' => [
                ['name' => 'align', 'type' => 'enum', 'label' => 'theme.prop.align', 'options' => ['start', 'center'], 'default' => 'end'],
            ]])]],
            'unsafe_javascript_url_default' => [[array_merge($baseButton, ['props' => [
                ['name' => 'url', 'type' => 'url', 'label' => 'theme.prop.url', 'default' => 'javascript:alert(1)'],
            ]])]],
            'protocol_relative_url_default' => [[array_merge($baseButton, ['props' => [
                ['name' => 'url', 'type' => 'url', 'label' => 'theme.prop.url', 'default' => '//evil.example.com'],
            ]])]],
            'default_exceeds_max_length' => [[array_merge($baseButton, ['props' => [
                ['name' => 'title', 'type' => 'string', 'label' => 'theme.prop.title', 'max' => 3, 'default' => 'abcd'],
            ]])]],
            'missing_prop_label_in_tr' => [[array_merge($baseButton, ['props' => [
                ['name' => 'title', 'type' => 'string', 'label' => 'theme.prop.en_only'],
            ]])]],
        ];

        foreach ($cases as $caseName => [$invalidComponents]) {
            try {
                $this->validator->validateComponents($invalidComponents, [$this->viewsDir], $this->translator);
                self::fail('Expected ExtensionException for case: ' . $caseName);
            } catch (ExtensionException $e) {
                self::assertSame(LangKey::ERROR_COMPONENT_INVALID, $e->langKey, 'Wrong LangKey for case: ' . $caseName);
            }
        }
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $entries = scandir($dir);
        if (!is_array($entries)) {
            return;
        }
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $dir . '/' . $entry;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } elseif (is_file($path)) {
                unlink($path);
            }
        }
        rmdir($dir);
    }
}
