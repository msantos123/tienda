<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('products', 'whatsapp_clicks')) {
            Schema::table('products', function (Blueprint $table) {
                $table->unsignedInteger('whatsapp_clicks')->default(0)->after('views');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('products', 'whatsapp_clicks')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('whatsapp_clicks');
            });
        }
    }
};
