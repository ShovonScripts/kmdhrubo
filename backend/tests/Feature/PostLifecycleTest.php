<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Content\ChangeSlug;
use App\Actions\Content\DuplicatePost;
use App\Actions\Content\PublishContent;
use App\Actions\Content\ScheduleContent;
use App\Enums\ContentStatus;
use App\Jobs\RevalidateFrontend;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\SearchIndex;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class PostLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_publish_content_updates_status_search_index_and_queues_revalidation(): void
    {
        Queue::fake();
        $author = User::factory()->create();

        $post = Post::create([
            'author_id' => $author->id,
            'title' => 'Editorial Standards',
            'slug' => 'editorial-standards',
            'content_json' => [
                'type' => 'doc',
                'attrs' => ['schemaVersion' => 1],
                'content' => [
                    ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Journalism requires verification.']]],
                ],
            ],
        ]);

        app(PublishContent::class)->handle($post, $author);

        $post->refresh();
        $this->assertSame(ContentStatus::Published, $post->status);
        $this->assertNotNull($post->published_at);
        $this->assertStringContainsString('Journalism requires verification.', (string) $post->content_text);
        $this->assertDatabaseHas('search_index', [
            'searchable_type' => 'post',
            'searchable_id' => $post->id,
            'url_path' => '/blog/editorial-standards',
        ]);
        Queue::assertPushed(RevalidateFrontend::class);
    }

    public function test_scheduled_post_is_published_when_due(): void
    {
        Queue::fake();
        Carbon::setTestNow('2026-12-19 10:00:00');
        $author = User::factory()->create();

        $post = Post::create([
            'author_id' => $author->id,
            'title' => 'Future Article',
            'slug' => 'future-article',
            'content_json' => [
                'type' => 'doc',
                'attrs' => ['schemaVersion' => 1],
                'content' => [
                    ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Scheduled body.']]],
                ],
            ],
        ]);

        app(ScheduleContent::class)->handle($post, now()->addMinutes(15));
        $this->assertSame(ContentStatus::Scheduled, $post->fresh()->status);

        Carbon::setTestNow('2026-12-19 10:16:00');
        $this->artisan('content:publish-due')->assertExitCode(0);

        $this->assertSame(ContentStatus::Published, $post->fresh()->status);
        Carbon::setTestNow();
    }

    public function test_changing_published_slug_creates_301_redirect_and_duplicate_creates_draft(): void
    {
        Queue::fake();
        $author = User::factory()->create();

        $post = Post::create([
            'author_id' => $author->id,
            'title' => 'Original Title',
            'slug' => 'original-title',
            'content_json' => [
                'type' => 'doc',
                'attrs' => ['schemaVersion' => 1],
                'content' => [
                    ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Body text.']]],
                ],
            ],
        ]);

        app(PublishContent::class)->handle($post, $author);
        app(ChangeSlug::class)->handle($post, 'updated-title');

        $redirect = Redirect::query()->where('from_path', '/blog/original-title')->first();
        $this->assertNotNull($redirect);
        $this->assertSame('/blog/updated-title', $redirect->to_url);
        $this->assertSame(301, $redirect->status_code);

        $copy = app(DuplicatePost::class)->handle($post, $author);
        $this->assertSame(ContentStatus::Draft, $copy->status);
        $this->assertNotSame($post->slug, $copy->slug);
        $this->assertSame(1, SearchIndex::query()->count());
    }
}
