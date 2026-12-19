<?php

declare(strict_types=1);

namespace App\Http\Controllers\AdminApi;

use App\Actions\Media\StoreMedia;
use App\Enums\MediaKind;
use App\Http\Controllers\Controller;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MediaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $kind = $request->string('kind')->toString();
        $search = $request->string('q')->toString();

        $query = Media::query()->latest('id');

        if ($kind !== '' && MediaKind::tryFrom($kind) !== null) {
            $query->where('kind', $kind);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('original_name', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('alt_text', 'like', "%{$search}%");
            });
        }

        $items = $query->limit(40)->get();

        return response()->json([
            'data' => MediaResource::collection($items),
        ]);
    }

    public function upload(Request $request, StoreMedia $storeMedia): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file'],
            'folder' => ['nullable', 'string', 'max:120'],
            'alt_text' => ['nullable', 'string', 'max:255'],
        ]);

        $file = $request->file('file');
        $media = $storeMedia->handle(
            $file,
            Auth::user(),
            $request->string('folder', '/')->toString(),
            $request->input('alt_text'),
        );

        return response()->json([
            'data' => MediaResource::make($media->fresh()),
        ], 201);
    }
}
