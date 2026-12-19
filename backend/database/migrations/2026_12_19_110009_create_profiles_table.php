<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->restrictOnDelete();
            $table->string('display_name', 120);
            $table->string('headline', 255)->nullable();
            $table->json('designations')->nullable();
            $table->string('short_bio', 600)->nullable();
            $table->json('bio_json')->nullable();
            $table->mediumText('bio_html')->nullable();
            $table->mediumText('bio_text')->nullable();
            $table->foreignId('portrait_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->foreignId('cv_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('location', 160)->nullable();
            $table->string('public_email', 191)->nullable();
            $table->json('research_interests')->nullable();
            $table->json('expertise')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
