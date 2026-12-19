<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Http\Request;

class RecordLoginMetadata
{
    public function __construct(private readonly Request $request) {}

    public function handle(Login $event): void
    {
        $user = $event->user;
        if (! $user instanceof User) {
            return;
        }

        $ip = $this->request->ip() ?? '';
        $ipHash = hash_hmac('sha256', $ip, (string) config('app.key'));

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip_hash' => $ipHash,
        ])->saveQuietly();
    }
}
