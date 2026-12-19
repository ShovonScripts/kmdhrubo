<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_sessions', function (Blueprint $table): void {
            $table->id();
            $table->char('session_key', 32)->unique();
            $table->char('visitor_hash', 32);
            $table->boolean('is_returning')->default(false);
            $table->dateTime('started_at');
            $table->dateTime('last_seen_at');
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->unsignedSmallInteger('pageviews')->default(1);
            $table->boolean('engaged')->default(false);
            $table->string('landing_path', 512);
            $table->string('exit_path', 512);
            $table->string('referrer_host', 190)->nullable();
            $table->string('referrer_type', 10)->default('direct');
            $table->string('utm_source', 100)->nullable();
            $table->string('utm_medium', 100)->nullable();
            $table->string('utm_campaign', 150)->nullable();
            $table->string('utm_term', 150)->nullable();
            $table->string('utm_content', 150)->nullable();
            $table->char('country_code', 2)->nullable();
            $table->string('region', 100)->nullable();
            $table->string('city', 120)->nullable();
            $table->string('device_type', 8)->default('desktop');
            $table->string('browser', 40)->nullable();
            $table->unsignedSmallInteger('browser_major')->nullable();
            $table->string('os', 40)->nullable();
            $table->string('os_major', 10)->nullable();

            $table->index('started_at');
            $table->index('last_seen_at');
            $table->index(['visitor_hash', 'started_at']);
            $table->index(['country_code', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_sessions');
    }
};
