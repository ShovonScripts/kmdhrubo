<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationLog extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'event',
        'channel',
        'recipient_ref',
        'payload',
        'status',
        'attempts',
        'error_message',
        'external_message_id',
        'subject_type',
        'subject_id',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'attempts' => 'integer',
            'sent_at' => 'datetime',
        ];
    }
}
