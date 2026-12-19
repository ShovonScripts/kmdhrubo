<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\Analytics\IngestEvent;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CollectController extends Controller
{
    public function __invoke(Request $request, IngestEvent $ingest): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'string', 'in:pageview,engagement,outbound_click,file_download,cv_download,search,custom'],
            'path' => ['required', 'string', 'max:512'],
            'title' => ['nullable', 'string', 'max:200'],
            'referrer' => ['nullable', 'string', 'max:1024'],
            'content_type' => ['nullable', 'string', 'max:20'],
            'content_id' => ['nullable', 'integer'],
            'scroll_depth' => ['nullable', 'integer', 'min:0', 'max:100'],
            'active_seconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
            'utm_source' => ['nullable', 'string', 'max:100'],
            'utm_medium' => ['nullable', 'string', 'max:100'],
            'utm_campaign' => ['nullable', 'string', 'max:150'],
            'props' => ['nullable', 'array', 'max:5'],
        ]);

        $ingest->handle(
            $validated,
            $request->ip() ?? '0.0.0.0',
            $request->userAgent(),
        );

        return response()->json(['accepted' => true], 202);
    }
}
