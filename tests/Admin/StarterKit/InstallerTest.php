<?php

declare(strict_types=1);

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Laravel\Prompts\Key;
use Laravel\Prompts\Prompt;
use Shopper\StarterKit\Installer;

pest()->extend(Tests\Admin\TestCase::class);

function starterKitInstaller(string $basePath, bool $force = true): Installer
{
    return new Installer(
        command: new class extends Command
        {
            protected $name = 'test:command';
        },
        files: new Filesystem,
        basePath: $basePath,
        kitId: 'test/kit',
        force: $force,
    );
}

function runInstallerSteps(Installer $installer, string ...$steps): void
{
    foreach ($steps as $step) {
        (new ReflectionMethod($installer, $step))->invoke($installer);
    }
}

/**
 * @param  list<string>  $autoloadFiles
 */
function writeStarterKit(string $basePath, array $autoloadFiles): void
{
    mkdir($basePath.'/vendor/test/kit/app', 0755, true);

    foreach ($autoloadFiles as $file) {
        file_put_contents($basePath.'/vendor/test/kit/'.$file, "<?php\n");
    }

    file_put_contents($basePath.'/vendor/test/kit/shopper-kit.yaml', implode("\n", [
        'name: "Test Kit"',
        'export_paths: [app]',
        'autoload_files: ['.implode(', ', $autoloadFiles).']',
    ]));
}

beforeEach(function (): void {
    $this->tempDir = sys_get_temp_dir().'/'.uniqid('shopper-installer-test-', true);
    mkdir($this->tempDir);
    $this->app->setBasePath($this->tempDir);

    Prompt::flushState();
});

afterEach(function (): void {
    (new Filesystem)->deleteDirectory($this->tempDir);
});

it('registers the kit autoload files it installed in the project `composer.json`', function (): void {
    writeStarterKit($this->tempDir, ['app/helpers.php', 'app/support.php']);

    mkdir($this->tempDir.'/bootstrap');
    file_put_contents($this->tempDir.'/bootstrap/polyfills.php', "<?php\n");
    file_put_contents($this->tempDir.'/composer.json', <<<'JSON'
    {
        "description": "Boutique éphémère",
        "require-dev": {},
        "autoload": {
            "psr-4": {"App\\": "app/"},
            "files": ["bootstrap/polyfills.php", "app/support.php"]
        }
    }
    JSON);

    Prompt::fake();

    runInstallerSteps(starterKitInstaller($this->tempDir), 'loadManifest', 'copyFiles', 'registerAutoloadFiles');

    $composerJson = file_get_contents($this->tempDir.'/composer.json');

    expect(json_decode($composerJson, true)['autoload'])
        ->toBe([
            'psr-4' => ['App\\' => 'app/'],
            'files' => ['bootstrap/polyfills.php', 'app/support.php', 'app/helpers.php'],
        ])
        ->and($composerJson)
        ->toContain('"require-dev": {}', 'Boutique éphémère')
        ->toEndWith("}\n")
        ->and(file_get_contents($this->tempDir.'/vendor/composer/autoload_files.php'))
        ->toContain("'/app/helpers.php'");

    Prompt::assertOutputDoesntContain('to the autoload files');
});

it('adds the `autoload` section to a project `composer.json` that has none', function (string $composerJson): void {
    writeStarterKit($this->tempDir, ['app/helpers.php']);
    file_put_contents($this->tempDir.'/composer.json', $composerJson);

    runInstallerSteps(starterKitInstaller($this->tempDir), 'loadManifest', 'copyFiles', 'registerAutoloadFiles');

    expect(json_decode(file_get_contents($this->tempDir.'/composer.json'), true)['autoload'])
        ->toBe(['files' => ['app/helpers.php']]);
})->with([
    'without the key' => '{"name": "acme/shop"}',
    'with an empty list' => '{"name": "acme/shop", "autoload": []}',
]);

it('asks to autoload the kit files it did not install', function (): void {
    writeStarterKit($this->tempDir, ['app/helpers.php']);

    mkdir($this->tempDir.'/app');
    file_put_contents($this->tempDir.'/app/helpers.php', "<?php\n");
    file_put_contents($this->tempDir.'/composer.json', $composerJson = '{"autoload": {"files": []}}');

    Prompt::fake([Key::ENTER]);

    runInstallerSteps(starterKitInstaller($this->tempDir, force: false), 'loadManifest', 'copyFiles', 'registerAutoloadFiles');

    expect(file_get_contents($this->tempDir.'/composer.json'))->toBe($composerJson);

    Prompt::assertOutputContains('Add [app/helpers.php] to the autoload files');
});

it('asks to autoload the kit files installed in a directory without `composer.json`', function (): void {
    writeStarterKit($this->tempDir, ['app/helpers.php']);

    Prompt::fake();

    runInstallerSteps(starterKitInstaller($this->tempDir), 'loadManifest', 'copyFiles', 'registerAutoloadFiles');

    Prompt::assertOutputContains('Add [app/helpers.php] to the autoload files');
});

it('leaves the project `composer.json` as it was once the kit repository is removed', function (string $composerJson): void {
    file_put_contents($this->tempDir.'/composer.json', $composerJson);

    $installer = starterKitInstaller($this->tempDir);
    (new ReflectionProperty($installer, 'repositoryUrl'))->setValue($installer, 'https://github.com/test/kit');

    runInstallerSteps($installer, 'prepareRepository');

    expect(json_decode(file_get_contents($this->tempDir.'/composer.json'), true)['repositories'])->toBe([
        ...(json_decode($composerJson, true)['repositories'] ?? []),
        ['type' => 'vcs', 'url' => 'https://github.com/test/kit'],
    ]);

    runInstallerSteps($installer, 'removeRepository');

    expect(file_get_contents($this->tempDir.'/composer.json'))->toBe($composerJson);
})->with([
    'without repositories' => <<<'JSON'
    {
        "description": "Boutique éphémère",
        "require-dev": {}
    }

    JSON,
    'with a path repository' => <<<'JSON'
    {
        "description": "Boutique éphémère",
        "require-dev": {},
        "repositories": [
            {
                "type": "path",
                "url": "../packages/*"
            }
        ]
    }

    JSON,
    'with named repositories' => <<<'JSON'
    {
        "description": "Boutique éphémère",
        "require-dev": {},
        "repositories": {
            "packagist.org": false,
            "private": {
                "type": "composer",
                "url": "https://repo.example.com"
            }
        }
    }

    JSON,
]);

function writeStarterKitRequiringPhp(string $basePath, string $constraint): void
{
    mkdir($basePath.'/vendor/test/kit', 0755, true);
    file_put_contents($basePath.'/vendor/test/kit/shopper-kit.yaml', "name: \"Test Kit\"\nexport_paths: [app]\nphp: \"{$constraint}\"");
}

it('stops the install when the developer refuses a kit version requirement the project does not meet', function (): void {
    writeStarterKitRequiringPhp($this->tempDir, '>=99.0');
    file_put_contents($this->tempDir.'/composer.json', $composerJson = '{"require": {}}');
    file_put_contents($this->tempDir.'/composer.lock', $composerLock = '{"packages": []}');

    Prompt::fake([Key::ENTER]);

    $installer = starterKitInstaller($this->tempDir, force: false);
    runInstallerSteps($installer, 'backupComposerFiles', 'loadManifest');
    file_put_contents($this->tempDir.'/composer.json', '{"require": {"test/kit": "dev-main"}}');
    file_put_contents($this->tempDir.'/composer.lock', '{"packages": [{"name": "test/kit"}]}');

    expect(fn () => runInstallerSteps($installer, 'validateRequirements'))
        ->toThrow(RuntimeException::class, 'PHP version mismatch.')
        ->and(file_get_contents($this->tempDir.'/composer.json'))->toBe($composerJson)
        ->and(file_get_contents($this->tempDir.'/composer.lock'))->toBe($composerLock)
        ->and($this->tempDir.'/composer.json.bak')->not->toBeFile()
        ->and($this->tempDir.'/composer.lock.bak')->not->toBeFile();
});

it('keeps installing a kit whose version requirement is not met when the developer confirms or forces it', function (bool $force, array $keys): void {
    writeStarterKitRequiringPhp($this->tempDir, '>=99.0');

    Prompt::fake($keys);

    runInstallerSteps(starterKitInstaller($this->tempDir, $force), 'loadManifest', 'validateRequirements');

    Prompt::assertOutputContains('does not satisfy the kit requirement [>=99.0]');
})->with([
    'confirmed' => [false, ['y', Key::ENTER]],
    'forced' => [true, []],
]);

it('skips a kit version requirement it cannot parse', function (): void {
    writeStarterKitRequiringPhp($this->tempDir, 'not-a-constraint');

    Prompt::fake();

    runInstallerSteps(starterKitInstaller($this->tempDir, force: false), 'loadManifest', 'validateRequirements');

    Prompt::assertOutputDoesntContain('does not satisfy');
});
