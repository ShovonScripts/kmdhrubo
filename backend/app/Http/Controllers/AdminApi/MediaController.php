<?php

declare(strict_types=1);

namespace App\Http\Controllers\AdminApi;

use App\Actions\Media\StoreMedia;
use App\Enums\MediaKind;
use App\Http\Controllers\Controller;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use DomainException;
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
                    ->orWhere('alt_text', 'like', "%{$search}%")
                    ->orWhere('filename', 'like', "%{$search}%");
            });
        }

        $items = $query->limit(60)->get();

        return response()->json([
            'data' => $items->map(fn (Media $media): array => self::formatAdminItem($media, $request))->all(),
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

        try {
            $media = $storeMedia->handle(
                $file,
                Auth::user(),
                $request->string('folder', '/')->toString(),
                $request->input('alt_text'),
            );
        } catch (DomainException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }

        $fresh = $media->fresh() ?? $media;

        return response()->json([
            'data' => self::formatAdminItem($fresh, $request),
        ], 201);
    }

    /** @return array<string, mixed> */
    public static function formatAdminItem(Media $media, ?Request $request = null): array
    {
        $resolved = $request
            ? MediaResource::make($media)->resolve($request)
            : MediaResource::make($media)->resolve();

        return array_merge($resolved, [
            'db_id' => $media->id,
            'original_name' => $media->original_name,
            'filename' => $media->filename,
            'extension' => $media->extension,
            'mime_type' => $media->mime_type,
            'kind' => $media->kind->value,
            'size_bytes' => $media->size_bytes,
            'folder' => $media->folder,
        ]);
    }
}
