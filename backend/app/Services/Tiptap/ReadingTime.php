<?php

declare(strict_types=1);

namespace App\Services\Tiptap;

class ReadingTime
{
    public function wordCount(string $plainText): int
    {
        $trimmed = trim($plainText);
        if ($trimmed === '') {
            return 0;
        }

        return str_word_count($trimmed);
    }

    public function minutes(string $plainText, ?int $wpm = null): int
    {
        $words = $this->wordCount($plainText);
        $speed = max(1, $wpm ?? (int) config('kmdhrubo.reading_speed_wpm', 220));

        return max(1, (int) ceil($words / $speed));
    }
}
