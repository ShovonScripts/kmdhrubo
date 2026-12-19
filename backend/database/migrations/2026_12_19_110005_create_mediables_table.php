<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mediables', function (Blueprint $table): void {
            $table->foreignId('media_id')->constrained('media')->cascadeOnDelete();
            $table->string('mediable_type', 40);
            $table->unsignedBigInteger('mediable_id');
            $table->string('collection', 30)->default('default');
            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->primary(['media_id', 'mediable_type', 'mediable_id', 'collection'], 'mediables_primary');
            $table->index(['mediable_type', 'mediable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mediables');
    }
};
