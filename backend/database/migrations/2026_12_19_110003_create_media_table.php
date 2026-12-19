<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table): void {
            $table->id();
            $table->char('ulid', 26)->unique();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('disk', 20)->default('public');
            $table->string('path', 500);
            $table->string('filename', 255);
            $table->string('original_name', 255);
            $table->string('mime_type', 100);
            $table->string('extension', 10);
            $table->unsignedBigInteger('size_bytes');
            $table->string('kind', 10);
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->char('checksum_sha256', 64);
            $table->string('alt_text', 255)->nullable();
            $table->string('title', 200)->nullable();
            $table->string('caption', 300)->nullable();
            $table->string('credit', 160)->nullable();
            $table->string('folder', 120)->default('/');
            $table->text('blur_data_url')->nullable();
            $table->json('variants')->nullable();
            $table->json('exif')->nullable();
            $table->boolean('is_monochrome_mark')->default(false);
            $table->string('processing_status', 10)->default('pending');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['kind', 'created_at']);
            $table->index('folder');
            $table->index('checksum_sha256');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
