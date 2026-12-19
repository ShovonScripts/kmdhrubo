<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publications', function (Blueprint $table): void {
            $table->id();
            $table->string('headline', 250);
            $table->string('slug', 191)->unique();
            $table->foreignId('media_organization_id')->constrained('media_organizations')->restrictOnDelete();
            $table->foreignId('thumbnail_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->date('published_on');
            $table->string('description', 300)->nullable();
            $table->string('original_url', 2048);
            $table->char('original_url_hash', 64)->unique();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('link_status', 10)->default('unknown');
            $table->timestamp('link_checked_at')->nullable();
            $table->string('status', 12)->default('draft');
            $table->dateTime('published_at')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_on']);
            $table->index(['media_organization_id', 'published_on']);
            $table->index(['is_featured', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publications');
    }
};
