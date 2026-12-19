<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SubscriberStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Subscriber extends Model
{
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'ulid',
        'email',
        'status',
        'confirm_token_hash',
        'unsubscribe_token_hash',
        'confirmed_at',
        'unsubscribed_at',
        'source',
        'ip_hash',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $subscriber): void {
            if (! $subscriber->ulid) {
                $subscriber->ulid = (string) Str::ulid();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'status' => SubscriberStatus::class,
            'confirmed_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
        ];
    }
}
