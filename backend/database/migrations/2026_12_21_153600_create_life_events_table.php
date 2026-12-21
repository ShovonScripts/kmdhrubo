<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('life_events', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 220);
            $table->string('slug', 191)->unique();
            $table->string('event_type', 40)->default('milestone');
            $table->date('event_date');
            $table->date('end_date')->nullable();
            $table->string('location', 160)->nullable();
            $table->string('summary', 500)->nullable();
            $table->longText('description')->nullable();
            $table->foreignId('cover_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->json('gallery_media_ids')->nullable();
            $table->string('youtube_url', 500)->nullable();
            $table->string('youtube_id', 32)->nullable();
            $table->string('external_url', 2048)->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('show_on_timeline')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_at']);
            $table->index(['event_date', 'sort_order']);
            $table->index('event_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('life_events');
    }
};
