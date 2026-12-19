<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ContactStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Contact extends Model
{
    use HasFactory, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'ulid',
        'name',
        'email',
        'category',
        'subject',
        'message',
        'status',
        'admin_notes',
        'source_path',
        'ip_hash',
        'spam_score',
        'consented_at',
        'replied_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $contact): void {
            if (! $contact->ulid) {
                $contact->ulid = (string) Str::ulid();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'status' => ContactStatus::class,
            'spam_score' => 'integer',
            'consented_at' => 'datetime',
            'replied_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }
}
