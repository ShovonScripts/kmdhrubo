<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\Contact\StoreContactMessage;
use App\Http\Controllers\Controller;
use App\Services\SettingsService;
use App\Services\Spam\TurnstileVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function options(SettingsService $settings): JsonResponse
    {
        return response()->json([
            'data' => [
                'categories' => $settings->get('contact', 'categories', ['General Inquiry', 'Editorial / Pitch', 'Speaking / Media']),
                'public_email' => $settings->get('contact', 'public_email'),
            ],
        ]);
    }

    public function store(
        Request $request,
        StoreContactMessage $action,
        TurnstileVerifier $turnstile,
    ): JsonResponse {
        // Honeypot check
        if ($request->filled('website')) {
            return response()->json([
                'error' => [
                    'code' => 'spam_detected',
                    'message' => 'Submission rejected.',
                    'status' => 422,
                    'request_id' => $request->attributes->get('request_id'),
                ],
            ], 422);
        }

        // Time-trap check (< 2 seconds)
        $startedAt = $request->integer('_form_started_at');
        if ($startedAt > 0 && (now()->timestamp - $startedAt) < 2) {
            return response()->json([
                'error' => [
                    'code' => 'spam_detected',
                    'message' => 'Submission too fast.',
                    'status' => 422,
                    'request_id' => $request->attributes->get('request_id'),
                ],
            ], 422);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:191'],
            'category' => ['required', 'string', 'max:60'],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'source_path' => ['nullable', 'string', 'max:255'],
            'turnstile_token' => ['nullable', 'string'],
        ]);

        if (! $turnstile->verify($validated['turnstile_token'] ?? null, $request->ip())) {
            return response()->json([
                'error' => [
                    'code' => 'spam_detected',
                    'message' => 'Verification failed.',
                    'status' => 422,
                    'request_id' => $request->attributes->get('request_id'),
                ],
            ], 422);
        }

        $contact = $action->handle($validated, $request->ip() ?? '');

        return response()->json([
            'data' => [
                'id' => $contact->ulid,
                'message' => "Message sent. Thank you — I'll reply soon.",
            ],
        ], 201);
    }
}
