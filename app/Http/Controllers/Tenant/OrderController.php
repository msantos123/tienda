<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Support\AnalyticsTracker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Inertia;

class OrderController extends Controller
{
    /**
     * Display a listing of Orders.
     */
    public function index(Request $request)
    {
        $query = Order::with('items.product');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(reference) LIKE ?', ['%' . strtolower($search) . '%'])
                  ->orWhereRaw('LOWER(customer_name) LIKE ?', ['%' . strtolower($search) . '%'])
                  ->orWhereRaw('LOWER(phone_number) LIKE ?', ['%' . strtolower($search) . '%']);
            });
        }

        if ($request->filled('status')) {
            $query->where('current_status', $request->status);
        }

        $orders = $query->latest()->paginate(15)->withQueryString();

        $statuses = ['pendiente', 'completado', 'cancelado'];
        $statusCounts = array_fill_keys($statuses, 0);

        try {
            $rawCounts = Order::selectRaw("current_status::text, count(*) as total")
                ->groupBy('current_status')
                ->get();

            foreach ($rawCounts as $row) {
                if (isset($statusCounts[$row->current_status])) {
                    $statusCounts[$row->current_status] = (int) $row->total;
                }
            }
        } catch (\Throwable $e) {
        }

        // Productos activos para la Venta Rápida (incluyendo stock disponible)
        $products = Product::where('status', true)
            ->get(['id', 'name', 'price', 'sale_price', 'sku', 'stock', 'images']);

        return Inertia::render('Tenant/Orders/Index', [
            'orders'       => $orders,
            'filters'      => $request->only(['search', 'status']),
            'statusCounts' => $statusCounts,
            'products'     => $products,
        ]);
    }

    /**
     * Store quick sale manually from Dashboard (nace como 'completado': valida/descuenta stock y suma sales_count).
     */
    public function storeQuickSale(Request $request)
    {
        $validated = $request->validate([
            'customer_name'      => 'nullable|string|max:255',
            'phone_number'       => 'nullable|string|max:30',
            'notes'              => 'nullable|string',
            'items'              => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity'   => 'required|integer|min:1',
        ]);

        // Agrupar cantidades por producto por si el mismo producto se envía repetido
        $requestedByProduct = [];
        foreach ($validated['items'] as $item) {
            $pid = (int) $item['product_id'];
            $requestedByProduct[$pid] = ($requestedByProduct[$pid] ?? 0) + (int) $item['quantity'];
        }

        try {
            DB::transaction(function () use ($validated, $requestedByProduct) {
                $products = Product::whereIn('id', array_keys($requestedByProduct))
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($requestedByProduct as $pid => $requiredQty) {
                    $product = $products->get($pid);
                    if (!$product || !$product->status) {
                        throw new \RuntimeException('Uno de los productos seleccionados ya no está activo.');
                    }
                    if ($product->stock < $requiredQty) {
                        throw new \RuntimeException(
                            "Stock insuficiente para '{$product->name}' (disponible: {$product->stock}, solicitado: {$requiredQty})."
                        );
                    }
                }

                $order = Order::create([
                    'reference'      => 'QS-' . strtoupper(Str::random(6)),
                    'customer_name'  => $validated['customer_name'] ?? null,
                    'phone_number'   => $validated['phone_number'] ?? null,
                    'notes'          => $validated['notes'] ?? null,
                    'current_status' => 'completado',
                    'total_amount'   => 0,
                ]);

                $total = 0;
                foreach ($validated['items'] as $item) {
                    $product = $products->get((int) $item['product_id']);
                    $qty = (int) $item['quantity'];
                    $price = $product->sale_price ?? $product->price ?? 0;
                    $subtotal = $price * $qty;
                    $total += $subtotal;

                    OrderItem::create([
                        'order_id'   => $order->id,
                        'product_id' => $product->id,
                        'quantity'   => $qty,
                        'unit_price' => $price,
                    ]);

                    $product->decrement('stock', $qty);
                    $product->increment('sales_count', $qty);
                    AnalyticsTracker::record('sale', (int) $product->id, $qty);
                }

                $order->update(['total_amount' => $total]);
                AnalyticsTracker::record('order_completed', 0, 1);
            });
        } catch (\RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Venta rápida registrada y stock actualizado correctamente.');
    }

    /**
     * Update order status.
     * - Al pasar a 'completado': valida stock disponible, descuenta stock e incrementa sales_count.
     * - Al salir de 'completado' (hacia 'pendiente' o 'cancelado'): restaura stock y revierte sales_count.
     */
    public function updateStatus(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => 'required|in:pendiente,completado,cancelado',
        ]);

        $newStatus = $validated['status'];

        try {
            DB::transaction(function () use ($order, $newStatus) {
                $lockedOrder = Order::with('items')->lockForUpdate()->findOrFail($order->id);
                $oldStatus = $lockedOrder->current_status;

                if ($oldStatus === $newStatus) {
                    return;
                }

                $qtyByProduct = [];
                foreach ($lockedOrder->items as $item) {
                    if ($item->product_id) {
                        $pid = (int) $item->product_id;
                        $qtyByProduct[$pid] = ($qtyByProduct[$pid] ?? 0) + (int) $item->quantity;
                    }
                }

                $products = !empty($qtyByProduct)
                    ? Product::whereIn('id', array_keys($qtyByProduct))->lockForUpdate()->get()->keyBy('id')
                    : collect();

                // Transición hacia 'completado' -> descontar stock y sumar venta real
                if ($oldStatus !== 'completado' && $newStatus === 'completado') {
                    foreach ($qtyByProduct as $pid => $requiredQty) {
                        $product = $products->get($pid);
                        if (!$product) {
                            throw new \RuntimeException('No se puede completar el pedido porque uno de los productos fue eliminado.');
                        }
                        if ($product->stock < $requiredQty) {
                            throw new \RuntimeException(
                                "Stock insuficiente para '{$product->name}' (disponible: {$product->stock}, requerido: {$requiredQty})."
                            );
                        }
                    }

                    foreach ($qtyByProduct as $pid => $requiredQty) {
                        $product = $products->get($pid);
                        $product->decrement('stock', $requiredQty);
                        $product->increment('sales_count', $requiredQty);
                        AnalyticsTracker::record('sale', $pid, $requiredQty);
                    }
                    AnalyticsTracker::record('order_completed', 0, 1);
                }

                // Transición saliendo de 'completado' -> devolver stock y restar venta
                if ($oldStatus === 'completado' && $newStatus !== 'completado') {
                    foreach ($qtyByProduct as $pid => $qty) {
                        $product = $products->get($pid);
                        if ($product) {
                            $product->increment('stock', $qty);
                            $newSalesCount = max(0, (int) $product->sales_count - $qty);
                            $product->update(['sales_count' => $newSalesCount]);
                            AnalyticsTracker::decrement('sale', $pid, $qty, $lockedOrder->updated_at);
                        }
                    }
                    AnalyticsTracker::decrement('order_completed', 0, 1, $lockedOrder->updated_at);
                }

                $lockedOrder->update(['current_status' => $newStatus]);
            });
        } catch (\RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Estado del pedido actualizado.');
    }

    /**
     * Delete order (si estaba completado, restaura stock y sales_count para mantener consistencia).
     */
    public function destroy(Order $order)
    {
        DB::transaction(function () use ($order) {
            $lockedOrder = Order::with('items')->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->current_status === 'completado') {
                $qtyByProduct = [];
                foreach ($lockedOrder->items as $item) {
                    if ($item->product_id) {
                        $pid = (int) $item->product_id;
                        $qtyByProduct[$pid] = ($qtyByProduct[$pid] ?? 0) + (int) $item->quantity;
                    }
                }

                if (!empty($qtyByProduct)) {
                    $products = Product::whereIn('id', array_keys($qtyByProduct))
                        ->lockForUpdate()
                        ->get()
                        ->keyBy('id');

                    foreach ($qtyByProduct as $pid => $qty) {
                        $product = $products->get($pid);
                        if ($product) {
                            $product->increment('stock', $qty);
                            $product->update([
                                'sales_count' => max(0, (int) $product->sales_count - $qty),
                            ]);
                            AnalyticsTracker::decrement('sale', $pid, $qty, $lockedOrder->updated_at);
                        }
                    }
                    AnalyticsTracker::decrement('order_completed', 0, 1, $lockedOrder->updated_at);
                }
            }

            $lockedOrder->delete();
        });

        return redirect()->back()->with('success', 'Pedido eliminado.');
    }

    /**
     * Public endpoint to create a pending order from frontend cart / product button.
     * Valida que los productos estén activos y con stock suficiente, y registra intención (whatsapp_clicks)
     * sin incrementar sales_count ni descontar stock hasta que el admin marque el pedido como completado.
     */
    public function storeCartPublic(Request $request)
    {
        $validated = $request->validate([
            'customer_phone'        => 'nullable|string|max:30',
            'items'                 => 'required|array|min:1',
            'items.*.product_id'    => 'required|integer',
            'items.*.quantity'      => 'required|integer|min:1',
            'items.*.buyer_choices' => 'nullable|array',
        ]);

        $adminPhone = tenant()->resolveWhatsappPhone();
        if (!$adminPhone) {
            return response()->json(['error' => 'La tienda no tiene configurado un número de WhatsApp.'], 422);
        }
        $phone = preg_replace('/\D/', '', $adminPhone);

        // Agrupar cantidades totales por producto (por si hay varias tallas/colores del mismo producto en el carrito)
        $requestedByProduct = [];
        foreach ($validated['items'] as $item) {
            $pid = (int) $item['product_id'];
            $requestedByProduct[$pid] = ($requestedByProduct[$pid] ?? 0) + (int) $item['quantity'];
        }

        $products = Product::with(['category', 'attributeValues.attribute'])
            ->whereIn('id', array_keys($requestedByProduct))
            ->get()
            ->keyBy('id');

        foreach ($requestedByProduct as $pid => $requiredQty) {
            $product = $products->get($pid);
            if (!$product || !$product->status) {
                $name = $product?->name ?? "#{$pid}";
                return response()->json([
                    'error' => "El producto '{$name}' ya no se encuentra disponible.",
                ], 422);
            }

            if ($product->stock <= 0) {
                return response()->json([
                    'error' => "El producto '{$product->name}' está agotado.",
                ], 422);
            }

            if ($product->stock < $requiredQty) {
                return response()->json([
                    'error' => "Stock insuficiente para '{$product->name}' (disponible: {$product->stock}).",
                ], 422);
            }
        }

        $hasWhatsappClicksColumn = Schema::hasColumn('products', 'whatsapp_clicks');
        $itemsWithPrice = [];
        $itemsWithoutPrice = [];
        $total = 0;

        $firstProductId = (int) ($validated['items'][0]['product_id'] ?? 0);
        $firstCategoryName = $products->get($firstProductId)?->category?->name;

        $order = DB::transaction(function () use (
            $validated,
            $products,
            $hasWhatsappClicksColumn,
            $firstCategoryName,
            &$itemsWithPrice,
            &$itemsWithoutPrice,
            &$total
        ) {
            $order = Order::create([
                'reference'      => $this->generateCategoryReference($firstCategoryName),
                'phone_number'   => $validated['customer_phone'] ?? null,
                'current_status' => 'pendiente',
                'total_amount'   => 0,
            ]);

            foreach ($validated['items'] as $item) {
                $product = $products->get((int) $item['product_id']);
                $qty = (int) $item['quantity'];
                $price = $product->sale_price ?? $product->price ?? 0;
                $subtotal = $price * $qty;
                $total += $subtotal;

                // Registrar clic / intención de compra por WhatsApp (no venta cerrada aún)
                if ($hasWhatsappClicksColumn) {
                    $product->increment('whatsapp_clicks', $qty);
                }
                AnalyticsTracker::record('whatsapp_click', (int) $product->id, $qty);

                OrderItem::create([
                    'order_id'      => $order->id,
                    'product_id'    => $product->id,
                    'quantity'      => $qty,
                    'unit_price'    => $price,
                    'buyer_choices' => $item['buyer_choices'] ?? null,
                ]);

                $itemData = [
                    'product'       => $product,
                    'quantity'      => $qty,
                    'buyer_choices' => $item['buyer_choices'] ?? null,
                    'subtotal'      => $subtotal,
                ];

                if ($product->show_price) {
                    $itemsWithPrice[] = $itemData;
                } else {
                    $itemsWithoutPrice[] = $itemData;
                }
            }

            $order->update(['total_amount' => $total]);
            AnalyticsTracker::record('order_whatsapp', 0, 1);

            return $order;
        });

        // Generate WhatsApp Message
        $origin = $request->getSchemeAndHttpHost();
        $msg = "Hola, me gustaría hacer un pedido (*{$order->reference}*):\n\n";

        if (count($itemsWithPrice) > 0) {
            $msg .= "*PRODUCTOS:*\n";
            foreach ($itemsWithPrice as $i) {
                $specs = '';
                if (!empty($i['buyer_choices'])) {
                    $details = [];
                    foreach ($i['buyer_choices'] as $k => $v) {
                        if (!empty($v)) {
                            $details[] = "$k: $v";
                        }
                    }
                    if (count($details) > 0) {
                        $specs = ' [' . implode(', ', $details) . ']';
                    }
                }
                $productLink = "{$origin}/catalogo/{$i['product']->slug}";
                $msg .= "- {$i['quantity']}x *{$i['product']->name}*{$specs} - Bs. " . number_format($i['subtotal'], 2) . "\n";
                $msg .= "  🔗 {$productLink}\n";
            }
            $msg .= "\n*TOTAL: Bs. " . number_format($total, 2) . "*\n\n";
        }

        if (count($itemsWithoutPrice) > 0) {
            $msg .= "¿Qué precio tienen estos productos?\n";
            foreach ($itemsWithoutPrice as $i) {
                $specs = '';
                if (!empty($i['buyer_choices'])) {
                    $details = [];
                    foreach ($i['buyer_choices'] as $k => $v) {
                        if (!empty($v)) {
                            $details[] = "$k: $v";
                        }
                    }
                    if (count($details) > 0) {
                        $specs = ' [' . implode(', ', $details) . ']';
                    }
                }
                $productLink = "{$origin}/catalogo/{$i['product']->slug}";
                $msg .= "- {$i['quantity']}x *{$i['product']->name}*{$specs}\n";
                $msg .= "  🔗 {$productLink}\n";
            }
        }

        $whatsappUrl = "https://wa.me/{$phone}?text=" . urlencode($msg);

        return response()->json([
            'success'      => true,
            'whatsapp_url' => $whatsappUrl,
        ]);
    }

    /**
     * Genera una referencia legible por categoría + correlativo de 4 dígitos (ej. CUA-0001).
     */
    private function generateCategoryReference(?string $categoryName): string
    {
        $clean = strtoupper((string) preg_replace('/[^a-zA-Z]/', '', Str::ascii((string) $categoryName)));
        $prefix = strlen($clean) >= 3 ? substr($clean, 0, 3) : (strlen($clean) > 0 ? str_pad($clean, 3, 'X') : 'PED');

        $existing = Order::where('reference', 'like', "{$prefix}-%")
            ->pluck('reference');

        $maxSeq = 0;
        foreach ($existing as $ref) {
            if (preg_match('/^' . preg_quote($prefix, '/') . '-(\d+)$/', (string) $ref, $m)) {
                $maxSeq = max($maxSeq, (int) $m[1]);
            }
        }

        $next = $maxSeq + 1;
        do {
            $candidate = sprintf('%s-%04d', $prefix, $next);
            $next++;
        } while (Order::where('reference', $candidate)->exists());

        return $candidate;
    }
}
