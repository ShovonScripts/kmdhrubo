<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->string('title', 180);
            $table->string('subtitle', 255)->nullable();
            $table->string('slug', 191)->unique();
            $table->string('excerpt', 500)->nullable();
            $table->foreignId('featured_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('featured_image_alt', 255)->nullable();
            $table->string('featured_image_caption', 300)->nullable();
            $table->string('featured_image_credit', 160)->nullable();
            $table->json('content_json')->nullable();
            $table->mediumText('content_html')->nullable();
            $table->mediumText('content_text')->nullable();
            $table->unsignedInteger('word_count')->default(0);
            $table->unsignedSmallInteger('reading_time_minutes')->default(1);
            $table->boolean('reading_time_is_manual')->default(false);
            $table->string('status', 12)->default('draft');
            $table->dateTime('published_at')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('show_toc')->default(false);
            $table->boolean('allow_comments')->default(false);
            $table->json('related_override')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_at'], 'idx_posts_status_pub');
            $table->index(['is_featured', 'status', 'published_at'], 'idx_posts_featured');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
