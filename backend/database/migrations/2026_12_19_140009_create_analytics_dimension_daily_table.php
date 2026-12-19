<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_dimension_daily', function (Blueprint $table): void {
            $table->date('date');
            $table->string('dimension', 20);
            $table->string('value', 190);
            $table->unsignedInteger('visitors')->default(0);
            $table->unsignedInteger('sessions')->default(0);
            $table->unsignedInteger('pageviews')->default(0);

            $table->primary(['date', 'dimension', 'value'], 'pk_analytics_dimension_daily');
            $table->index(['dimension', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_dimension_daily');
    }
};
