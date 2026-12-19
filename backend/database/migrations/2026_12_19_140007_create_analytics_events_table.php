<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('session_id')->constrained('analytics_sessions')->cascadeOnDelete();
            $table->dateTime('occurred_at');
            $table->string('type', 20);
            $table->string('path', 512);
            $table->string('content_type', 20)->nullable();
            $table->unsignedBigInteger('content_id')->nullable();
            $table->string('title', 200)->nullable();
            $table->unsignedTinyInteger('scroll_depth')->nullable();
            $table->unsignedSmallInteger('active_seconds')->nullable();
            $table->json('props')->nullable();

            $table->index('occurred_at');
            $table->index(['type', 'occurred_at']);
            $table->index(['content_type', 'content_id', 'occurred_at'], 'idx_analytics_events_content');
            $table->index(['session_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_events');
    }
};
