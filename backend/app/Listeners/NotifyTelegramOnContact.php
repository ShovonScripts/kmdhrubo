<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\NotificationEvent;
use App\Events\ContactReceived;
use App\Services\Telegram\TelegramNotifier;
use Illuminate\Support\Str;

class NotifyTelegramOnContact
{
    public function __construct(private readonly TelegramNotifier $notifier) {}

    public function handle(ContactReceived $event): void
    {
        $contact = $event->contact;
        $text = sprintf(
            "<b>New Contact Message</b>\nFrom: %s (%s)\nCategory: %s\nSubject: %s\n\n%s",
            e($contact->name),
            e($contact->email),
            e($contact->category),
            e($contact->subject),
            e(Str::limit($contact->message, 300)),
        );

        $this->notifier->notify(
            NotificationEvent::ContactReceived,
            $text,
            ['contact_ulid' => $contact->ulid],
            'contact',
            $contact->id,
        );
    }
}
