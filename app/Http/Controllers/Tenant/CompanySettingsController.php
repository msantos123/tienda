<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class CompanySettingsController extends Controller
{
    /**
     * Show the company settings form.
     */
    public function edit(): Response
    {
        return Inertia::render('Tenant/Settings/Company', [
            'whatsappPhone' => tenant()->resolveWhatsappPhone() ?? '',
        ]);
    }

    /**
     * Update the company settings.
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'company_name'   => ['required', 'string', 'max:255'],
            'whatsapp_phone' => ['nullable', 'string', 'max:30'],
            'company_logo'   => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'], // Max 2MB
        ]);

        $tenant = tenant();

        // Update company name & official WhatsApp phone
        $tenant->company_name = $validated['company_name'];
        $tenant->whatsapp_phone = !empty($validated['whatsapp_phone'])
            ? trim($validated['whatsapp_phone'])
            : null;

        // Handle image upload
        if ($request->hasFile('company_logo')) {
            if ($tenant->company_logo) {
                Storage::delete($tenant->company_logo);
            }

            $path = $request->file('company_logo')->storePublicly('logos');
            $tenant->company_logo = $path;
        }

        // Persist changes to the tenants table (central DB)
        $tenant->save();

        return redirect()->route('tenant.settings.company.edit')->with('success', 'Ajustes de empresa guardados exitosamente.');
    }
}
