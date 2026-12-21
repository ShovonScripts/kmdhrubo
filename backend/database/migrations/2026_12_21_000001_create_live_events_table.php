<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('live_events', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 200);
            $table->string('slug', 191)->unique();
            $table->string('summary', 400)->nullable();
            $table->json('description_json')->nullable();
            $table->text('description_text')->nullable();
            $table->dateTime('starts_at')->index();
            $table->dateTime('ends_at')->nullable();
            $table->string('timezone', 64)->default('Asia/Dhaka');
            $table->string('location', 191)->nullable();
            $table->string('platform', 120)->nullable();
            $table->string('event_state', 20)->default('upcoming')->index();
            $table->foreignId('cover_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('youtube_url', 500)->nullable();
            $table->string('youtube_id', 32)->nullable();
            $table->string('external_url', 2048)->nullable();
            $table->string('cta_label', 60)->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->dateTime('published_at')->nullable()->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('live_events');
    }
};
