<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\User;
use App\Models\WhatsappLead;
use Illuminate\Http\Request;
use Inertia\Inertia;

class WhatsappLeadController extends Controller
{
    /**
     * Display a listing of WhatsApp Leads (Mini-CRM).
     */
    public function index(Request $request)
    {
        // Auto-migración al vuelo si la tabla no existe en la nube
        try {
            \App\Models\WhatsappLead::first();
        } catch (\Throwable $e) {
            // Si hay error (ej. falta tabla), corremos la migración de este tenant
            \Illuminate\Support\Facades\Log::info("Migrando tenant bajo demanda por falta de tabla whatsapp_leads: " . tenant('id'));
            \Illuminate\Support\Facades\Artisan::call('migrate', [
                '--path' => 'database/migrations/tenant',
                '--force' => true,
            ]);
        }

        $query = WhatsappLead::with('product');

        // Búsqueda por referencia, cliente o teléfono
        if ($request->filled('search')) {
            $search = trim($request->search);
            
            // Automatización: Cambiar estado si se busca una referencia exacta y está en "nuevo"
            if (preg_match('/^REF-\d{4}$/i', $search)) {
                $exactLead = WhatsappLead::where('reference', strtoupper($search))->first();
                if ($exactLead && $exactLead->current_status === 'nuevo') {
                    $exactLead->update(['current_status' => 'en_conversacion']);
                }
            }

            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(reference) LIKE ?', ['%' . strtolower($search) . '%'])
                  ->orWhereRaw('LOWER(customer_name) LIKE ?', ['%' . strtolower($search) . '%'])
                  ->orWhereRaw('LOWER(phone_number) LIKE ?', ['%' . strtolower($search) . '%']);
            });
        }

        // Filtro por estado
        if ($request->filled('status')) {
            $query->where('current_status', $request->status);
        }

        // Paginación simple
        $leads = $query->latest()->paginate(15)->withQueryString();

        // Agrupación por estados para saber el contador de cada pestaña (robusto para PostgreSQL)
        $statuses = ['nuevo', 'en_conversacion', 'esperando_pago', 'pagado_pendiente', 'entregado', 'archivado'];
        $statusCounts = array_fill_keys($statuses, 0);

        try {
            $rawCounts = WhatsappLead::selectRaw("current_status::text, count(*) as total")
                ->groupBy('current_status')
                ->get();
            
            foreach ($rawCounts as $row) {
                if (isset($statusCounts[$row->current_status])) {
                    $statusCounts[$row->current_status] = (int) $row->total;
                }
            }
        } catch (\Throwable $e) {
            // Si falla el conteo (ej. tabla nueva sin datos), dejamos los valores en 0
            \Illuminate\Support\Facades\Log::warning('WhatsappLeads count query failed: ' . $e->getMessage());
        }

        return Inertia::render('Tenant/WhatsappLeads/Index', [
            'leads' => $leads,
            'filters' => $request->only(['search', 'status']),
            'statusCounts' => $statusCounts,
        ]);
    }

    /**
     * Public endpoint to create a lead when clicking "Comprar por WhatsApp".
     */
    public function storePublic(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
            'buyer_choices' => 'nullable|array',
        ]);

        $product = Product::findOrFail($validated['product_id']);
        
        // Obtener el precio unitario
        $price = $product->sale_price ?? $product->price ?? 0;
        $totalAmount = $price * $validated['quantity'];

        // Incrementar métricas de ventas
        $product->increment('sales_count', $validated['quantity']);

        // Crear Lead
        $lead = WhatsappLead::create([
            'product_id' => $product->id,
            'quantity' => $validated['quantity'],
            'buyer_choices' => $validated['buyer_choices'] ?? null,
            'current_status' => 'nuevo',
            'total_amount' => $totalAmount,
        ]);

        // Obtener el teléfono del administrador
        $adminPhone = User::first()?->phone;
        if (!$adminPhone) {
            return response()->json([
                'error' => 'La tienda no tiene configurado un número de WhatsApp de contacto.'
            ], 422);
        }

        $phone = preg_replace('/\D/', '', $adminPhone);

        // Construir mensaje
        $choicesText = '';
        if (!empty($lead->buyer_choices)) {
            $details = [];
            foreach ($lead->buyer_choices as $attrName => $value) {
                if (!empty($value)) {
                    $details[] = "$attrName: $value";
                }
            }
            if (count($details) > 0) {
                $choicesText = " - Opciones: (" . implode(', ', $details) . ")";
            }
        }

        $message = "Hola, me interesa el producto *{$product->name}* (Ref: {$lead->reference}){$choicesText}. ¿Tienen stock?";
        
        $whatsappUrl = "https://wa.me/{$phone}?text=" . urlencode($message);

        return response()->json([
            'success' => true,
            'whatsapp_url' => $whatsappUrl,
            'lead' => $lead,
        ]);
    }

    /**
     * Public endpoint to create multiple leads when checking out from the cart.
     */
    public function storeCartPublic(Request $request)
    {
        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.buyer_choices' => 'nullable|array',
        ]);

        $adminPhone = User::first()?->phone;
        if (!$adminPhone) {
            return response()->json(['error' => 'La tienda no tiene configurado un número.'], 422);
        }
        $phone = preg_replace('/\D/', '', $adminPhone);

        $leads = [];
        $itemsWithPrice = [];
        $itemsWithoutPrice = [];

        foreach ($validated['items'] as $item) {
            $product = Product::with('attributeValues.attribute')->findOrFail($item['product_id']);
            $price = $product->sale_price ?? $product->price ?? 0;
            $totalAmount = $price * $item['quantity'];

            // Incrementar métricas de ventas
            $product->increment('sales_count', $item['quantity']);

            $lead = WhatsappLead::create([
                'product_id' => $product->id,
                'quantity' => $item['quantity'],
                'buyer_choices' => $item['buyer_choices'] ?? null,
                'current_status' => 'nuevo',
                'total_amount' => $totalAmount,
            ]);

            $leads[] = $lead;

            $itemData = [
                'product' => $product,
                'quantity' => $item['quantity'],
                'lead' => $lead,
                'subtotal' => $totalAmount,
            ];

            if ($product->show_price) {
                $itemsWithPrice[] = $itemData;
            } else {
                $itemsWithoutPrice[] = $itemData;
            }
        }

        // Generate WhatsApp Message
        $msg = "Hola, me gustaría hacer un pedido:\n\n";

        if (count($itemsWithPrice) > 0) {
            $msg .= "*PRODUCTOS CON PRECIO FIJADO:*\n";
            $total = 0;
            foreach ($itemsWithPrice as $i) {
                $total += $i['subtotal'];
                $specs = "";
                if (!empty($i['lead']->buyer_choices)) {
                    $details = [];
                    foreach ($i['lead']->buyer_choices as $k => $v) {
                        if (!empty($v)) $details[] = "$k: $v";
                    }
                    if (count($details) > 0) $specs = " [" . implode(', ', $details) . "]";
                }
                $msg .= "- {$i['quantity']}x {$i['product']->name} (SKU: {$i['product']->sku}){$specs} (Ref: {$i['lead']->reference}) - Bs. " . number_format($i['subtotal'], 2) . "\n";
            }
            $msg .= "\n*TOTAL (Productos con precio): Bs. " . number_format($total, 2) . "*\n\n";
        }

        if (count($itemsWithoutPrice) > 0) {
            $msg .= "¿Y qué precio tienen estos productos?\n*Detalle de los productos:*\n";
            foreach ($itemsWithoutPrice as $i) {
                $specs = "";
                if (!empty($i['lead']->buyer_choices)) {
                    $details = [];
                    foreach ($i['lead']->buyer_choices as $k => $v) {
                        if (!empty($v)) $details[] = "$k: $v";
                    }
                    if (count($details) > 0) $specs = " [" . implode(', ', $details) . "]";
                }
                $msg .= "- {$i['quantity']}x {$i['product']->name} (SKU: {$i['product']->sku}){$specs} (Ref: {$i['lead']->reference})\n";
            }
        }

        $whatsappUrl = "https://wa.me/{$phone}?text=" . urlencode($msg);

        return response()->json([
            'success' => true,
            'whatsapp_url' => $whatsappUrl,
        ]);
    }

    /**
     * Update lead details (name, phone, status, total_amount).
     */
    public function update(Request $request, WhatsappLead $lead)
    {
        $validated = $request->validate([
            'customer_name' => 'nullable|string|max:255',
            'phone_number' => 'nullable|string|max:30',
            'total_amount' => 'required|numeric|min:0',
            'current_status' => 'required|in:nuevo,en_conversacion,esperando_pago,pagado_pendiente,entregado,archivado',
        ]);

        $lead->update($validated);

        return redirect()->back()->with('success', 'Lead actualizado correctamente.');
    }

    /**
     * Update only the status (useful for quick drag-drop or fast click changes).
     */
    public function updateStatus(Request $request, WhatsappLead $lead)
    {
        $validated = $request->validate([
            'status' => 'required|in:nuevo,en_conversacion,esperando_pago,pagado_pendiente,entregado,archivado',
        ]);

        $lead->update([
            'current_status' => $validated['status']
        ]);

        return redirect()->back()->with('success', 'Estado del lead actualizado.');
    }

    /**
     * Delete a lead.
     */
    public function destroy(WhatsappLead $lead)
    {
        $lead->delete();
        return redirect()->back()->with('success', 'Lead eliminado correctamente.');
    }
}
