<?php

namespace App\Http\Controllers;

use App\Support\MediaUrl;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class SignatureController extends Controller
{
    public function getSignatures()
    {
        $signatures = auth()->user()
            ->getMedia('signature')
            ->map(fn (Media $media) => [
                ...MediaUrl::payload($media),
                'url' => MediaUrl::url($media),
            ])
            ->values();

        return response()->json($signatures);
    }

    public function saveSignInServer(Request $request)
    {
        $request->validate([
            'firma' => 'required|image|max:4096',
        ]);

        $media = auth()->user()
            ->addMediaFromRequest('firma')
            ->toMediaCollection('signature');

        return response()->json([
            'message' => 'Firma guardada correctamente',
            'id' => $media->getKey(),
            'url' => MediaUrl::url($media),
        ]);
    }

    public function destroy(Media $media)
    {
        abort_unless(
            $media->model_type === auth()->user()::class && (int) $media->model_id === (int) auth()->id(),
            403
        );

        $media->delete();

        return response()->json(['message' => 'Firma eliminada']);
    }
}