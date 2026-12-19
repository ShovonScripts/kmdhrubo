<?php

declare(strict_types=1);

namespace App\Actions\Newsletter;

use App\Enums\SubscriberStatus;
use App\Events\SubscriberConfirmed;
use App\Models\Subscriber;
use Illuminate\Support\Str;

class SubscribeEmail
{
    public function subscribe(string $email, string $ip, ?string $source = 'website'): ?string
    {
        $normalized = strtolower(trim($email));
        $ipHash = hash_hmac('sha256', $ip, (string) config('app.key'));

        $existing = Subscriber::query()->where('email', $normalized)->first();
        if ($existing && $existing->status === SubscriberStatus::Confirmed) {
            return null;
        }

        $plainConfirmToken = Str::random(40);
        $plainUnsubToken = Str::random(40);

        Subscriber::query()->updateOrCreate(
            ['email' => $normalized],
            [
                'status' => SubscriberStatus::Pending,
                'confirm_token_hash' => hash('sha256', $plainConfirmToken),
                'unsubscribe_token_hash' => hash('sha256', $plainUnsubToken),
                'source' => $source,
                'ip_hash' => $ipHash,
            ],
        );

        return $plainConfirmToken;
    }

    public function confirm(string $token): bool
    {
        $hash = hash('sha256', $token);
        $subscriber = Subscriber::query()
            ->where('confirm_token_hash', $hash)
            ->where('status', SubscriberStatus::Pending->value)
            ->first();

        if (! $subscriber) {
            return false;
        }

        $subscriber->forceFill([
            'status' => SubscriberStatus::Confirmed,
            'confirmed_at' => now(),
            'confirm_token_hash' => null,
        ])->save();

        SubscriberConfirmed::dispatch($subscriber);

        return true;
    }

    public function unsubscribe(string $token): bool
    {
        $hash = hash('sha256', $token);
        $subscriber = Subscriber::query()
            ->where('unsubscribe_token_hash', $hash)
            ->first();

        if (! $subscriber) {
            return false;
        }

        $subscriber->forceFill([
            'status' => SubscriberStatus::Unsubscribed,
            'unsubscribed_at' => now(),
        ])->save();

        return true;
    }
}
