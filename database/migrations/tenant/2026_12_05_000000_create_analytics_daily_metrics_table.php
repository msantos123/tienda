<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabla ligera agregada por día, tipo de evento y producto (product_id = 0 para eventos globales del catálogo).
     */
    public function up(): void
    {
        if (!Schema::hasTable('analytics_daily_metrics')) {
            Schema::create('analytics_daily_metrics', function (Blueprint $table) {
                $table->id();
                $table->date('metric_date');
                $table->string('event_type', 40);
                $table->unsignedBigInteger('product_id')->default(0);
                $table->unsignedInteger('total')->default(0);
                $table->timestamps();

                $table->unique(['metric_date', 'event_type', 'product_id'], 'analytics_daily_unique');
                $table->index(['metric_date', 'event_type'], 'analytics_date_event_idx');
                $table->index(['product_id', 'metric_date'], 'analytics_product_date_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('analytics_daily_metrics');
    }
};
