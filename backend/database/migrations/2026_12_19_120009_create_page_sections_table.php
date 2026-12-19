<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_sections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('page_id')->constrained('pages')->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('title', 160)->nullable();
            $table->string('eyebrow', 80)->nullable();
            $table->string('description', 500)->nullable();
            $table->json('config')->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['page_id', 'is_enabled', 'sort_order'], 'idx_page_sections_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_sections');
    }
};
