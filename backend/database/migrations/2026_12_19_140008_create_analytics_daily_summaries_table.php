<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_daily_summaries', function (Blueprint $table): void {
            $table->date('date')->primary();
            $table->unsignedInteger('visitors')->default(0);
            $table->unsignedInteger('sessions')->default(0);
            $table->unsignedInteger('pageviews')->default(0);
            $table->unsignedInteger('new_visitors')->default(0);
            $table->unsignedInteger('returning_visitors')->default(0);
            $table->unsignedInteger('engaged_sessions')->default(0);
            $table->unsignedBigInteger('total_duration_seconds')->default(0);
            $table->unsignedInteger('bounce_sessions')->default(0);
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_daily_summaries');
    }
};
