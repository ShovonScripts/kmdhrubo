<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Models\Post;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase2ApiContractTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_draft_and_scheduled_posts_never_leak_to_public_endpoints(): void
    {
        $author = User::factory()->create();

        Post::create([
            'author_id' => $author->id,
            'title' => 'Published Essay',
            'slug' => 'published-essay',
            'status' => ContentStatus::Published,
            'published_at' => now()->subHour(),
            'content_json' => ['type' => 'doc', 'attrs' => ['schemaVersion' => 1], 'content' => []],
            'content_html' => '<p>Published</p>',
            'content_text' => 'Published',
        ]);

        Post::create([
            'author_id' => $author->id,
            'title' => 'Secret Draft',
            'slug' => 'secret-draft',
            'status' => ContentStatus::Draft,
        ]);

        Post::create([
            'author_id' => $author->id,
            'title' => 'Future Scheduled',
            'slug' => 'future-scheduled',
            'status' => ContentStatus::Scheduled,
            'published_at' => now()->addDay(),
        ]);

        $this->get('/api/v1/posts')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'published-essay');

        $this->get('/api/v1/posts/secret-draft')->assertStatus(404);
        $this->get('/api/v1/posts/future-scheduled')->assertStatus(404);

        $this->get('/api/v1/sitemap')
            ->assertOk()
            ->assertJsonFragment(['url' => 'https://kmdhrubo.com/blog/published-essay'])
            ->assertJsonMissing(['url' => 'https://kmdhrubo.com/blog/secret-draft']);
    }

    public function test_home_menus_pages_and_feed_endpoints_return_expected_shapes(): void
    {
        $this->get('/api/v1/home')
            ->assertOk()
            ->assertJsonStructure(['data' => ['sections']]);

        $this->get('/api/v1/menus/header')
            ->assertOk()
            ->assertJsonPath('data.key', 'header');

        $this->get('/api/v1/pages/privacy')
            ->assertOk()
            ->assertJsonPath('data.slug', 'privacy');

        $this->get('/api/v1/feed')
            ->assertOk()
            ->assertJsonStructure(['data']);
    }
}
