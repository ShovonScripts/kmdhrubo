<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\Newsletter\SubscribeEmail;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    public function subscribe(Request $request, SubscribeEmail $action): JsonResponse
    {
        if (! config('kmdhrubo.features.newsletter', true)) {
            abort(404);
        }

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:191'],
            'source' => ['nullable', 'string', 'max:40'],
        ]);

        $action->subscribe(
            $validated['email'],
            $request->ip() ?? '',
            $validated['source'] ?? 'website',
        );

        // Identical response regardless of whether email was new or already subscribed (AC-NEWS-01)
        return response()->json([
            'data' => [
                'message' => 'If that email is eligible, a confirmation link has been sent.',
            ],
        ], 202);
    }

    public function confirm(Request $request, SubscribeEmail $action): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'min:10'],
        ]);

        $confirmed = $action->confirm($validated['token']);

        return response()->json([
            'data' => [
                'confirmed' => $confirmed,
            ],
        ]);
    }

    public function unsubscribe(Request $request, SubscribeEmail $action): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'min:10'],
        ]);

        $action->unsubscribe($validated['token']);

        return response()->json([
            'data' => [
                'unsubscribed' => true,
            ],
        ]);
    }
}
