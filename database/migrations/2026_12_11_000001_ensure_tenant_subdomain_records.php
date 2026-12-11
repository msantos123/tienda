<?php

use App\Models\Tenant;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tenants') || !Schema::hasTable('domains')) {
            return;
        }

        foreach (Tenant::all() as $tenant) {
            $tenant->domains()->firstOrCreate([
                'domain' => (string) $tenant->id,
            ]);
        }
    }

    public function down(): void
    {
        // No eliminar dominios en rollback para evitar pérdida de acceso
    }
};
