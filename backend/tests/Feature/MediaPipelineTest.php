<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Media\StoreMedia;
use App\Enums\MediaKind;
use App\Enums\MediaProcessingStatus;
use App\Models\User;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaPipelineTest extends TestCase
{
    use RefreshDatabase;

    public function test_image_upload_generates_variants_and_blur_placeholder(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $file = UploadedFile::fake()->image('editorial-cover.jpg', 800, 600);

        $media = app(StoreMedia::class)->handle($file, $user, '/editorial', 'Editorial cover');
        $media->refresh();

        $this->assertSame(MediaKind::Image, $media->kind);
        $this->assertSame(MediaProcessingStatus::Ready, $media->processing_status);
        $this->assertSame(800, $media->width);
        $this->assertSame(600, $media->height);
        $this->assertNotNull($media->blur_data_url);
        $this->assertStringStartsWith('data:image/jpeg;base64,', (string) $media->blur_data_url);
        $this->assertArrayHasKey('320', $media->variants['webp'] ?? []);
        $this->assertArrayHasKey('640', $media->variants['webp'] ?? []);
        $this->assertArrayNotHasKey('960', $media->variants['webp'] ?? []);
    }

    public function test_disguised_php_upload_is_rejected(): void
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->createWithContent('evil.jpg', '<?php echo "pwned"; ?>');

        $this->expectException(DomainException::class);

        app(StoreMedia::class)->handle($file);
    }
}
