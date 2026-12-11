<?php

namespace App\Models;

use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;

class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase, HasDomains;

    public static function getCustomColumns(): array
    {
        return [
            'id',
            'company_name',
            'created_at',
            'updated_at',
        ];
    }

    /**
     * Obtiene el número de WhatsApp oficial de la tienda desde la configuración del tenant,
     * con respaldo automático al teléfono de algún usuario si aún no fue configurado en Empresa.
     */
    public function resolveWhatsappPhone(): ?string
    {
        if (!empty($this->whatsapp_phone)) {
            return (string) $this->whatsapp_phone;
        }

        if (tenancy()->initialized) {
            return User::whereNotNull('phone')
                ->where('phone', '!=', '')
                ->orderBy('id')
                ->value('phone');
        }

        return null;
    }
}
