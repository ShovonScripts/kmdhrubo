<?php

declare(strict_types=1);

namespace App\Enums;

enum ExperienceType: string
{
    case Journalism = 'journalism';
    case Academic = 'academic';
    case Research = 'research';
    case Media = 'media';
    case Other = 'other';
}
