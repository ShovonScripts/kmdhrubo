<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\Frontend\RevalidationClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RevalidateFrontend implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [5, 15, 60, 300, 900];

    /** @param list<string> $tags */
    public function __construct(public readonly array $tags)
    {
        $this->onQueue('critical');
    }

    public function handle(RevalidationClient $client): void
    {
        $client->revalidate($this->tags);
    }
}
