<?php

declare(strict_types=1);

namespace Shopper\Api\Concerns;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

trait SerializesMedia
{
    /**
     * @return list<string>
     */
    public static function mediaEagerLoads(object $model): array
    {
        return method_exists($model, 'getMedia') ? ['media'] : [];
    }

    /**
     * Every media in the default (images) collection.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function imagesPayload(): array
    {
        return $this->mediaPayload((string) config('shopper.media.storage.collection_name', 'default'));
    }

    /**
     * The thumbnail media, optionally falling back to the first gallery image.
     *
     * @return array<string, mixed>|null
     */
    protected function thumbnailPayload(bool $withFallback = false): ?array
    {
        if ($withFallback && method_exists($this->resource, 'getThumbnail')) {
            $media = $this->resource->getThumbnail();

            return $media instanceof Media ? $this->mediaToArray($media) : null;
        }

        return $this->firstMediaPayload((string) config('shopper.media.storage.thumbnail_collection', 'thumbnail'));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function filesPayload(?Model $owner = null): array
    {
        $owner ??= $this->resource;

        if (! method_exists($owner, 'getMedia')) {
            return [];
        }

        return $owner->getMedia('files')
            ->map(fn (Media $media): array => [
                'id' => $media->uuid,
                'name' => $media->name,
                'extension' => $media->extension,
                'size' => $media->size,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function mediaPayload(string $collection): array
    {
        if (! method_exists($this->resource, 'getMedia')) {
            return [];
        }

        return $this->resource->getMedia($collection)
            ->map(fn (Media $media): array => $this->mediaToArray($media))
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function firstMediaPayload(string $collection): ?array
    {
        if (! method_exists($this->resource, 'getFirstMedia')) {
            return null;
        }

        $media = $this->resource->getFirstMedia($collection);

        return $media instanceof Media ? $this->mediaToArray($media) : null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function mediaToArray(Media $media): array
    {
        return [
            'id' => $media->uuid,
            'url' => $media->getFullUrl(),
            'conversions' => $this->conversionUrls($media),
            'name' => $media->name,
            'extension' => $media->extension,
            'created_at' => $media->created_at?->toIso8601String(),
            'updated_at' => $media->updated_at?->toIso8601String(),
        ];
    }

    /**
     * The resized variants a storefront should display instead of the original.
     * Read from the media row rather than from the configured conversions, so
     * an image uploaded before a conversion existed never advertises a url
     * pointing at a file that was never written.
     *
     * @return array<string, string>
     */
    protected function conversionUrls(Media $media): array
    {
        return $media->getGeneratedConversions()
            ->filter()
            ->map(fn (mixed $generated, string $name): string => $media->getFullUrl($name))
            ->all();
    }
}
