<?php

declare(strict_types=1);

namespace App\Enums;

enum PublicationLinkStatus: string
{
    case Unknown = 'unknown';
    case Ok = 'ok';
    case Broken = 'broken';
}
