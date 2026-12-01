<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

class CatalogController extends Controller
{
    public function index(Request $request)
    {
        // Registrar visita general al catálogo (1 por sesión)
        if (!session()->has('visited_catalog')) {
            $tenant = tenant();
            $visits = $tenant->catalog_visits ?? 0;
            $tenant->update(['catalog_visits' => $visits + 1]);
            session()->put('visited_catalog', true);
        }
        $catalogVisits = tenant('catalog_visits') ?? 0;

        $query = Product::with('category')
            ->where('status', true);

        // Búsqueda por nombre o SKU
        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                  ->orWhere('sku', 'ilike', "%{$search}%");
            });
        }

        // Filtro por categoría
        if ($request->filled('category')) {
            $query->whereHas('category', function ($q) use ($request) {
                $q->where('slug', $request->category);
            });
        }

        // Filtro por precio mínimo
        if ($request->filled('min_price')) {
            $query->where('price', '>=', $request->min_price);
        }

        // Filtro por precio máximo
        if ($request->filled('max_price')) {
            $query->where('price', '<=', $request->max_price);
        }

        // Filtro solo en stock
        if ($request->boolean('in_stock')) {
            $query->where('stock', '>', 0);
        }

        // Ordenamiento
        match ($request->input('sort', 'newest')) {
            'price_asc'  => $query->orderBy('price', 'asc'),
            'price_desc' => $query->orderBy('price', 'desc'),
            'on_sale'    => $query->orderByRaw('sale_price IS NOT NULL DESC, sale_price ASC'),
            default      => $query->latest(), // newest
        };

        $products = $query->paginate(12)->withQueryString();
        $categories = Category::all(['id', 'name', 'slug']);

        // Rango de precios global para el slider
        $priceRange = [
            'min' => (float) Product::where('status', true)->min('price') ?? 0,
            'max' => (float) Product::where('status', true)->max('price') ?? 9999,
        ];

        // Obtener número de WhatsApp del primer usuario del tenant (administrador)
        $adminPhone = User::first()?->phone;

        $companyName = tenant('company_name') ?: ucfirst((string) tenant('id'));
        $selectedCategoryName = $request->filled('category')
            ? $categories->firstWhere('slug', $request->category)?->name
            : null;

        $seoTitle = $selectedCategoryName
            ? "{$selectedCategoryName} — {$companyName}"
            : "Catálogo — {$companyName}";

        $totalProducts = $products->total();
        $seoDescription = $totalProducts > 0
            ? "Explora {$totalProducts} productos disponibles en {$companyName}. Revisa fotos, precios y haz tu pedido directo por WhatsApp."
            : "Explora el catálogo online de {$companyName} y haz tu pedido directo por WhatsApp.";

        $fallbackProductImage = collect($products->items())
            ->first(fn ($p) => !empty($p->images[0]))?->images[0];

        if (!$fallbackProductImage) {
            $firstWithImg = Product::where('status', true)->whereNotNull('images')->latest()->first(['images']);
            $fallbackProductImage = $firstWithImg->images[0] ?? null;
        }

        $seoImage = $this->resolveAbsoluteMediaUrl($request, tenant('company_logo') ?: $fallbackProductImage);
        $seoUrl = $request->filled('category')
            ? $request->url() . '?category=' . urlencode((string) $request->category)
            : $request->url();

        $seo = [
            'title'       => $seoTitle,
            'description' => $seoDescription,
            'image'       => $seoImage,
            'url'         => $seoUrl,
            'type'        => 'website',
            'site_name'   => $companyName,
        ];

        return Inertia::render('Tenant/Catalog/Index', [
            'products'      => $products,
            'categories'    => $categories,
            'priceRange'    => $priceRange,
            'filters'       => $request->only(['q', 'category', 'min_price', 'max_price', 'in_stock', 'sort']),
            'adminPhone'    => $adminPhone,
            'catalogVisits' => $catalogVisits,
            'seo'           => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    public function show(Request $request, string $slug)
    {
        $product = Product::with([
            'category.attributes',
            'attributeValues.attribute',
        ])
            ->where('slug', $slug)
            ->where('status', true)
            ->firstOrFail();

        // Registrar visualización del producto (1 por sesión)
        if (!session()->has('viewed_product_' . $product->id)) {
            $product->increment('views');
            session()->put('viewed_product_' . $product->id, true);
        }

        $adminPhone = User::first()?->phone;

        // Atributos interactivos para el comprador (select, textarea) de la categoría del producto
        $buyerAttributes = collect();
        if ($product->category) {
            $buyerAttributes = $product->category->attributes
                ->filter(fn($attr) => in_array($attr->type, ['select', 'textarea']))
                ->map(fn($attr) => [
                    'id'          => $attr->id,
                    'name'        => $attr->name,
                    'type'        => $attr->type,
                    'options'     => $attr->options,
                    'is_required' => (bool) $attr->pivot->is_required,
                ])->values();
        }

        $companyName = tenant('company_name') ?: ucfirst((string) tenant('id'));
        $seoTitle = "{$product->name} — {$companyName}";

        $cleanDesc = trim((string) preg_replace('/\s+/', ' ', strip_tags((string) $product->description)));
        $pricePrefix = '';
        if ($product->show_price) {
            $effectivePrice = $product->sale_price ?? $product->price;
            if ($effectivePrice !== null) {
                $pricePrefix = 'Bs. ' . number_format((float) $effectivePrice, 2) . ' · ';
            }
        }

        $baseDesc = $cleanDesc !== ''
            ? $cleanDesc
            : "Compra {$product->name} en {$companyName}. Haz tu pedido directo por WhatsApp.";
        $seoDescription = Str::limit($pricePrefix . $baseDesc, 160);

        $primaryImagePath = !empty($product->images[0]) ? $product->images[0] : tenant('company_logo');
        $seoImage = $this->resolveAbsoluteMediaUrl($request, $primaryImagePath);

        $seo = [
            'title'       => $seoTitle,
            'description' => $seoDescription,
            'image'       => $seoImage,
            'url'         => $request->url(),
            'type'        => 'product',
            'site_name'   => $companyName,
        ];

        return Inertia::render('Tenant/Catalog/Show', [
            'product'         => $product,
            'adminPhone'      => $adminPhone,
            'buyerAttributes' => $buyerAttributes,
            'seo'             => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    private function resolveAbsoluteMediaUrl(Request $request, ?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }

        $rawUrl = (str_starts_with($path, 'http://') || str_starts_with($path, 'https://'))
            ? $path
            : Storage::url($path);

        if (empty($rawUrl)) {
            return null;
        }

        $currentOrigin = $request->getSchemeAndHttpHost();

        if (str_starts_with($rawUrl, '/')) {
            return $currentOrigin . $rawUrl;
        }

        if ($request->getHost() !== 'localhost' && $request->getHost() !== '127.0.0.1') {
            $rawUrl = preg_replace('#^https?://(localhost|127\.0\.0\.1)(:\d+)?#i', $currentOrigin, $rawUrl);
        }

        return $rawUrl;
    }

    public function toggleLike(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        $action = $request->input('action', 'like');

        if ($action === 'like') {
            $product->increment('likes');
        } elseif ($action === 'unlike' && $product->likes > 0) {
            $product->decrement('likes');
        }

        return response()->json(['likes' => $product->likes]);
    }
}
