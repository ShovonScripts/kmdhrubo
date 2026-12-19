<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('search_index', function (Blueprint $table): void {
            $table->id();
            $table->string('searchable_type', 40);
            $table->unsignedBigInteger('searchable_id');
            $table->string('content_type', 20);
            $table->string('title', 255);
            $table->mediumText('body')->nullable();
            $table->string('url_path', 512)->nullable();
            $table->string('external_url', 2048)->nullable();
            $table->dateTime('published_at')->nullable();

            $table->unique(['searchable_type', 'searchable_id']);
            $table->index(['content_type', 'published_at']);

            if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
                $table->fullText('title', 'ft_title');
                $table->fullText(['title', 'body'], 'ft_all');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_index');
    }
};
