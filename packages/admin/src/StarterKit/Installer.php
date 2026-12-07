<?php

declare(strict_types=1);

namespace Shopper\StarterKit;

use Composer\InstalledVersions;
use Composer\Semver\Semver;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Shopper\StarterKit\Concerns\HasConsoleTask;
use Shopper\StarterKit\Exceptions\InvalidManifestException;
use Shopper\StarterKit\Exceptions\ManifestNotFoundException;
use stdClass;
use Symfony\Component\Process\Process;
use Throwable;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\info;
use function Laravel\Prompts\spin;
use function Laravel\Prompts\warning;

final class Installer
{
    use HasConsoleTask;

    private const string MANIFEST_FILE = 'shopper-kit.yaml';

    /** @var list<string> */
    private const array BLACKLISTED_PATHS = [
        '.env',
        '.env.*',
        'composer.json',
        'composer.lock',
        'vendor',
        '.git',
        'node_modules',
    ];

    /** @var list<string> */
    private const array VITE_CONFIG_FILES = [
        'vite.config.js',
        'vite.config.mjs',
        'vite.config.ts',
        'vite.config.cjs',
        'vite.config.mts',
        'vite.config.cts',
    ];

    /** @var list<string> */
    private const array COMPOSER_FILES = ['composer.json', 'composer.lock'];

    private ?string $repositoryUrl = null;

    private bool $kitDownloaded = false;

    private ?Manifest $manifest = null;

    /** @var array<string, string> */
    private array $installedFiles = [];

    public function __construct(
        private readonly Command $command,
        private readonly Filesystem $files,
        private readonly string $basePath,
        private readonly string $kitId,
        private readonly bool $force = false,
        private readonly bool $withDependencies = true,
        private readonly bool $withPostInstall = true,
    ) {}

    public function install(): void
    {
        $this
            ->backupComposerFiles()
            ->detectRepositoryUrl()
            ->prepareRepository()
            ->requireKit()
            ->loadManifest()
            ->validateRequirements()
            ->copyFiles()
            ->registerAutoloadFiles()
            ->installDependencies()
            ->runPostInstall()
            ->writeState()
            ->removeKit()
            ->removeRepository()
            ->removeComposerBackups();
    }

    private function backupComposerFiles(): self
    {
        foreach (self::COMPOSER_FILES as $file) {
            if ($this->files->exists(base_path($file))) {
                $this->files->copy(base_path($file), base_path("{$file}.bak"));
            }
        }

        return $this;
    }

    private function detectRepositoryUrl(): self
    {
        $this->task('Checking package availability', function (): void {
            if ($this->isOnPackagist()) {
                return;
            }

            $providers = [
                "https://github.com/{$this->kitId}",
                "https://bitbucket.org/{$this->kitId}.git",
                "https://gitlab.com/{$this->kitId}",
            ];

            foreach ($providers as $url) {
                try {
                    if (Http::timeout(10)->get($url)->successful()) {
                        $this->repositoryUrl = $url;

                        return;
                    }
                } catch (Throwable) {
                    continue;
                }
            }

            $this->abort("Starter kit [{$this->kitId}] was not found on Packagist, GitHub, Bitbucket, or GitLab.");
        });

        return $this;
    }

    private function prepareRepository(): self
    {
        if ($this->repositoryUrl === null) {
            return $this;
        }

        $composerJsonPath = base_path('composer.json');
        $composerJson = $this->readComposerJson($composerJsonPath);

        if ($composerJson === null) {
            $this->abort('Could not parse composer.json. Please ensure it contains valid JSON.');
        }

        $composerJson->repositories = [
            ...(array) ($composerJson->repositories ?? []),
            ['type' => 'vcs', 'url' => $this->repositoryUrl],
        ];

        $this->writeComposerJson($composerJsonPath, $composerJson);

        return $this;
    }

    private function requireKit(): self
    {
        spin(
            callback: function (): void {
                $process = $this->runProcess(['composer', 'require', $this->kitId, '--no-interaction', '--no-scripts']);

                if (! $process->isSuccessful()) {
                    $this->abort("Failed to download starter kit [{$this->kitId}].\n\n".$process->getErrorOutput());
                }
            },
            message: "Downloading starter kit [{$this->kitId}]...",
        );

        $this->kitDownloaded = true;

        return $this;
    }

    private function loadManifest(): self
    {
        $manifestPath = base_path("vendor/{$this->kitId}/".self::MANIFEST_FILE);

        try {
            $this->manifest = Manifest::fromPath($manifestPath);
        } catch (ManifestNotFoundException|InvalidManifestException $exception) {
            $this->abort($exception->getMessage());
        }

        return $this;
    }

    private function validateRequirements(): self
    {
        if ($this->manifest === null) {
            return $this;
        }

        $this->checkConstraint('PHP', PHP_VERSION, $this->manifest->phpConstraint);

        $laravelVersion = app()->version();
        $this->checkConstraint('Laravel', $laravelVersion, $this->manifest->laravelConstraint);

        $shopperVersion = $this->getShopperVersion();

        if ($shopperVersion !== null) {
            $this->checkConstraint('Shopper', $shopperVersion, $this->manifest->shopperConstraint);
        }

        return $this;
    }

    private function copyFiles(): self
    {
        if ($this->manifest === null) {
            return $this;
        }

        $kitBasePath = base_path("vendor/{$this->kitId}");

        foreach ($this->manifest->exportPaths as $exportPath) {
            $sourcePath = $kitBasePath.'/'.mb_ltrim($exportPath, '/');
            $targetPath = mb_rtrim($this->basePath, '/').'/'.mb_ltrim($exportPath, '/');

            if (! $this->files->exists($sourcePath)) {
                warning("  Export path [{$exportPath}] not found in the starter kit, skipping.");

                continue;
            }

            if ($this->files->isDirectory($sourcePath)) {
                $this->copyDirectory($sourcePath, $targetPath, $exportPath);
            } else {
                $this->copySingleFile($sourcePath, $targetPath, $exportPath);
            }
        }

        $this->removeOtherViteConfigs();

        return $this;
    }

    private function registerAutoloadFiles(): self
    {
        if ($this->manifest === null || $this->manifest->autoloadFiles === []) {
            return $this;
        }

        $composerJsonPath = mb_rtrim($this->basePath, '/').'/composer.json';
        $composerJson = $this->readComposerJson($composerJsonPath);
        $registered = (array) ($composerJson->autoload->files ?? []);
        $unregistered = array_values(array_diff($this->manifest->autoloadFiles, $registered));
        $installed = array_values(array_filter(
            $unregistered,
            fn (string $file): bool => isset($this->installedFiles[$file]),
        ));
        $skipped = $composerJson === null ? $unregistered : array_diff($unregistered, $installed);

        if ($skipped !== []) {
            warning('  Add ['.implode(', ', $skipped).'] to the autoload files of your composer.json, then run composer dump-autoload.');
        }

        if ($composerJson === null || $installed === []) {
            return $this;
        }

        $composerJson->autoload = (object) ($composerJson->autoload ?? []);
        $composerJson->autoload->files = [...$registered, ...$installed];

        $this->writeComposerJson($composerJsonPath, $composerJson);

        $process = new Process(['composer', 'dump-autoload', '--no-interaction', '--no-scripts'], $this->basePath);
        $process->setTimeout(300);
        $process->run();

        if (! $process->isSuccessful()) {
            warning('  Could not regenerate the Composer autoloader: '.$process->getErrorOutput());
        }

        return $this;
    }

    private function installDependencies(): self
    {
        if (! $this->withDependencies || $this->manifest === null) {
            return $this;
        }

        if ($this->manifest->dependencies !== []) {
            $packages = collect($this->manifest->dependencies)
                ->map(fn (string $version, string $package): string => "{$package}:{$version}")
                ->values()
                ->all();

            $this->task('Installing dependencies', function () use ($packages): void {
                $process = $this->runProcess(array_merge(
                    ['composer', 'require', '--no-interaction'],
                    $packages,
                ));

                if (! $process->isSuccessful()) {
                    warning('  Some dependencies could not be installed: '.$process->getErrorOutput());
                }
            });
        }

        if ($this->manifest->devDependencies !== []) {
            $packages = collect($this->manifest->devDependencies)
                ->map(fn (string $version, string $package): string => "{$package}:{$version}")
                ->values()
                ->all();

            $this->task('Installing dev dependencies', function () use ($packages): void {
                $process = $this->runProcess(array_merge(
                    ['composer', 'require', '--dev', '--no-interaction'],
                    $packages,
                ));

                if (! $process->isSuccessful()) {
                    warning('  Some dev dependencies could not be installed: '.$process->getErrorOutput());
                }
            });
        }

        return $this;
    }

    private function runPostInstall(): self
    {
        if (! $this->withPostInstall || $this->manifest === null || $this->manifest->postInstall === []) {
            return $this;
        }

        if (! $this->force) {
            $this->command->newLine();
            info('The starter kit wants to run the following post-install commands:');

            foreach ($this->manifest->postInstall as $postInstallCommand) {
                $this->command->line("  <fg=#60A5FA>→</> {$postInstallCommand}");
            }

            $this->command->newLine();

            if (! confirm('Run these commands?')) {
                warning('  Post-install commands skipped.');

                return $this;
            }
        }

        foreach ($this->manifest->postInstall as $postInstallCommand) {
            $this->task("Running: {$postInstallCommand}", function () use ($postInstallCommand): void {
                $process = preg_match('/[|&;><]/', $postInstallCommand)
                    ? new Process(['sh', '-c', $postInstallCommand], $this->basePath)
                    : new Process(array_values(array_filter(str_getcsv($postInstallCommand, ' '))), $this->basePath);
                $process->setTimeout(300);
                $process->run();

                if (! $process->isSuccessful()) {
                    warning("  Command failed: {$postInstallCommand}");
                    warning('  '.$process->getErrorOutput());
                }
            });
        }

        return $this;
    }

    private function writeState(): self
    {
        if ($this->manifest === null) {
            return $this;
        }

        try {
            $state = new KitState($this->files, $this->basePath);
            $state->write($this->kitId, $this->manifest->version, $this->installedFiles);
        } catch (Throwable) {
            warning('  Could not write .shopper-kit state file.');
        }

        return $this;
    }

    private function removeKit(): self
    {
        spin(
            callback: function (): void {
                $process = $this->runProcess(['composer', 'remove', $this->kitId, '--no-interaction']);

                if (! $process->isSuccessful()) {
                    warning("  Could not remove starter kit package: {$process->getErrorOutput()}");
                }
            },
            message: 'Cleaning up...',
        );

        return $this;
    }

    private function removeRepository(): self
    {
        if ($this->repositoryUrl === null) {
            return $this;
        }

        $composerJsonPath = base_path('composer.json');
        $composerJson = $this->readComposerJson($composerJsonPath);

        if (! isset($composerJson->repositories)) {
            return $this;
        }

        $repositories = array_filter(
            (array) $composerJson->repositories,
            fn (mixed $repository): bool => ($repository->url ?? null) !== $this->repositoryUrl,
        );

        if ($repositories === []) {
            unset($composerJson->repositories);
        } else {
            $composerJson->repositories = is_array($composerJson->repositories) ? array_values($repositories) : (object) $repositories;
        }

        $this->writeComposerJson($composerJsonPath, $composerJson);

        return $this;
    }

    private function removeComposerBackups(): self
    {
        foreach (self::COMPOSER_FILES as $file) {
            $this->files->delete(base_path("{$file}.bak"));
        }

        return $this;
    }

    private function readComposerJson(string $path): ?stdClass
    {
        $composerJson = $this->files->exists($path) ? json_decode($this->files->get($path)) : null;

        return $composerJson instanceof stdClass ? $composerJson : null;
    }

    private function writeComposerJson(string $path, stdClass $composerJson): void
    {
        $this->files->put($path, json_encode($composerJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
    }

    private function copyDirectory(string $sourcePath, string $targetPath, string $exportPath): void
    {
        $sourceFiles = $this->files->allFiles($sourcePath);

        foreach ($sourceFiles as $file) {
            $relativePath = $exportPath.'/'.str_replace(DIRECTORY_SEPARATOR, '/', $file->getRelativePathname());
            $fileTargetPath = mb_rtrim($this->basePath, '/').'/'.$relativePath;

            $this->copySingleFile($file->getPathname(), $fileTargetPath, $relativePath);
        }
    }

    private function copySingleFile(string $sourcePath, string $targetPath, string $relativePath): void
    {
        if ($this->isBlacklisted($relativePath)) {
            warning("  Skipping blacklisted path: [{$relativePath}]");

            return;
        }

        if ($this->hasPathTraversal($relativePath)) {
            warning("  Skipping unsafe path: [{$relativePath}]");

            return;
        }

        if ($this->files->exists($targetPath) && ! $this->force) {
            if (! confirm("  File [{$relativePath}] already exists. Overwrite?", default: false)) {
                return;
            }
        }

        $directory = dirname($targetPath);

        if (! $this->files->isDirectory($directory)) {
            $this->files->makeDirectory($directory, 0755, true);
        }

        $this->files->copy($sourcePath, $targetPath);

        $this->installedFiles[$this->normalizePath($relativePath)] = KitState::hashFile($targetPath);
    }

    private function removeOtherViteConfigs(): void
    {
        $kitIndex = collect(self::VITE_CONFIG_FILES)->search(fn (string $file): bool => isset($this->installedFiles[$file]));

        if ($kitIndex === false) {
            return;
        }

        $kitConfig = self::VITE_CONFIG_FILES[$kitIndex];

        foreach (self::VITE_CONFIG_FILES as $index => $file) {
            $path = mb_rtrim($this->basePath, '/').'/'.$file;

            if (isset($this->installedFiles[$file]) || ! $this->files->exists($path)) {
                continue;
            }

            if (! $this->force && ! confirm("  The kit installs [{$kitConfig}] and Vite loads a single config file. Delete [{$file}]?", default: false)) {
                if ($index < $kitIndex) {
                    warning("  Vite will load [{$file}] instead of [{$kitConfig}].");
                }

                continue;
            }

            $this->files->delete($path);
        }
    }

    private function normalizePath(string $path): string
    {
        return implode('/', array_filter(explode('/', str_replace('\\', '/', $path)), fn (string $segment): bool => ! in_array($segment, ['', '.'], true)));
    }

    private function isBlacklisted(string $path): bool
    {
        $normalized = mb_strtolower($this->normalizePath($path));

        foreach (self::BLACKLISTED_PATHS as $blacklisted) {
            if ($normalized === $blacklisted || str_starts_with($normalized, $blacklisted.'/')) {
                return true;
            }

            if (str_contains($blacklisted, '.') && fnmatch($blacklisted, $normalized)) {
                return true;
            }
        }

        return false;
    }

    private function hasPathTraversal(string $path): bool
    {
        return str_contains($path, '..')
            || str_contains($path, ':')
            || str_starts_with($path, '/')
            || str_starts_with($path, '\\');
    }

    private function isOnPackagist(): bool
    {
        try {
            return Http::timeout(10)
                ->get("https://repo.packagist.org/p2/{$this->kitId}.json")
                ->successful();
        } catch (Throwable) {
            return false;
        }
    }

    private function checkConstraint(string $name, string $currentVersion, string $constraint): void
    {
        if ($constraint === '*') {
            return;
        }

        try {
            if (Semver::satisfies($currentVersion, $constraint)) {
                return;
            }
        } catch (Throwable) {
            // If semver parsing fails, skip the check
            return;
        }

        warning("  {$name} version [{$currentVersion}] does not satisfy the kit requirement [{$constraint}].");

        if (! $this->force && ! confirm('  Continue anyway?', default: false)) {
            $this->abort("{$name} version mismatch.");
        }
    }

    private function getShopperVersion(): ?string
    {
        try {
            return InstalledVersions::getPrettyVersion('shopper/framework');
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  list<string>  $command
     */
    private function runProcess(array $command): Process
    {
        $process = new Process($command, base_path());
        $process->setTimeout(300);
        $process->run();

        return $process;
    }

    private function taskOutput(): \Symfony\Component\Console\Output\OutputInterface
    {
        return $this->command->getOutput();
    }

    private function abort(string $message): never
    {
        foreach (self::COMPOSER_FILES as $file) {
            if ($this->files->exists(base_path("{$file}.bak"))) {
                $this->files->move(base_path("{$file}.bak"), base_path($file));
            }
        }

        if ($this->kitDownloaded) {
            $this->uninstallDownloadedKit();
        }

        throw new RuntimeException($message);
    }

    private function uninstallDownloadedKit(): void
    {
        spin(
            callback: function (): void {
                $process = $this->runProcess(['composer', 'install', '--no-interaction', '--no-scripts']);

                if (! $process->isSuccessful()) {
                    warning("  Could not remove starter kit package: {$process->getErrorOutput()}");
                }
            },
            message: 'Removing the starter kit...',
        );
    }
}
