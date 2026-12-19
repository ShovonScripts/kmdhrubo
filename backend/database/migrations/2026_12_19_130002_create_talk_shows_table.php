<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('talk_shows', function (Blueprint $table): void {
            $table->id();
            $table->string('headline', 200);
            $table->string('subheadline', 255)->nullable();
            $table->string('slug', 191)->unique();
            $table->json('description_json')->nullable();
            $table->mediumText('description_html')->nullable();
            $table->mediumText('description_text')->nullable();
            $table->foreignId('thumbnail_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('mode', 10)->default('embed');
            $table->string('youtube_url', 500)->nullable();
            $table->string('youtube_id', 20)->nullable();
            $table->string('external_url', 2048)->nullable();
            $table->string('external_source_name', 160)->nullable();
            $table->string('program_name', 160)->nullable();
            $table->json('guests')->nullable();
            $table->json('hosts')->nullable();
            $table->date('show_date');
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('status', 12)->default('draft');
            $table->dateTime('published_at')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'show_date']);
            $table->index(['is_featured', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('talk_shows');
    }
};
