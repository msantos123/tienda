<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Str;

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
        } catch (\Throwable $e) {}

        // Productos para la Venta Rápida
        $products = Product::where('status', true)->get(['id', 'name', 'price', 'sale_price', 'sku', 'images']);

        return Inertia::render('Tenant/Orders/Index', [
            'orders' => $orders,
            'filters' => $request->only(['search', 'status']),
            'statusCounts' => $statusCounts,
            'products' => $products,
        ]);
    }

    /**
     * Store quick sale manually from Dashboard.
     */
    public function storeQuickSale(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => 'nullable|string|max:255',
            'phone_number' => 'nullable|string|max:30',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        $order = Order::create([
            'reference' => 'QS-' . strtoupper(Str::random(6)),
            'customer_name' => $validated['customer_name'] ?? null,
            'phone_number' => $validated['phone_number'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'current_status' => 'completado',
            'total_amount' => 0, // Se calcula abajo
        ]);

        $total = 0;
        foreach ($validated['items'] as $item) {
            $product = Product::findOrFail($item['product_id']);
            $price = $product->sale_price ?? $product->price ?? 0;
            $subtotal = $price * $item['quantity'];
            $total += $subtotal;

            $product->increment('sales_count', $item['quantity']);

            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'quantity' => $item['quantity'],
                'unit_price' => $price,
            ]);
        }

        $order->update(['total_amount' => $total]);

        return redirect()->back()->with('success', 'Venta rápida registrada correctamente.');
    }

    /**
     * Update order status
     */
    public function updateStatus(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => 'required|in:pendiente,completado,cancelado',
        ]);

        $order->update(['current_status' => $validated['status']]);

        return redirect()->back()->with('success', 'Estado del pedido actualizado.');
    }

    /**
     * Delete order
     */
    public function destroy(Order $order)
    {
        $order->delete();
        return redirect()->back()->with('success', 'Pedido eliminado.');
    }

    /**
     * Public endpoint to create an order from frontend cart
     */
    public function storeCartPublic(Request $request)
    {
        $validated = $request->validate([
            'customer_phone' => 'nullable|string|max:30',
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

        $order = Order::create([
            'reference' => 'WEB-' . strtoupper(Str::random(6)),
            'phone_number' => $validated['customer_phone'] ?? null,
            'current_status' => 'pendiente',
            'total_amount' => 0,
        ]);

        $total = 0;
        $itemsWithPrice = [];
        $itemsWithoutPrice = [];

        foreach ($validated['items'] as $item) {
            $product = Product::with('attributeValues.attribute')->findOrFail($item['product_id']);
            $price = $product->sale_price ?? $product->price ?? 0;
            $subtotal = $price * $item['quantity'];
            $total += $subtotal;

            $product->increment('sales_count', $item['quantity']);

            $orderItem = OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'quantity' => $item['quantity'],
                'unit_price' => $price,
                'buyer_choices' => $item['buyer_choices'] ?? null,
            ]);

            $itemData = [
                'product' => $product,
                'quantity' => $item['quantity'],
                'buyer_choices' => $item['buyer_choices'] ?? null,
                'subtotal' => $subtotal,
            ];

            if ($product->show_price) {
                $itemsWithPrice[] = $itemData;
            } else {
                $itemsWithoutPrice[] = $itemData;
            }
        }

        $order->update(['total_amount' => $total]);

        // Generate WhatsApp Message
        $msg = "Hola, me gustaría hacer un pedido (Ref: {$order->reference}):\n\n";

        if (count($itemsWithPrice) > 0) {
            $msg .= "*PRODUCTOS:*\n";
            foreach ($itemsWithPrice as $i) {
                $specs = "";
                if (!empty($i['buyer_choices'])) {
                    $details = [];
                    foreach ($i['buyer_choices'] as $k => $v) {
                        if (!empty($v)) $details[] = "$k: $v";
                    }
                    if (count($details) > 0) $specs = " [" . implode(', ', $details) . "]";
                }
                $msg .= "- {$i['quantity']}x {$i['product']->name} (SKU: {$i['product']->sku}){$specs} - Bs. " . number_format($i['subtotal'], 2) . "\n";
            }
            $msg .= "\n*TOTAL: Bs. " . number_format($total, 2) . "*\n\n";
        }

        if (count($itemsWithoutPrice) > 0) {
            $msg .= "¿Qué precio tienen estos productos?\n";
            foreach ($itemsWithoutPrice as $i) {
                $specs = "";
                if (!empty($i['buyer_choices'])) {
                    $details = [];
                    foreach ($i['buyer_choices'] as $k => $v) {
                        if (!empty($v)) $details[] = "$k: $v";
                    }
                    if (count($details) > 0) $specs = " [" . implode(', ', $details) . "]";
                }
                $msg .= "- {$i['quantity']}x {$i['product']->name} (SKU: {$i['product']->sku}){$specs}\n";
            }
        }

        $whatsappUrl = "https://wa.me/{$phone}?text=" . urlencode($msg);

        return response()->json([
            'success' => true,
            'whatsapp_url' => $whatsappUrl,
        ]);
    }
}
