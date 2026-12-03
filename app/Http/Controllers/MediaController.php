<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\DesignAuthorization;
use App\Models\Quote;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaController extends Controller
{
    private const ALLOWED_MODELS = [
        Branch::class,
        Quote::class,
        DesignAuthorization::class,
    ];

    public function show(Media $media)
    {
        abort_unless(in_array($media->model_type, self::ALLOWED_MODELS, true), 403);
        abort_unless($media->collection_name === 'signature', 403);

        if ($media->model_type === Branch::class) {
            abort_unless((int) $media->model_id === (int) auth()->id(), 403);
        } else {
            abort_unless((int) $media->model->branch_id === (int) auth()->id(), 403);
        }

        $path = $media->getPath();

        if (! is_file($path)) {
            // Firmas históricas que viven en el almacenamiento del ERP.
            return redirect()->away(
                rtrim(config('portal.media_base_url'), '/') . '/storage/' . $media->getKey() . '/' . $media->file_name
            );
        }

        return response()->file($path, [
            'Content-Type' => $media->mime_type ?: 'application/octet-stream',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
