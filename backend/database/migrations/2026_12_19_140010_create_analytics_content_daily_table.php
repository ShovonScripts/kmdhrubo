<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_content_daily', function (Blueprint $table): void {
            $table->date('date');
            $table->string('content_type', 20);
            $table->unsignedBigInteger('content_id');
            $table->string('path', 512);
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('unique_visitors')->default(0);
            $table->unsignedInteger('engaged_views')->default(0);
            $table->unsignedBigInteger('total_active_seconds')->default(0);

            $table->primary(['date', 'content_type', 'content_id'], 'pk_analytics_content_daily');
            $table->index(['content_type', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_content_daily');
    }
};
