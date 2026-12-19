<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AchievementType;
use App\Enums\ContentStatus;
use App\Enums\MediaKind;
use App\Enums\MediaProcessingStatus;
use App\Enums\ResearchFileKind;
use App\Enums\ResearchStatus;
use App\Enums\ResearchType;
use App\Enums\TalkShowMode;
use App\Models\Achievement;
use App\Models\Media;
use App\Models\MediaOrganization;
use App\Models\Photo;
use App\Models\Publication;
use App\Models\ResearchFile;
use App\Models\ResearchProject;
use App\Models\TalkShow;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class Phase3ContentModulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_talk_show_external_mode_returns_404_on_detail_and_excluded_from_sitemap(): void
    {
        TalkShow::create([
            'headline' => 'Embedded Show',
            'slug' => 'embedded-show',
            'mode' => TalkShowMode::Embed,
            'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'show_date' => '2026-10-01',
            'status' => ContentStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        TalkShow::create([
            'headline' => 'External Show',
            'slug' => 'external-show',
            'mode' => TalkShowMode::External,
            'external_url' => 'https://example.com/talk',
            'show_date' => '2026-10-02',
            'status' => ContentStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $this->get('/api/v1/talk-shows')->assertOk()->assertJsonCount(2, 'data');
        $this->get('/api/v1/talk-shows/embedded-show')->assertOk()->assertJsonPath('data.youtube_id', 'dQw4w9WgXcQ');
        $this->get('/api/v1/talk-shows/external-show')->assertStatus(404);

        $this->get('/api/v1/sitemap')
            ->assertOk()
            ->assertJsonFragment(['url' => 'https://kmdhrubo.com/talk-shows/embedded-show'])
            ->assertJsonMissing(['url' => 'https://kmdhrubo.com/talk-shows/external-show']);
    }

    public function test_research_file_download_increments_counter_and_redirects(): void
    {
        $media = Media::create([
            'ulid' => (string) Str::ulid(),
            'disk' => 'public',
            'path' => 'media/2026/12/test/paper.pdf',
            'filename' => 'paper.pdf',
            'original_name' => 'paper.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => 2048,
            'kind' => MediaKind::Document,
            'checksum_sha256' => str_repeat('c', 64),
            'processing_status' => MediaProcessingStatus::Ready,
        ]);

        $project = ResearchProject::create([
            'title' => 'Media Trust Study',
            'slug' => 'media-trust-study',
            'type' => ResearchType::Paper,
            'research_status' => ResearchStatus::Published,
            'doi' => '10.1000/test123',
            'status' => ContentStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $file = ResearchFile::create([
            'research_project_id' => $project->id,
            'media_id' => $media->id,
            'label' => 'Full Paper PDF',
            'file_kind' => ResearchFileKind::Pdf,
            'is_public' => true,
        ]);

        $this->get("/api/v1/research/{$project->slug}")
            ->assertOk()
            ->assertJsonPath('data.doi_url', 'https://doi.org/10.1000/test123');

        $this->get("/api/v1/research/{$project->slug}/files/{$media->ulid}/download")
            ->assertRedirect();

        $this->assertSame(1, $file->fresh()->download_count);
    }

    public function test_photo_gps_is_hidden_unless_show_exact_location_is_true(): void
    {
        $media = Media::create([
            'ulid' => (string) Str::ulid(),
            'disk' => 'public',
            'path' => 'media/2026/12/test/street.jpg',
            'filename' => 'street.jpg',
            'original_name' => 'street.jpg',
            'mime_type' => 'image/jpeg',
            'extension' => 'jpg',
            'size_bytes' => 2048,
            'kind' => MediaKind::Image,
            'checksum_sha256' => str_repeat('d', 64),
            'processing_status' => MediaProcessingStatus::Ready,
        ]);

        Photo::create([
            'media_id' => $media->id,
            'title' => 'Dhaka Morning',
            'slug' => 'dhaka-morning',
            'alt_text' => 'Morning street scene in Dhaka',
            'latitude' => 23.8103,
            'longitude' => 90.4125,
            'show_exact_location' => false,
            'status' => ContentStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $this->get('/api/v1/photography/photos/dhaka-morning')
            ->assertOk()
            ->assertJsonPath('data.latitude', null)
            ->assertJsonPath('data.longitude', null);
    }

    public function test_publications_and_achievements_endpoints_work(): void
    {
        $org = MediaOrganization::create([
            'name' => 'The Daily Star',
            'slug' => 'the-daily-star',
        ]);

        Publication::create([
            'headline' => 'Press Freedom Report',
            'slug' => 'press-freedom-report',
            'media_organization_id' => $org->id,
            'published_on' => '2026-11-10',
            'original_url' => 'https://thedailystar.net/example',
            'status' => ContentStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        Achievement::create([
            'title' => 'Investigative Fellowship',
            'slug' => 'investigative-fellowship',
            'type' => AchievementType::Award,
            'issuer' => 'Media Institute',
            'achieved_on' => '2026-09-01',
            'show_on_timeline' => true,
            'status' => ContentStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $this->get('/api/v1/publications')->assertOk()->assertJsonCount(1, 'data');
        $this->get('/api/v1/publications/outlets')->assertOk()->assertJsonPath('data.0.slug', 'the-daily-star');
        $this->get('/api/v1/achievements')->assertOk()->assertJsonCount(1, 'data');
        $this->get('/api/v1/profile')->assertOk()->assertJsonPath('data.timeline.0.kind', 'achievement');
    }
}
