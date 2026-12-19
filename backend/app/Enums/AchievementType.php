<?php

declare(strict_types=1);

namespace App\Enums;

enum AchievementType: string
{
    case Award = 'award';
    case Certification = 'certification';
    case Scholarship = 'scholarship';
    case Academic = 'academic';
    case Recognition = 'recognition';
    case Milestone = 'milestone';
}
