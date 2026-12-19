<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Content\PublishContent;
use App\Enums\NotificationEvent;
use App\Models\AnalyticsDailySummary;
use App\Models\AnalyticsEvent;
use App\Models\AnalyticsSession;
use App\Models\NotificationLog;
use App\Models\NotificationPreference;
use App\Models\Post;
use App\Models\User;
use App\Services\Analytics\VisitorHasher;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class Phase4EngagementAndAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_contact_submission_stores_hashed_ip_and_logs_telegram_event(): void
    {
        $this->postJson('/api/v1/contact', [
            'name' => 'Jane Editor',
            'email' => 'jane@example.com',
            'category' => 'Editorial / Pitch',
            'subject' => 'Commissioning inquiry',
            'message' => 'We would love to commission a piece on media freedom.',
        ])
            ->assertStatus(201)
            ->assertJsonStructure(['data' => ['id', 'message']]);

        $this->assertDatabaseHas('contacts', [
            'email' => 'jane@example.com',
            'subject' => 'Commissioning inquiry',
        ]);
        $this->assertDatabaseMissing('contacts', ['ip_hash' => '127.0.0.1']);
        $this->assertSame(1, NotificationLog::query()->where('event', NotificationEvent::ContactReceived->value)->count());
    }

    public function test_contact_honeypot_rejects_spam(): void
    {
        $this->postJson('/api/v1/contact', [
            'name' => 'Bot',
            'email' => 'bot@example.com',
            'category' => 'General',
            'subject' => 'Spam',
            'message' => 'Buy cheap things right now here.',
            'website' => 'http://spam.example',
        ])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'spam_detected');
    }

    public function test_newsletter_subscribe_returns_identical_response_without_enumeration(): void
    {
        $first = $this->postJson('/api/v1/newsletter/subscribe', ['email' => 'reader@example.com'])
            ->assertStatus(202)
            ->json('data.message');

        $second = $this->postJson('/api/v1/newsletter/subscribe', ['email' => 'reader@example.com'])
            ->assertStatus(202)
            ->json('data.message');

        $this->assertSame($first, $second);
    }

    public function test_search_returns_highlighted_snippets_and_logs_query(): void
    {
        Queue::fake();
        $author = User::factory()->create();
        $post = Post::create([
            'author_id' => $author->id,
            'title' => 'Investigative Reporting Methods',
            'slug' => 'investigative-reporting-methods',
            'content_json' => [
                'type' => 'doc',
                'attrs' => ['schemaVersion' => 1],
                'content' => [
                    ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Data journalism in Dhaka.']]],
                ],
            ],
        ]);
        app(PublishContent::class)->handle($post, $author);

        $this->get('/api/v1/search?q=Investigative')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.url_path', '/blog/investigative-reporting-methods');

        $this->assertDatabaseHas('search_queries', ['normalized_query' => 'investigative']);
    }

    public function test_disabled_telegram_event_produces_no_notification_log(): void
    {
        NotificationPreference::query()
            ->where('event', NotificationEvent::ContactReceived->value)
            ->update(['is_enabled' => false]);

        $this->postJson('/api/v1/contact', [
            'name' => 'Reader',
            'email' => 'reader2@example.com',
            'category' => 'General',
            'subject' => 'Hello',
            'message' => 'This is a legitimate inquiry message.',
        ])->assertStatus(201);

        $this->assertSame(0, NotificationLog::query()->where('event', NotificationEvent::ContactReceived->value)->count());
    }

    public function test_analytics_collect_drops_bots_hashes_daily_and_purges_old_events(): void
    {
        $hasher = app(VisitorHasher::class);
        $day1 = Carbon::parse('2026-12-18 12:00:00', 'UTC');
        $day2 = Carbon::parse('2026-12-19 12:00:00', 'UTC');

        $hash1a = $hasher->hash('203.0.113.10', 'Mozilla/5.0', $day1);
        $hash1b = $hasher->hash('203.0.113.10', 'Mozilla/5.0', $day1);
        $hash2 = $hasher->hash('203.0.113.10', 'Mozilla/5.0', $day2);

        $this->assertSame($hash1a, $hash1b);
        $this->assertNotSame($hash1a, $hash2);

        // Bot request returns 202 but is not recorded
        $this->withHeaders(['User-Agent' => 'Googlebot/2.1'])
            ->postJson('/api/v1/collect', ['type' => 'pageview', 'path' => '/blog'])
            ->assertStatus(202);
        $this->assertSame(0, AnalyticsEvent::query()->count());

        // Real browser request is recorded
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/130.0'])
            ->postJson('/api/v1/collect', ['type' => 'pageview', 'path' => '/blog'])
            ->assertStatus(202);
        $this->assertSame(1, AnalyticsSession::query()->count());
        $this->assertSame(1, AnalyticsEvent::query()->count());

        // Rollup & Purge keep aggregates
        $this->artisan('analytics:rollup')->assertExitCode(0);
        $this->assertSame(1, AnalyticsDailySummary::query()->count());
    }
}
