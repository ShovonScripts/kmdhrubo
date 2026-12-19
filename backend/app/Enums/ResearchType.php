<?php

declare(strict_types=1);

namespace App\Enums;

enum ResearchType: string
{
    case Project = 'project';
    case Paper = 'paper';
    case WorkingPaper = 'working_paper';
    case PublishedResearch = 'published_research';
    case Conference = 'conference';
    case AcademicProject = 'academic_project';
    case Document = 'document';
}
