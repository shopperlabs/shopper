<?php

declare(strict_types=1);

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Laravel\Prompts\Key;
use Laravel\Prompts\Prompt;
use Shopper\StarterKit\Installer;

pest()->extend(Tests\Admin\TestCase::class);

beforeEach(function (): void {
    $this->tempDir = sys_get_temp_dir().'/'.uniqid('shopper-installer-test-', true);
    mkdir($this->tempDir.'/vendor/test/kit', 0755, true);
    $this->app->setBasePath($this->tempDir);

    file_put_contents($this->tempDir.'/vendor/test/kit/vite.config.ts', 'export default {}');
    file_put_contents($this->tempDir.'/vendor/test/kit/shopper-kit.yaml', "name: \"Test Kit\"\nexport_paths: [vite.config.ts]");
    file_put_contents($this->tempDir.'/vite.config.js', 'module.exports = {}');

    $this->copyKitFiles = function (bool $force): void {
        $installer = new Installer(
            command: new class extends Command
            {
                protected $name = 'test:command';
            },
            files: new Filesystem,
            basePath: $this->tempDir,
            kitId: 'test/kit',
            force: $force,
        );

        (new ReflectionMethod($installer, 'loadManifest'))->invoke($installer);
        (new ReflectionMethod($installer, 'copyFiles'))->invoke($installer);
    };

    Prompt::flushState();
});

afterEach(function (): void {
    (new Filesystem)->deleteDirectory($this->tempDir);
});

it('removes the project vite config that Vite would load before the kit one', function (string $exportPath): void {
    file_put_contents($this->tempDir.'/vendor/test/kit/shopper-kit.yaml', "name: \"Test Kit\"\nexport_paths: [{$exportPath}]");

    ($this->copyKitFiles)(force: true);

    expect($this->tempDir.'/vite.config.js')->not->toBeFile()
        ->and(file_get_contents($this->tempDir.'/vite.config.ts'))->toBe('export default {}');
})->with(['vite.config.ts', './vite.config.ts']);

it('deletes the project vite config when the developer confirms', function (): void {
    Prompt::fake(['y', Key::ENTER]);

    ($this->copyKitFiles)(force: false);

    expect($this->tempDir.'/vite.config.js')->not->toBeFile()
        ->and($this->tempDir.'/vite.config.ts')->toBeFile();
});

it('keeps every vite config the kit installs', function (): void {
    file_put_contents($this->tempDir.'/vendor/test/kit/vite.config.js', 'export default "kit"');
    file_put_contents($this->tempDir.'/vendor/test/kit/shopper-kit.yaml', "name: \"Test Kit\"\nexport_paths: [vite.config.js, vite.config.ts]");

    ($this->copyKitFiles)(force: true);

    expect(file_get_contents($this->tempDir.'/vite.config.js'))->toBe('export default "kit"')
        ->and($this->tempDir.'/vite.config.ts')->toBeFile();
});

it('leaves the project vite config alone when the kit ships none', function (): void {
    file_put_contents($this->tempDir.'/vendor/test/kit/app.css', '@import "tailwindcss";');
    file_put_contents($this->tempDir.'/vendor/test/kit/shopper-kit.yaml', "name: \"Test Kit\"\nexport_paths: [app.css]");

    ($this->copyKitFiles)(force: true);

    expect(file_get_contents($this->tempDir.'/vite.config.js'))->toBe('module.exports = {}');
});

it('keeps the project vite config when the developer declines', function (): void {
    Prompt::fake([Key::ENTER]);

    ($this->copyKitFiles)(force: false);

    expect($this->tempDir.'/vite.config.js')->toBeFile()
        ->and($this->tempDir.'/vite.config.ts')->toBeFile();

    Prompt::assertOutputContains('Vite will load [vite.config.js] instead of [vite.config.ts]');
});
