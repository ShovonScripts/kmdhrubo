<?php

declare(strict_types=1);

namespace App\Enums;

enum CategoryScope: string
{
    case Post = 'post';
    case TalkShow = 'talk_show';
    case Publication = 'publication';
    case Research = 'research';
    case Photo = 'photo';
    case Achievement = 'achievement';
}
