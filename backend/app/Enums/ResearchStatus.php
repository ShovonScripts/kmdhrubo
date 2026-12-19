<?php

declare(strict_types=1);

namespace App\Enums;

enum ResearchStatus: string
{
    case Ongoing = 'ongoing';
    case Completed = 'completed';
    case UnderReview = 'under_review';
    case Published = 'published';
}
