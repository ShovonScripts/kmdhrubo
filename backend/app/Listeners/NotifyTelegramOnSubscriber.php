<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\NotificationEvent;
use App\Events\SubscriberConfirmed;
use App\Services\Telegram\TelegramNotifier;

class NotifyTelegramOnSubscriber
{
    public function __construct(private readonly TelegramNotifier $notifier) {}

    public function handle(SubscriberConfirmed $event): void
    {
        $subscriber = $event->subscriber;
        $text = sprintf(
            "<b>New Confirmed Subscriber</b>\nEmail: %s\nSource: %s",
            e($subscriber->email),
            e((string) ($subscriber->source ?? 'website')),
        );

        $this->notifier->notify(
            NotificationEvent::SubscriberConfirmed,
            $text,
            ['subscriber_ulid' => $subscriber->ulid],
            'subscriber',
            $subscriber->id,
        );
    }
}
