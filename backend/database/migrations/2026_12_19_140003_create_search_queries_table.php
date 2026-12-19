<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('search_queries', function (Blueprint $table): void {
            $table->id();
            $table->string('normalized_query', 120);
            $table->unsignedSmallInteger('results_count')->default(0);
            $table->timestamp('created_at')->nullable();

            $table->index('created_at');
            $table->index('normalized_query');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_queries');
    }
};
