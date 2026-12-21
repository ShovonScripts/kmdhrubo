<?php

declare(strict_types=1);

namespace App\Enums;

enum NotificationEvent: string
{
    case PublicVisit = 'public_visit';
    case ContactReceived = 'contact_received';
    case SubscriberConfirmed = 'subscriber_confirmed';
    case ArticlePublished = 'article_published';
    case ArticleScheduled = 'article_scheduled';
    case SuspiciousLogin = 'suspicious_login';
    case WebsiteError = 'website_error';
    case DailyReport = 'daily_report';
    case WeeklyReport = 'weekly_report';
}
