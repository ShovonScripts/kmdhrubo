<?php

declare(strict_types=1);

namespace App\Services\Search;

use App\Enums\ContentStatus;
use App\Enums\TalkShowMode;
use App\Models\Page;
use App\Models\Post;
use App\Models\Publication;
use App\Models\ResearchProject;
use App\Models\SearchIndex;
use App\Models\TalkShow;

class SearchIndexer
{
    public function indexPost(Post $post): void
    {
        if ($post->status !== ContentStatus::Published || $post->trashed()) {
            $this->remove('post', $post->id);

            return;
        }

        SearchIndex::query()->updateOrCreate(
            ['searchable_type' => 'post', 'searchable_id' => $post->id],
            [
                'content_type' => 'post',
                'title' => $post->title,
                'body' => trim(implode(' ', array_filter([
                    $post->subtitle,
                    $post->excerpt,
                    $post->content_text,
                ]))),
                'url_path' => "/blog/{$post->slug}",
                'external_url' => null,
                'published_at' => $post->published_at,
            ],
        );
    }

    public function indexPage(Page $page): void
    {
        if ($page->status !== ContentStatus::Published || ! $page->show_in_search || $page->trashed()) {
            $this->remove('page', $page->id);

            return;
        }

        SearchIndex::query()->updateOrCreate(
            ['searchable_type' => 'page', 'searchable_id' => $page->id],
            [
                'content_type' => 'page',
                'title' => $page->title,
                'body' => (string) ($page->content_text ?? ''),
                'url_path' => $page->slug === 'home' ? '/' : "/{$page->slug}",
                'external_url' => null,
                'published_at' => $page->published_at,
            ],
        );
    }

    public function indexTalkShow(TalkShow $show): void
    {
        if ($show->status !== ContentStatus::Published || $show->trashed()) {
            $this->remove('talk_show', $show->id);

            return;
        }

        SearchIndex::query()->updateOrCreate(
            ['searchable_type' => 'talk_show', 'searchable_id' => $show->id],
            [
                'content_type' => 'talk_show',
                'title' => $show->headline,
                'body' => trim(implode(' ', array_filter([$show->subheadline, $show->program_name, $show->description_text]))),
                'url_path' => $show->mode === TalkShowMode::Embed ? "/talk-shows/{$show->slug}" : null,
                'external_url' => $show->mode === TalkShowMode::External ? $show->external_url : null,
                'published_at' => $show->published_at,
            ],
        );
    }

    public function indexPublication(Publication $publication): void
    {
        if ($publication->status !== ContentStatus::Published || $publication->trashed()) {
            $this->remove('publication', $publication->id);

            return;
        }

        SearchIndex::query()->updateOrCreate(
            ['searchable_type' => 'publication', 'searchable_id' => $publication->id],
            [
                'content_type' => 'publication',
                'title' => $publication->headline,
                'body' => (string) ($publication->description ?? ''),
                'url_path' => null,
                'external_url' => $publication->original_url,
                'published_at' => $publication->published_at,
            ],
        );
    }

    public function indexResearch(ResearchProject $project): void
    {
        if ($project->status !== ContentStatus::Published || $project->trashed()) {
            $this->remove('research_project', $project->id);

            return;
        }

        SearchIndex::query()->updateOrCreate(
            ['searchable_type' => 'research_project', 'searchable_id' => $project->id],
            [
                'content_type' => 'research',
                'title' => $project->title,
                'body' => trim(implode(' ', array_filter([$project->venue, $project->abstract_text]))),
                'url_path' => "/research/{$project->slug}",
                'external_url' => null,
                'published_at' => $project->published_at,
            ],
        );
    }

    public function remove(string $searchableType, int $searchableId): void
    {
        SearchIndex::query()
            ->where('searchable_type', $searchableType)
            ->where('searchable_id', $searchableId)
            ->delete();
    }
}
