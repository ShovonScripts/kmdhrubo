<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('name', 120)->change();
            $table->string('email', 191)->change();
            $table->boolean('is_active')->default(true)->after('password');
            $table->string('timezone', 60)->default('Asia/Dhaka')->after('is_active');
            $table->timestamp('last_login_at')->nullable()->after('timezone');
            $table->char('last_login_ip_hash', 64)->nullable()->after('last_login_at');
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropSoftDeletes();
            $table->dropColumn([
                'is_active',
                'timezone',
                'last_login_at',
                'last_login_ip_hash',
            ]);
        });
    }
};
