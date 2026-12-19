<?php

declare(strict_types=1);

namespace App\Enums;

enum ResearchFileKind: string
{
    case Pdf = 'pdf';
    case Dataset = 'dataset';
    case Slides = 'slides';
    case Other = 'other';
}
