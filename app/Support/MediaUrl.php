<?php

namespace App\Support;

use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaUrl
{
    /**
     * Colecciones que administra el portal (firmas). Se sirven desde el
     * almacenamiento propio del portal para no depender del disco del ERP.
     */
    private const LOCAL_COLLECTIONS = ['signature'];

    public static function url(?Media $media): ?string
    {
        if (! $media) {
            return null;
        }

        if (in_array($media->collection_name, self::LOCAL_COLLECTIONS, true)) {
            return route('media.show', $media->getKey(), false);
        }

        return self::externalUrl($media->getUrl());
    }

    public static function payload(?Media $media): ?array
    {
        if (! $media) {
            return null;
        }

        $mime = (string) $media->mime_type;

        return [
            'id' => $media->getKey(),
            'name' => $media->name,
            'file_name' => $media->file_name,
            'mime_type' => $mime,
            'url' => self::url($media),
            'is_image' => str_starts_with($mime, 'image/'),
            'size' => $media->size,
        ];
    }

    /**
     * @param  iterable<Media>  $media
     */
    public static function collection(iterable $media): array
    {
        return collect($media)
            ->map(fn (Media $item) => self::payload($item))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @param  iterable<Media>  $media
     */
    public static function images(iterable $media): array
    {
        return collect($media)
            ->filter(fn (Media $item) => str_starts_with((string) $item->mime_type, 'image/'))
            ->map(fn (Media $item) => self::payload($item))
            ->values()
            ->all();
    }

    /**
     * @param  iterable<Media>  $media
     */
    public static function documents(iterable $media): array
    {
        return collect($media)
            ->reject(fn (Media $item) => str_starts_with((string) $item->mime_type, 'image/'))
            ->map(fn (Media $item) => self::payload($item))
            ->values()
            ->all();
    }

    private static function externalUrl(string $url): string
    {
        $base = config('portal.media_base_url');

        if (! $base) {
            return $url;
        }

        $path = parse_url($url, PHP_URL_PATH) ?: '';
        $query = parse_url($url, PHP_URL_QUERY);

        return rtrim($base, '/') . $path . ($query ? '?' . $query : '');
    }
}
