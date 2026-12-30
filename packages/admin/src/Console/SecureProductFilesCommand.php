<?php

declare(strict_types=1);

namespace Shopper\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Shopper\Core\Models\Contracts\Product;
use Spatie\MediaLibrary\MediaCollections\Filesystem;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\RemoteFile;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Throwable;

#[AsCommand(name: 'shopper:files:secure')]
final class SecureProductFilesCommand extends Command
{
    protected $signature = 'shopper:files:secure';

    protected $description = 'Move the files of virtual products to the disk set in "shopper.media.storage.files_disk"';

    public function handle(Filesystem $filesystem): int
    {
        $disk = (string) config('shopper.media.storage.files_disk', 'local');

        /** @var class-string<Media> $media */
        $media = config('media-library.media_model');

        $moved = 0;
        $failed = 0;

        $media::query()
            ->where('collection_name', 'files')
            ->where('model_type', resolve(Product::class)->getMorphClass())
            ->where('disk', '!=', $disk)
            ->with('model')
            ->lazyById()
            ->each(function (Media $file) use ($disk, $filesystem, &$moved, &$failed): void {
                try {
                    $this->move($file, $disk, $filesystem);

                    $moved++;
                } catch (Throwable $exception) {
                    $this->components->error(OutputFormatter::escape("[{$file->file_name}] (media #{$file->id}) of product #{$file->model_id} could not be moved off the [{$file->disk}] disk. {$exception->getMessage()}"));

                    $failed++;
                }
            });

        $this->components->info("Moved {$moved} file(s) to the [{$disk}] disk.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function move(Media $file, string $disk, Filesystem $filesystem): void
    {
        $path = $file->getPathRelativeToRoot();
        $source = Storage::disk($file->disk);
        $target = Storage::disk($disk);

        if ($source->fileMissing($path)) {
            throw new RuntimeException("The file [{$path}] is missing or its folder cannot be read.");
        }

        $copy = $file->replicate(['uuid']);
        $copy->disk = $disk;
        $copy->conversions_disk = $disk;
        $copy->generated_conversions = [];
        $copy->responsive_images = [];

        try {
            $copy->getConnection()->transaction(function () use ($file, $path, $filesystem, $source, $target, $copy): void {
                $copy->save();

                $filesystem->copyToMediaLibraryFromRemote(new RemoteFile($path, $file->disk), $copy);

                if ($target->size($copy->getPathRelativeToRoot()) !== $source->size($path)) {
                    throw new RuntimeException('The copy is incomplete.');
                }
            });
        } catch (Throwable $exception) {
            $copy->forceDelete();

            throw $exception;
        }

        rescue(fn (): bool => $source->delete($path));

        if ($source->fileExists($path)) {
            $copy->forceDelete();

            throw new RuntimeException("The original file [{$path}] cannot be deleted.");
        }

        $file->forceDelete();
    }
}
