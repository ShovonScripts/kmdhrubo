<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contacts', function (Blueprint $table): void {
            $table->id();
            $table->char('ulid', 26)->unique();
            $table->string('name', 120);
            $table->string('email', 191);
            $table->string('category', 60);
            $table->string('subject', 200);
            $table->text('message');
            $table->string('status', 10)->default('new');
            $table->text('admin_notes')->nullable();
            $table->string('source_path', 255)->nullable();
            $table->char('ip_hash', 64)->nullable();
            $table->unsignedTinyInteger('spam_score')->default(0);
            $table->timestamp('consented_at')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'created_at']);
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contacts');
    }
};
