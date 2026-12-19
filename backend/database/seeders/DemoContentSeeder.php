<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Content\PublishContent;
use App\Enums\AchievementType;
use App\Enums\CategoryScope;
use App\Enums\ContentStatus;
use App\Enums\ExperienceType;
use App\Enums\MediaKind;
use App\Enums\MediaProcessingStatus;
use App\Enums\ResearchStatus;
use App\Enums\ResearchType;
use App\Enums\TalkShowMode;
use App\Models\Achievement;
use App\Models\Album;
use App\Models\Category;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Media;
use App\Models\MediaOrganization;
use App\Models\Photo;
use App\Models\Post;
use App\Models\Profile;
use App\Models\Publication;
use App\Models\ResearchProject;
use App\Models\SocialLink;
use App\Models\Tag;
use App\Models\TalkShow;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DemoContentSeeder extends Seeder
{
    public function run(PublishContent $publishContent): void
    {
        if (app()->isProduction()) {
            return;
        }

        $author = User::query()->first();
        if (! $author) {
            return;
        }

        $this->seedProfile($author);
        $mediaItems = $this->seedDemoMedia($author);

        $this->seedPosts($author, $publishContent, $mediaItems);
        $this->seedPublications();
        $this->seedTalkShows($mediaItems);
        $this->seedResearch();
        $this->seedAchievements();
        $this->seedPhotography($mediaItems);
    }

    private function seedProfile(User $author): void
    {
        $profile = Profile::query()->firstOrCreate(
            ['user_id' => $author->id],
            [
                'display_name' => 'KM Dhrubo',
                'headline' => 'Journalist, Researcher, Author & Documentary Photographer',
                'designations' => ['Journalist', 'Researcher', 'Author', 'Talk Show Host', 'Photographer'],
                'location' => 'Dhaka, Bangladesh',
                'public_email' => 'admin@kmdhrubo.com',
            ],
        );

        $bioText = "KM Dhrubo is an independent journalist, media researcher, and documentary photographer based in Dhaka.\n\nHis reporting and academic research focus on public-interest journalism, digital news ecosystems, platform governance, and visual storytelling across South Asia. He hosts long-form policy and media roundtables and contributes essays and reported features to national and international publications.";

        $profile->update([
            'headline' => 'Journalist, Researcher, Author & Documentary Photographer',
            'designations' => ['Journalist', 'Researcher', 'Author', 'Talk Show Host', 'Photographer'],
            'short_bio' => 'Independent journalist, media researcher, talk-show host, and documentary photographer based in Dhaka.',
            'bio_text' => $bioText,
            'bio_html' => '<p>KM Dhrubo is an independent journalist, media researcher, and documentary photographer based in Dhaka.</p><p>His reporting and academic research focus on public-interest journalism, digital news ecosystems, platform governance, and visual storytelling across South Asia. He hosts long-form policy and media roundtables and contributes essays and reported features to national and international publications.</p>',
            'bio_json' => [
                'type' => 'doc',
                'attrs' => ['schemaVersion' => 1],
                'content' => [
                    ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'KM Dhrubo is an independent journalist, media researcher, and documentary photographer based in Dhaka.']]],
                    ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'His reporting and academic research focus on public-interest journalism, digital news ecosystems, platform governance, and visual storytelling across South Asia. He hosts long-form policy and media roundtables and contributes essays and reported features to national and international publications.']]],
                ],
            ],
            'research_interests' => ['Digital News Ecosystems', 'Newsroom Verification', 'Platform Governance', 'Visual Journalism'],
            'expertise' => ['Investigative Reporting', 'Editorial Standards', 'Media Literacy', 'Documentary Photography'],
        ]);

        if ($profile->educations()->count() === 0) {
            Education::query()->create([
                'profile_id' => $profile->id,
                'institution' => 'University of Dhaka',
                'degree' => 'MSS',
                'field_of_study' => 'Mass Communication & Journalism',
                'location' => 'Dhaka, Bangladesh',
                'start_date' => '2018-01-01',
                'end_date' => '2019-12-31',
                'is_current' => false,
                'description' => 'Graduate thesis on digital newsroom verification and audience trust in South Asia.',
                'is_visible' => true,
                'sort_order' => 1,
            ]);

            Education::query()->create([
                'profile_id' => $profile->id,
                'institution' => 'University of Dhaka',
                'degree' => 'BSS (Hons)',
                'field_of_study' => 'Mass Communication & Journalism',
                'location' => 'Dhaka, Bangladesh',
                'start_date' => '2014-01-01',
                'end_date' => '2017-12-31',
                'is_current' => false,
                'is_visible' => true,
                'sort_order' => 2,
            ]);
        }

        if ($profile->experiences()->count() === 0) {
            Experience::query()->create([
                'profile_id' => $profile->id,
                'organization' => 'Independent Editorial & Research Desk',
                'role_title' => 'Principal Journalist & Media Researcher',
                'type' => ExperienceType::Journalism,
                'location' => 'Dhaka',
                'start_date' => '2022-03-01',
                'is_current' => true,
                'description' => 'Long-form investigative reporting, media policy research, and documentary photography.',
                'show_on_timeline' => true,
                'is_visible' => true,
                'sort_order' => 1,
            ]);

            Experience::query()->create([
                'profile_id' => $profile->id,
                'organization' => 'Evening Dialogue Broadcast',
                'role_title' => 'Host & Moderator',
                'type' => ExperienceType::Media,
                'location' => 'Dhaka',
                'start_date' => '2021-01-01',
                'is_current' => true,
                'description' => 'Weekly roundtable conversations on journalism, public policy, and civic technology.',
                'show_on_timeline' => true,
                'is_visible' => true,
                'sort_order' => 2,
            ]);

            Experience::query()->create([
                'profile_id' => $profile->id,
                'organization' => 'South Asia Media Lab',
                'role_title' => 'Research Fellow',
                'type' => ExperienceType::Research,
                'location' => 'Regional',
                'start_date' => '2019-06-01',
                'end_date' => '2022-02-28',
                'is_current' => false,
                'description' => 'Empirical studies on newsroom workflows, misinformation resilience, and public-interest media.',
                'show_on_timeline' => true,
                'is_visible' => true,
                'sort_order' => 3,
            ]);
        }

        if ($profile->socialLinks()->count() === 0) {
            $links = [
                ['platform' => 'x', 'label' => 'X / Twitter', 'url' => 'https://x.com/kmdhrubo', 'is_academic' => false, 'sort_order' => 1],
                ['platform' => 'linkedin', 'label' => 'LinkedIn', 'url' => 'https://linkedin.com/in/kmdhrubo', 'is_academic' => false, 'sort_order' => 2],
                ['platform' => 'google_scholar', 'label' => 'Google Scholar', 'url' => 'https://scholar.google.com', 'is_academic' => true, 'sort_order' => 3],
                ['platform' => 'orcid', 'label' => 'ORCID', 'url' => 'https://orcid.org', 'is_academic' => true, 'sort_order' => 4],
            ];

            foreach ($links as $link) {
                SocialLink::query()->create(array_merge($link, [
                    'profile_id' => $profile->id,
                    'is_visible' => true,
                ]));
            }
        }
    }

    /**
     * Generate crisp monochrome editorial JPEG images via GD so ResponsiveImage & PhotoLightbox work locally.
     *
     * @return array<string, Media>
     */
    private function seedDemoMedia(User $author): array
    {
        $specs = [
            'editorial-1' => ['title' => 'Newsroom Desk & Archive', 'bg' => [20, 20, 20], 'fg' => [235, 235, 232], 'accent' => [110, 110, 105], 'style' => 'grid'],
            'editorial-2' => ['title' => 'Public Discourse Architecture', 'bg' => [242, 242, 238], 'fg' => [18, 18, 18], 'accent' => [150, 150, 144], 'style' => 'horizon'],
            'editorial-3' => ['title' => 'Print & Typography Study', 'bg' => [32, 32, 32], 'fg' => [245, 245, 243], 'accent' => [130, 130, 126], 'style' => 'columns'],
            'photo-street-1' => ['title' => 'Monsoon Dusk at Sadarghat', 'bg' => [16, 16, 16], 'fg' => [228, 228, 224], 'accent' => [90, 90, 88], 'style' => 'horizon'],
            'photo-street-2' => ['title' => 'Morning Commute, Motijheel', 'bg' => [28, 28, 28], 'fg' => [238, 238, 235], 'accent' => [120, 120, 115], 'style' => 'columns'],
            'photo-street-3' => ['title' => 'Quiet Geometry, Old Dhaka', 'bg' => [236, 236, 232], 'fg' => [22, 22, 22], 'accent' => [140, 140, 135], 'style' => 'grid'],
            'photo-doc-1' => ['title' => 'Riverbank Trade at Dawn', 'bg' => [12, 12, 12], 'fg' => [222, 222, 218], 'accent' => [82, 82, 80], 'style' => 'horizon'],
            'photo-doc-2' => ['title' => 'Press Room Before Deadline', 'bg' => [36, 36, 36], 'fg' => [242, 242, 240], 'accent' => [135, 135, 130], 'style' => 'grid'],
            'photo-doc-3' => ['title' => 'Archive Shelves, University Library', 'bg' => [24, 24, 24], 'fg' => [230, 230, 226], 'accent' => [105, 105, 100], 'style' => 'columns'],
        ];

        $disk = Storage::disk('public');
        $disk->makeDirectory('demo');

        $result = [];

        foreach ($specs as $key => $spec) {
            $relPath = "demo/{$key}.jpg";

            if (! $disk->exists($relPath) && function_exists('imagecreatetruecolor')) {
                $w = 1200;
                $h = 800;
                $img = imagecreatetruecolor($w, $h);
                if ($img !== false) {
                    $bg = imagecolorallocate($img, $spec['bg'][0], $spec['bg'][1], $spec['bg'][2]);
                    $fg = imagecolorallocate($img, $spec['fg'][0], $spec['fg'][1], $spec['fg'][2]);
                    $ac = imagecolorallocate($img, $spec['accent'][0], $spec['accent'][1], $spec['accent'][2]);

                    imagefill($img, 0, 0, $bg);

                    if ($spec['style'] === 'grid') {
                        for ($x = 120; $x < $w; $x += 120) {
                            imageline($img, $x, 80, $x, $h - 80, $ac);
                        }
                        for ($y = 100; $y < $h; $y += 100) {
                            imageline($img, 100, $y, $w - 100, $y, $ac);
                        }
                        imagefilledrectangle($img, 240, 200, 600, 500, $fg);
                        imagefilledrectangle($img, 640, 300, 960, 600, $ac);
                    } elseif ($spec['style'] === 'horizon') {
                        imagefilledellipse($img, 600, 320, 340, 340, $fg);
                        imagefilledrectangle($img, 0, 440, $w, $h, $ac);
                        imageline($img, 80, 440, $w - 80, 440, $bg);
                    } else {
                        for ($i = 0; $i < 6; $i++) {
                            $x1 = 140 + ($i * 165);
                            $col = $i % 2 === 0 ? $fg : $ac;
                            imagefilledrectangle($img, $x1, 140 + ($i * 22), $x1 + 95, 660, $col);
                        }
                    }

                    imagerectangle($img, 40, 40, $w - 41, $h - 41, $ac);
                    imagejpeg($img, $disk->path($relPath), 86);
                    imagedestroy($img);
                }
            }

            $fullPath = $disk->path($relPath);
            $size = is_file($fullPath) ? (int) filesize($fullPath) : 0;
            $sha = is_file($fullPath) ? (string) hash_file('sha256', $fullPath) : Str::random(64);

            $media = Media::query()->firstOrCreate(
                ['path' => $relPath],
                [
                    'uploaded_by' => $author->id,
                    'disk' => 'public',
                    'filename' => "{$key}.jpg",
                    'original_name' => "{$key}.jpg",
                    'mime_type' => 'image/jpeg',
                    'extension' => 'jpg',
                    'size_bytes' => $size,
                    'kind' => MediaKind::Image,
                    'width' => 1200,
                    'height' => 800,
                    'checksum_sha256' => $sha,
                    'alt_text' => $spec['title'],
                    'title' => $spec['title'],
                    'credit' => 'KM Dhrubo',
                    'folder' => 'demo',
                    'processing_status' => MediaProcessingStatus::Ready,
                ],
            );

            $result[$key] = $media;
        }

        return $result;
    }

    /**
     * @param  array<string, Media>  $mediaItems
     */
    private function seedPosts(User $author, PublishContent $publishContent, array $mediaItems): void
    {
        $categories = Category::query()
            ->where('scope', CategoryScope::Post->value)
            ->get()
            ->keyBy('slug');

        $tagNames = ['Verification', 'Digital Media', 'South Asia', 'Public Policy', 'Photojournalism'];
        $tags = [];
        foreach ($tagNames as $name) {
            $slug = Str::slug($name);
            $tags[$slug] = Tag::query()->firstOrCreate(['slug' => $slug], ['name' => $name]);
        }

        $posts = [
            [
                'title' => 'Editorial Standards in an Era of Rapid Information',
                'subtitle' => 'Why verification, source transparency, and deliberate pacing still matter.',
                'slug' => 'editorial-standards-rapid-information',
                'excerpt' => 'An examination of newsroom verification workflows and editorial accountability in digital publishing.',
                'category' => 'journalism',
                'tags' => ['verification', 'digital-media'],
                'media' => 'editorial-1',
                'is_featured' => true,
                'show_toc' => true,
                'days_ago' => 2,
                'paragraphs' => [
                    'Digital newsrooms face unprecedented pressure to publish first. Yet enduring credibility is built on verification, primary-source documentation, and transparent corrections.',
                    'When speed overrides corroboration, small factual errors compound rapidly across social feeds. Establishing clear pre-publication checkpoints protects both readers and reporters.',
                    'In practice, transparent sourcing means linking primary documents, distinguishing confirmed facts from early claims, and maintaining visible correction logs.',
                ],
            ],
            [
                'title' => 'Media Literacy and Public Discourse',
                'subtitle' => 'Bridging academic research and everyday journalism.',
                'slug' => 'media-literacy-public-discourse',
                'excerpt' => 'How communication research informs stronger public-interest reporting.',
                'category' => 'essays',
                'tags' => ['digital-media', 'south-asia'],
                'media' => 'editorial-2',
                'is_featured' => true,
                'show_toc' => true,
                'days_ago' => 6,
                'paragraphs' => [
                    'When journalists and researchers collaborate, complex structural issues become accessible without losing empirical rigor.',
                    'Public media literacy is not merely about spotting fabricated headlines; it requires understanding institutional incentives, algorithmic amplification, and editorial framing.',
                ],
            ],
            [
                'title' => 'Platform Governance and Local News Ecosystems',
                'subtitle' => 'Examining distribution power and revenue sustainability in emerging markets.',
                'slug' => 'platform-governance-local-news',
                'excerpt' => 'How algorithmic shifts reshape independent newsrooms and civic accountability reporting.',
                'category' => 'media-society',
                'tags' => ['public-policy', 'digital-media', 'south-asia'],
                'media' => 'editorial-3',
                'is_featured' => true,
                'show_toc' => true,
                'days_ago' => 11,
                'paragraphs' => [
                    'Independent publications increasingly rely on direct reader relationships rather than volatile referral traffic.',
                    'Policy debates around platform bargaining codes often overlook smaller regional outlets that anchor local accountability journalism.',
                ],
            ],
            [
                'title' => 'Ethics of Documentary Photography in Public Spaces',
                'subtitle' => 'Balancing visual testimony, dignity, and consent on the street.',
                'slug' => 'ethics-documentary-photography-public-spaces',
                'excerpt' => 'Notes from field assignments on framing human stories without sensationalism.',
                'category' => 'journalism',
                'tags' => ['photojournalism', 'verification'],
                'media' => 'photo-street-1',
                'is_featured' => false,
                'show_toc' => true,
                'days_ago' => 18,
                'paragraphs' => [
                    'A monochrome frame strips away chromatic distraction and asks the viewer to read gesture, light, and structure.',
                    'Responsible documentary work requires patience in the field and restraint in the edit—choosing context over shock.',
                ],
            ],
            [
                'title' => 'Archiving Oral Histories Before They Vanish',
                'subtitle' => 'Field notes on preserving community memory through structured interviews.',
                'slug' => 'archiving-oral-histories-community-memory',
                'excerpt' => 'Why long-form audio and transcript archives remain indispensable to regional historiography.',
                'category' => 'academia',
                'tags' => ['south-asia', 'public-policy'],
                'media' => 'photo-doc-3',
                'is_featured' => false,
                'show_toc' => false,
                'days_ago' => 25,
                'paragraphs' => [
                    'Official records rarely capture the texture of everyday civic life. Structured oral-history interviews fill those archival silences.',
                ],
            ],
            [
                'title' => 'Slow Journalism in a Real-Time Feed',
                'subtitle' => 'Why investigative depth outlasts the 24-hour news cycle.',
                'slug' => 'slow-journalism-real-time-feed',
                'excerpt' => 'Reflections on pacing, editorial independence, and reader trust.',
                'category' => 'essays',
                'tags' => ['verification', 'digital-media'],
                'media' => 'photo-doc-2',
                'is_featured' => false,
                'show_toc' => false,
                'days_ago' => 34,
                'paragraphs' => [
                    'Publishing less frequently with deeper evidence creates an archive readers actually return to months and years later.',
                ],
            ],
        ];

        foreach ($posts as $item) {
            $contentNodes = [
                ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'Overview']]],
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $item['paragraphs'][0]]]],
            ];

            if (isset($item['paragraphs'][1])) {
                $contentNodes[] = ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'Key Observations']]];
                $contentNodes[] = ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $item['paragraphs'][1]]]];
            }

            if (isset($item['paragraphs'][2])) {
                $contentNodes[] = ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'Editorial Takeaways']]];
                $contentNodes[] = ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $item['paragraphs'][2]]]];
            }

            $post = Post::query()->firstOrCreate(
                ['slug' => $item['slug']],
                [
                    'author_id' => $author->id,
                    'title' => $item['title'],
                    'subtitle' => $item['subtitle'],
                    'excerpt' => $item['excerpt'],
                    'featured_media_id' => $mediaItems[$item['media']]->id ?? null,
                    'is_featured' => $item['is_featured'],
                    'show_toc' => $item['show_toc'],
                    'content_json' => [
                        'type' => 'doc',
                        'attrs' => ['schemaVersion' => 1],
                        'content' => $contentNodes,
                    ],
                ],
            );

            if (! $post->featured_media_id && isset($mediaItems[$item['media']])) {
                $post->update(['featured_media_id' => $mediaItems[$item['media']]->id]);
            }

            $cat = $categories->get($item['category']) ?? $categories->first();
            if ($cat && $post->categories()->count() === 0) {
                $post->categories()->attach($cat->id, ['is_primary' => true]);
            }

            if ($post->tags()->count() === 0) {
                $tagIds = collect($item['tags'])->map(fn (string $s) => $tags[$s]?->id)->filter()->all();
                if ($tagIds !== []) {
                    $post->tags()->sync($tagIds);
                }
            }

            if ($post->status !== ContentStatus::Published) {
                $publishContent->handle($post, $author);
                $post->update(['published_at' => now()->subDays($item['days_ago'])]);
            }
        }
    }

    private function seedPublications(): void
    {
        $star = MediaOrganization::query()->firstOrCreate(
            ['slug' => 'the-daily-star'],
            ['name' => 'The Daily Star', 'website_url' => 'https://www.thedailystar.net'],
        );

        $tribune = MediaOrganization::query()->firstOrCreate(
            ['slug' => 'dhaka-tribune'],
            ['name' => 'Dhaka Tribune', 'website_url' => 'https://www.dhakatribune.com'],
        );

        $prothomAlo = MediaOrganization::query()->firstOrCreate(
            ['slug' => 'prothom-alo-english'],
            ['name' => 'Prothom Alo English', 'website_url' => 'https://en.prothomalo.com'],
        );

        $publications = [
            [
                'slug' => 'public-interest-journalism-column',
                'headline' => 'The Future of Public-Interest Journalism',
                'media_organization_id' => $star->id,
                'days_ago' => 14,
                'description' => 'An op-ed on sustainable business models for independent journalism.',
                'original_url' => 'https://www.thedailystar.net/opinion/example-article',
            ],
            [
                'slug' => 'urban-transit-accountability-report',
                'headline' => 'Measuring Urban Transit Promises Against Daily Commutes',
                'media_organization_id' => $tribune->id,
                'days_ago' => 29,
                'description' => 'A data-backed feature examining commuter delays and public infrastructure transparency.',
                'original_url' => 'https://www.dhakatribune.com/bangladesh/example-report',
            ],
            [
                'slug' => 'newsroom-ai-verification-framework',
                'headline' => 'Why Newsrooms Need Clear Verification Guardrails for Synthetic Media',
                'media_organization_id' => $prothomAlo->id,
                'days_ago' => 45,
                'description' => 'Analysis of provenance standards and editorial disclosure in visual reporting.',
                'original_url' => 'https://en.prothomalo.com/opinion/example-guardrails',
            ],
            [
                'slug' => 'campus-press-freedom-reflection',
                'headline' => 'Student Reporting and the Health of Civic Debate',
                'media_organization_id' => $star->id,
                'days_ago' => 62,
                'description' => 'Why university journalism remains a vital training ground for democratic inquiry.',
                'original_url' => 'https://www.thedailystar.net/opinion/example-campus-press',
            ],
        ];

        foreach ($publications as $idx => $pub) {
            Publication::query()->firstOrCreate(
                ['slug' => $pub['slug']],
                [
                    'headline' => $pub['headline'],
                    'media_organization_id' => $pub['media_organization_id'],
                    'published_on' => now()->subDays($pub['days_ago'])->toDateString(),
                    'description' => $pub['description'],
                    'original_url' => $pub['original_url'],
                    'status' => ContentStatus::Published,
                    'published_at' => now()->subDays($pub['days_ago']),
                    'is_featured' => $idx < 2,
                ],
            );
        }
    }

    /**
     * @param  array<string, Media>  $mediaItems
     */
    private function seedTalkShows(array $mediaItems): void
    {
        $shows = [
            [
                'slug' => 'media-and-society-roundtable',
                'headline' => 'Media & Society: Navigating Digital Platforms',
                'subheadline' => 'A broadcast discussion on platform governance and news ecosystems.',
                'mode' => TalkShowMode::Embed,
                'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'external_url' => null,
                'external_source_name' => null,
                'program_name' => 'Evening Dialogue',
                'thumbnail' => 'editorial-1',
                'days_ago' => 21,
                'description' => 'An hour-long panel examining how digital platforms shape public-interest journalism and audience trust.',
            ],
            [
                'slug' => 'civic-data-transparency-forum',
                'headline' => 'Civic Data & Public Accountability Forum',
                'subheadline' => 'Exploring open budgets, municipal records, and investigative data.',
                'mode' => TalkShowMode::Embed,
                'youtube_url' => 'https://www.youtube.com/watch?v=M7lc1UVf-VE',
                'external_url' => null,
                'external_source_name' => null,
                'program_name' => 'Policy Desk Live',
                'thumbnail' => 'editorial-3',
                'days_ago' => 38,
                'description' => 'Journalists and policy analysts discuss practical barriers to accessing public datasets.',
            ],
            [
                'slug' => 'visual-storytelling-south-asia-panel',
                'headline' => 'Visual Storytelling in South Asia (Guest Appearance)',
                'subheadline' => 'Hosted conversation on documentary photography and ethics.',
                'mode' => TalkShowMode::External,
                'youtube_url' => null,
                'external_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
                'external_source_name' => 'South Asia Press Forum',
                'program_name' => 'Guest Roundtable',
                'thumbnail' => 'photo-street-1',
                'days_ago' => 54,
                'description' => 'External broadcast panel on documentary photojournalism.',
            ],
        ];

        foreach ($shows as $show) {
            TalkShow::query()->firstOrCreate(
                ['slug' => $show['slug']],
                [
                    'headline' => $show['headline'],
                    'subheadline' => $show['subheadline'],
                    'mode' => $show['mode'],
                    'youtube_url' => $show['youtube_url'],
                    'external_url' => $show['external_url'],
                    'external_source_name' => $show['external_source_name'],
                    'program_name' => $show['program_name'],
                    'thumbnail_media_id' => $mediaItems[$show['thumbnail']]->id ?? null,
                    'show_date' => now()->subDays($show['days_ago'])->toDateString(),
                    'description_text' => $show['description'],
                    'description_html' => "<p>{$show['description']}</p>",
                    'description_json' => [
                        'type' => 'doc',
                        'attrs' => ['schemaVersion' => 1],
                        'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $show['description']]]]],
                    ],
                    'status' => ContentStatus::Published,
                    'published_at' => now()->subDays($show['days_ago']),
                    'is_featured' => true,
                ],
            );
        }
    }

    private function seedResearch(): void
    {
        $projects = [
            [
                'slug' => 'digital-news-trust-south-asia',
                'title' => 'Digital News Trust and Verification Practices in South Asia',
                'type' => ResearchType::Paper,
                'research_status' => ResearchStatus::Published,
                'venue' => 'Journal of Media Studies',
                'months_ago' => 2,
                'doi' => '10.1000/kmd-2026-01',
                'abstract_text' => 'An empirical study of newsroom verification workflows, audience trust cues, and correction transparency across 18 regional outlets.',
                'citation_text' => 'Dhrubo, K. M. (2026). Digital News Trust and Verification Practices in South Asia. Journal of Media Studies.',
                'citation_bibtex' => "@article{dhrubo2026trust,\n  author={Dhrubo, KM},\n  title={Digital News Trust and Verification Practices in South Asia},\n  journal={Journal of Media Studies},\n  year={2026}\n}",
            ],
            [
                'slug' => 'algorithmic-curation-civic-literacy',
                'title' => 'Algorithmic Curation and Youth Civic Literacy in Urban Bangladesh',
                'type' => ResearchType::WorkingPaper,
                'research_status' => ResearchStatus::UnderReview,
                'venue' => 'South Asia Communication Working Paper Series',
                'months_ago' => 1,
                'doi' => null,
                'abstract_text' => 'Mixed-methods investigation into how short-form algorithmic feeds shape political information recall among university students.',
                'citation_text' => 'Dhrubo, K. M. (2026). Algorithmic Curation and Youth Civic Literacy in Urban Bangladesh (Working Paper).',
                'citation_bibtex' => "@unpublished{dhrubo2026curation,\n  author={Dhrubo, KM},\n  title={Algorithmic Curation and Youth Civic Literacy in Urban Bangladesh},\n  year={2026}\n}",
            ],
            [
                'slug' => 'open-data-journalism-benchmark',
                'title' => 'Open Public Procurement Records for Investigative Reporting',
                'type' => ResearchType::Conference,
                'research_status' => ResearchStatus::Completed,
                'venue' => 'Asia-Pacific Journalism & Data Symposium',
                'months_ago' => 5,
                'doi' => '10.1000/kmd-2026-02',
                'abstract_text' => 'A comparative audit of machine-readable public procurement portals and practical workflows for small investigative desks.',
                'citation_text' => 'Dhrubo, K. M. (2026). Open Public Procurement Records for Investigative Reporting. Asia-Pacific Journalism & Data Symposium.',
                'citation_bibtex' => "@inproceedings{dhrubo2026procurement,\n  author={Dhrubo, KM},\n  title={Open Public Procurement Records for Investigative Reporting},\n  booktitle={Asia-Pacific Journalism and Data Symposium},\n  year={2026}\n}",
            ],
        ];

        foreach ($projects as $item) {
            ResearchProject::query()->firstOrCreate(
                ['slug' => $item['slug']],
                [
                    'title' => $item['title'],
                    'type' => $item['type'],
                    'research_status' => $item['research_status'],
                    'venue' => $item['venue'],
                    'publication_date' => now()->subMonths($item['months_ago'])->toDateString(),
                    'doi' => $item['doi'],
                    'abstract_text' => $item['abstract_text'],
                    'abstract_html' => "<p>{$item['abstract_text']}</p>",
                    'abstract_json' => [
                        'type' => 'doc',
                        'attrs' => ['schemaVersion' => 1],
                        'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $item['abstract_text']]]]],
                    ],
                    'citation_text' => $item['citation_text'],
                    'citation_bibtex' => $item['citation_bibtex'],
                    'status' => ContentStatus::Published,
                    'published_at' => now()->subMonths($item['months_ago']),
                    'is_featured' => true,
                ],
            );
        }
    }

    private function seedAchievements(): void
    {
        $items = [
            [
                'slug' => 'international-journalism-fellowship-2026',
                'title' => 'International Journalism & Research Fellowship',
                'type' => AchievementType::Award,
                'issuer' => 'Global Media Forum',
                'months_ago' => 3,
                'description' => 'Awarded for investigative reporting and media literacy research.',
            ],
            [
                'slug' => 'dean-merit-scholarship-communication',
                'title' => 'Dean’s Merit Scholarship in Mass Communication',
                'type' => AchievementType::Scholarship,
                'issuer' => 'Faculty of Social Sciences, University of Dhaka',
                'months_ago' => 14,
                'description' => 'Recognized for top graduate standing and empirical thesis research.',
            ],
            [
                'slug' => 'south-asia-documentary-grant',
                'title' => 'South Asia Documentary Storytelling Grant',
                'type' => AchievementType::Recognition,
                'issuer' => 'Regional Press Collective',
                'months_ago' => 8,
                'description' => 'Selected among regional finalists for long-form monochrome urban documentary work.',
            ],
            [
                'slug' => 'keynote-speaker-media-ethics',
                'title' => 'Invited Speaker — National Media Ethics Colloquium',
                'type' => AchievementType::Milestone,
                'issuer' => 'Dhaka Press Institute',
                'months_ago' => 5,
                'description' => 'Delivered keynote address on verification standards in digital newsrooms.',
            ],
        ];

        foreach ($items as $item) {
            Achievement::query()->firstOrCreate(
                ['slug' => $item['slug']],
                [
                    'title' => $item['title'],
                    'type' => $item['type'],
                    'issuer' => $item['issuer'],
                    'achieved_on' => now()->subMonths($item['months_ago'])->toDateString(),
                    'description' => $item['description'],
                    'show_on_timeline' => true,
                    'status' => ContentStatus::Published,
                    'published_at' => now()->subMonths($item['months_ago']),
                    'is_featured' => true,
                ],
            );
        }
    }

    /**
     * @param  array<string, Media>  $mediaItems
     */
    private function seedPhotography(array $mediaItems): void
    {
        $photoCat = Category::query()->where('scope', CategoryScope::Photo->value)->first();

        $albumsData = [
            [
                'slug' => 'dhaka-street-studies',
                'title' => 'Dhaka Street Studies',
                'description' => 'Monochrome studies of light, geometry, and daily transit across Dhaka.',
                'cover' => 'photo-street-1',
                'location_name' => 'Dhaka, Bangladesh',
                'days_ago' => 12,
                'photos' => [
                    ['slug' => 'monsoon-dusk-sadarghat', 'title' => 'Monsoon Dusk at Sadarghat', 'media' => 'photo-street-1', 'location' => 'Sadarghat, Dhaka', 'caption' => 'Evening ferry silhouettes along the Buriganga riverfront.'],
                    ['slug' => 'morning-commute-motijheel', 'title' => 'Morning Commute, Motijheel', 'media' => 'photo-street-2', 'location' => 'Motijheel, Dhaka', 'caption' => 'Vertical shadows across the financial district at 8:15 AM.'],
                    ['slug' => 'quiet-geometry-old-dhaka', 'title' => 'Quiet Geometry, Old Dhaka', 'media' => 'photo-street-3', 'location' => 'Old Dhaka', 'caption' => 'Architectural facades and morning light in narrow lanes.'],
                ],
            ],
            [
                'slug' => 'press-and-archives',
                'title' => 'Press Rooms & Archives',
                'description' => 'Behind-the-scenes frames from newsrooms, river ports, and university archives.',
                'cover' => 'photo-doc-2',
                'location_name' => 'Bangladesh',
                'days_ago' => 30,
                'photos' => [
                    ['slug' => 'riverbank-trade-dawn', 'title' => 'Riverbank Trade at Dawn', 'media' => 'photo-doc-1', 'location' => 'Narayanganj', 'caption' => 'Early morning cargo unloading before the city wakes.'],
                    ['slug' => 'press-room-before-deadline', 'title' => 'Press Room Before Deadline', 'media' => 'photo-doc-2', 'location' => 'Dhaka', 'caption' => 'Editorial desk preparation ahead of the late-night print run.'],
                    ['slug' => 'archive-shelves-library', 'title' => 'Archive Shelves, University Library', 'media' => 'photo-doc-3', 'location' => 'University of Dhaka', 'caption' => 'Bound newspaper volumes preserved from the 1970s.'],
                ],
            ],
        ];

        foreach ($albumsData as $albumIdx => $albumItem) {
            $album = Album::query()->firstOrCreate(
                ['slug' => $albumItem['slug']],
                [
                    'title' => $albumItem['title'],
                    'description' => $albumItem['description'],
                    'cover_media_id' => $mediaItems[$albumItem['cover']]->id ?? null,
                    'category_id' => $photoCat?->id,
                    'event_date' => now()->subDays($albumItem['days_ago'])->toDateString(),
                    'location_name' => $albumItem['location_name'],
                    'status' => ContentStatus::Published,
                    'published_at' => now()->subDays($albumItem['days_ago']),
                    'is_featured' => true,
                    'sort_order' => $albumIdx + 1,
                ],
            );

            foreach ($albumItem['photos'] as $photoIdx => $photoItem) {
                $media = $mediaItems[$photoItem['media']] ?? null;
                if (! $media) {
                    continue;
                }

                Photo::query()->firstOrCreate(
                    ['slug' => $photoItem['slug']],
                    [
                        'album_id' => $album->id,
                        'media_id' => $media->id,
                        'title' => $photoItem['title'],
                        'caption' => $photoItem['caption'],
                        'alt_text' => $photoItem['title'],
                        'location_name' => $photoItem['location'],
                        'taken_at' => now()->subDays($albumItem['days_ago'] + $photoIdx),
                        'exif' => ['camera' => 'Leica M11 Monochrom', 'lens' => '35mm f/2', 'iso' => 400],
                        'credit' => 'KM Dhrubo',
                        'category_id' => $photoCat?->id,
                        'status' => ContentStatus::Published,
                        'published_at' => now()->subDays($albumItem['days_ago']),
                        'is_featured' => $photoIdx === 0,
                        'sort_order' => $photoIdx + 1,
                    ],
                );
            }
        }
    }
}
