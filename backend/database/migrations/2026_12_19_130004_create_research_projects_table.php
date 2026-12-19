<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('research_projects', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 250);
            $table->string('slug', 191)->unique();
            $table->string('type', 24)->default('paper');
            $table->string('research_status', 16)->default('published');
            $table->json('abstract_json')->nullable();
            $table->mediumText('abstract_html')->nullable();
            $table->mediumText('abstract_text')->nullable();
            $table->json('authors')->nullable();
            $table->string('venue', 255)->nullable();
            $table->date('publication_date')->nullable();
            $table->string('doi', 255)->nullable();
            $table->text('citation_text')->nullable();
            $table->text('citation_bibtex')->nullable();
            $table->string('external_url', 2048)->nullable();
            $table->json('keywords')->nullable();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('thumbnail_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('status', 12)->default('draft');
            $table->dateTime('published_at')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'publication_date']);
            $table->index(['type', 'status']);
            $table->index(['is_featured', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('research_projects');
    }
};
