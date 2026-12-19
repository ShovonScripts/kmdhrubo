<?php

declare(strict_types=1);

namespace App\Enums;

enum TalkShowMode: string
{
    case Embed = 'embed';
    case External = 'external';
}
