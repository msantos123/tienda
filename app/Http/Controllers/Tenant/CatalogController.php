<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Subcategory;
use App\Support\AnalyticsTracker;
use App\Support\VideoUrlNormalizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

class CatalogController extends Controller
{
    public function index(Request $request)
    {
        $isBot = AnalyticsTracker::isBot($request);
        if (!$isBot) {
            $this->resolveVisitorHash($request);

            // Registrar visita humana al catálogo (1 por día por sesión/tenant)
            $visitSessionKey = 'visited_catalog_' . tenant('id') . '_' . now()->toDateString();
            if (!session()->has($visitSessionKey)) {
                $tenant = tenant();
                $visits = $tenant->catalog_visits ?? 0;
                $tenant->update(['catalog_visits' => $visits + 1]);
                AnalyticsTracker::record('catalog_visit', 0, 1);
                session()->put($visitSessionKey, true);
            }
        }
        $catalogVisits = tenant('catalog_visits') ?? 0;

        $hasSubcategories = Schema::hasTable('subcategories');

        $query = Product::with($hasSubcategories ? ['category', 'subcategory'] : ['category'])
            ->where('status', true);

        // Búsqueda por nombre o SKU
        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                  ->orWhere('sku', 'ilike', "%{$search}%");
            });
        }

        // Filtro por categoría (acepta ?category= o ?categoria=)
        $categorySlug = trim((string) ($request->input('category') ?? $request->input('categoria') ?? ''));
        if ($categorySlug !== '') {
            $query->whereHas('category', function ($q) use ($categorySlug) {
                $q->where('slug', $categorySlug);
            });
        }

        // Filtro por subcategoría (acepta ?subcategory= o ?subcategoria=)
        $subcategorySlug = trim((string) ($request->input('subcategory') ?? $request->input('subcategoria') ?? ''));
        if ($hasSubcategories && $subcategorySlug !== '') {
            $query->whereHas('subcategory', function ($q) use ($subcategorySlug, $categorySlug) {
                $q->where('slug', $subcategorySlug);
                if ($categorySlug !== '') {
                    $q->whereHas('category', fn ($cq) => $cq->where('slug', $categorySlug));
                }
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
        $subcategories = $hasSubcategories
            ? Subcategory::orderBy('name')->get(['id', 'category_id', 'name', 'slug'])
            : collect();

        $requiredOptionCategoryIds = DB::table('category_attribute as ca')
            ->join('attributes as a', 'a.id', '=', 'ca.attribute_id')
            ->where('ca.is_required', true)
            ->whereIn('a.type', ['select', 'textarea'])
            ->distinct()
            ->pluck('ca.category_id')
            ->map(fn ($id) => (int) $id)
            ->values();

        // Rango de precios global para el slider
        $priceRange = [
            'min' => (float) Product::where('status', true)->min('price') ?? 0,
            'max' => (float) Product::where('status', true)->max('price') ?? 9999,
        ];

        // Obtener número de WhatsApp oficial del tenant
        $adminPhone = tenant()->resolveWhatsappPhone();

        $companyName = tenant('company_name') ?: ucfirst((string) tenant('id'));
        $selectedCategoryObj = $categorySlug !== ''
            ? $categories->firstWhere('slug', $categorySlug)
            : null;
        $selectedCategoryName = $selectedCategoryObj?->name;

        $selectedSubcategoryObj = ($hasSubcategories && $subcategorySlug !== '')
            ? $subcategories->first(function ($sub) use ($subcategorySlug, $selectedCategoryObj) {
                return $sub->slug === $subcategorySlug
                    && (!$selectedCategoryObj || (int) $sub->category_id === (int) $selectedCategoryObj->id);
            })
            : null;
        $selectedSubcategoryName = $selectedSubcategoryObj?->name;

        if ($selectedSubcategoryName && $selectedCategoryName) {
            $seoTitle = "{$selectedSubcategoryName} · {$selectedCategoryName} — {$companyName}";
        } elseif ($selectedSubcategoryName) {
            $seoTitle = "{$selectedSubcategoryName} — {$companyName}";
        } elseif ($selectedCategoryName) {
            $seoTitle = "{$selectedCategoryName} — {$companyName}";
        } else {
            $seoTitle = "Catálogo — {$companyName}";
        }

        $totalProducts = $products->total();
        if ($selectedSubcategoryName) {
            $seoDescription = $totalProducts > 0
                ? "Explora {$totalProducts} productos de {$selectedSubcategoryName} en {$companyName}. Haz tu pedido directo por WhatsApp."
                : "Explora {$selectedSubcategoryName} en {$companyName} y haz tu pedido directo por WhatsApp.";
        } else {
            $seoDescription = $totalProducts > 0
                ? "Explora {$totalProducts} productos disponibles en {$companyName}. Revisa fotos, precios y haz tu pedido directo por WhatsApp."
                : "Explora el catálogo online de {$companyName} y haz tu pedido directo por WhatsApp.";
        }

        $fallbackProductImage = collect($products->items())
            ->first(fn ($p) => !empty($p->images[0]))?->images[0];

        if (!$fallbackProductImage) {
            $firstWithImg = Product::where('status', true)->whereNotNull('images')->latest()->first(['images']);
            $fallbackProductImage = $firstWithImg->images[0] ?? null;
        }

        $seoImage = $this->resolveAbsoluteMediaUrl($request, tenant('company_logo') ?: $fallbackProductImage);
        $canonicalParams = array_filter([
            'category'    => $categorySlug !== '' ? $categorySlug : null,
            'subcategory' => $subcategorySlug !== '' ? $subcategorySlug : null,
        ]);
        $seoUrl = !empty($canonicalParams)
            ? $request->url() . '?' . http_build_query($canonicalParams)
            : $request->url();

        $seo = [
            'title'       => $seoTitle,
            'description' => $seoDescription,
            'image'       => $seoImage,
            'url'         => $seoUrl,
            'type'        => 'website',
            'site_name'   => $companyName,
        ];

        $filtersPayload = $request->only(['q', 'min_price', 'max_price', 'in_stock', 'sort']);
        $filtersPayload['category'] = $categorySlug;
        $filtersPayload['subcategory'] = $subcategorySlug;

        return Inertia::render('Tenant/Catalog/Index', [
            'products'                  => $products,
            'categories'                => $categories,
            'subcategories'             => $subcategories,
            'requiredOptionCategoryIds' => $requiredOptionCategoryIds,
            'priceRange'                => $priceRange,
            'filters'                   => $filtersPayload,
            'adminPhone'                => $adminPhone,
            'catalogVisits'             => $catalogVisits,
            'seo'                       => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    public function show(Request $request, string $slug)
    {
        $relations = ['category.attributes', 'attributeValues.attribute'];
        if (Schema::hasTable('subcategories')) {
            $relations[] = 'subcategory';
        }

        $product = Product::with($relations)
            ->where('slug', $slug)
            ->where('status', true)
            ->firstOrFail();

        $isBot = AnalyticsTracker::isBot($request);
        if (!$isBot) {
            $this->resolveVisitorHash($request);
        }

        // Si el producto tenía guardado un enlace corto de TikTok (ej. vm.tiktok.com), intentar normalizarlo al vuelo
        if (VideoUrlNormalizer::isUnresolvedShortTiktok($product->video_url)) {
            $resolvedVideoUrl = VideoUrlNormalizer::normalize($product->video_url);
            if ($resolvedVideoUrl && $resolvedVideoUrl !== $product->video_url) {
                $product->update(['video_url' => $resolvedVideoUrl]);
            }
        }

        // Registrar visualización humana del producto (1 por día por sesión/tenant, ignorando bots/previews)
        if (!$isBot) {
            $viewedSessionKey = 'viewed_product_' . tenant('id') . '_' . $product->id . '_' . now()->toDateString();
            if (!session()->has($viewedSessionKey)) {
                $product->increment('views');
                AnalyticsTracker::record('product_view', (int) $product->id, 1);
                session()->put($viewedSessionKey, true);
            }
        }

        $adminPhone = tenant()->resolveWhatsappPhone();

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

        // Productos relacionados (prioriza misma subcategoría y completa con la misma categoría)
        $relatedProducts = Product::with('category')
            ->where('status', true)
            ->where('id', '!=', $product->id)
            ->where('category_id', $product->category_id)
            ->when($product->subcategory_id, function ($q) use ($product) {
                $q->orderByRaw('CASE WHEN subcategory_id = ? THEN 0 ELSE 1 END', [(int) $product->subcategory_id]);
            })
            ->orderByRaw('CASE WHEN stock > 0 THEN 0 ELSE 1 END')
            ->latest()
            ->take(4)
            ->get(['id', 'category_id', 'subcategory_id', 'name', 'slug', 'price', 'sale_price', 'show_price', 'stock', 'images', 'video_url']);

        return Inertia::render('Tenant/Catalog/Show', [
            'product'         => $product,
            'adminPhone'      => $adminPhone,
            'buyerAttributes' => $buyerAttributes,
            'relatedProducts' => $relatedProducts,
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
        $validated = $request->validate([
            'action' => 'nullable|in:like,unlike',
        ]);

        $action = $validated['action'] ?? 'like';
        $tenantId = (string) tenant('id');
        $visitorHash = $this->resolveVisitorHash($request);
        $ipHash = hash('sha256', $tenantId . '|' . (string) $request->ip());
        $sessionKey = "liked_products_{$tenantId}";
        $sessionLikes = session($sessionKey, []);
        $now = now()->getTimestamp();
        $hasCacheTable = \Illuminate\Support\Facades\Schema::hasTable('cache');

        // Rate limit por IP (máx. 30 solicitudes por minuto) para frenar bots
        if ($hasCacheTable) {
            $rateKey = "like_rate:{$ipHash}:" . intdiv($now, 60);
            $recentHits = (int) (DB::table('cache')->where('key', $rateKey)->value('value') ?? 0);
            if ($recentHits >= 30) {
                return response()->json(['error' => 'Demasiadas solicitudes. Intenta en un momento.'], 429);
            }
            DB::table('cache')->upsert(
                [['key' => $rateKey, 'value' => (string) ($recentHits + 1), 'expiration' => $now + 120]],
                ['key'],
                ['value', 'expiration']
            );
        }

        $result = DB::transaction(function () use (
            $id,
            $action,
            $visitorHash,
            $ipHash,
            $now,
            $hasCacheTable,
            &$sessionLikes
        ) {
            $product = Product::where('status', true)->lockForUpdate()->findOrFail($id);
            $pid = (int) $product->id;
            $likeKey = "prod_like:{$pid}:{$visitorHash}";
            $ipCapKey = "prod_like_ip:{$pid}:{$ipHash}";

            $likedInCache = $hasCacheTable && DB::table('cache')
                ->where('key', $likeKey)
                ->where('expiration', '>', $now)
                ->exists();

            $alreadyLiked = !empty($sessionLikes[$pid]) || $likedInCache;
            $liked = $alreadyLiked;

            if ($action === 'like' && !$alreadyLiked) {
                $allowedByIp = true;
                $ipCount = 0;

                if ($hasCacheTable) {
                    $ipRow = DB::table('cache')->where('key', $ipCapKey)->first();
                    $ipCount = ($ipRow && $ipRow->expiration > $now) ? (int) $ipRow->value : 0;
                    // Máx. 5 likes activos desde una misma IP por producto en 24h (frena scripts sin cookies)
                    $allowedByIp = $ipCount < 5;
                }

                if ($allowedByIp) {
                    $product->increment('likes');
                    AnalyticsTracker::record('like', $pid, 1);
                    $sessionLikes[$pid] = true;
                    $liked = true;

                    if ($hasCacheTable) {
                        DB::table('cache')->upsert(
                            [['key' => $likeKey, 'value' => '1', 'expiration' => $now + 31536000]],
                            ['key'],
                            ['value', 'expiration']
                        );
                        DB::table('cache')->upsert(
                            [['key' => $ipCapKey, 'value' => (string) ($ipCount + 1), 'expiration' => $now + 86400]],
                            ['key'],
                            ['value', 'expiration']
                        );
                    }
                }
            } elseif ($action === 'unlike' && $alreadyLiked) {
                if ($product->likes > 0) {
                    $product->decrement('likes');
                    AnalyticsTracker::decrement('like', $pid, 1);
                }
                unset($sessionLikes[$pid]);
                $liked = false;

                if ($hasCacheTable) {
                    DB::table('cache')->where('key', $likeKey)->delete();
                    $ipRow = DB::table('cache')->where('key', $ipCapKey)->first();
                    if ($ipRow && $ipRow->expiration > $now && (int) $ipRow->value > 0) {
                        DB::table('cache')
                            ->where('key', $ipCapKey)
                            ->update(['value' => (string) max(0, (int) $ipRow->value - 1)]);
                    }
                }
            }

            return [
                'likes' => (int) $product->fresh()->likes,
                'liked' => $liked,
            ];
        });

        session([$sessionKey => $sessionLikes]);

        return response()->json($result);
    }

    /**
     * Registra cuando un visitante reproduce/abre el video o enlace audiovisual del producto (1 vez cada 24h por visitante).
     */
    public function recordVideoClick(Request $request, $id)
    {
        $product = Product::where('status', true)->findOrFail($id);

        if (!Schema::hasColumn('products', 'video_clicks')) {
            return response()->json(['video_clicks' => 0]);
        }

        if (AnalyticsTracker::isBot($request)) {
            return response()->json(['video_clicks' => (int) $product->video_clicks]);
        }

        $tenantId = (string) tenant('id');
        $visitorHash = $this->resolveVisitorHash($request);
        $sessionKey = "video_clicked_{$tenantId}_{$product->id}_" . now()->toDateString();
        $now = now()->getTimestamp();
        $hasCacheTable = Schema::hasTable('cache');
        $cacheKey = "prod_vclick:{$product->id}:{$visitorHash}";

        $alreadyCounted = session()->has($sessionKey) || (
            $hasCacheTable && DB::table('cache')
                ->where('key', $cacheKey)
                ->where('expiration', '>', $now)
                ->exists()
        );

        if (!$alreadyCounted) {
            $product->increment('video_clicks');
            AnalyticsTracker::record('video_click', (int) $product->id, 1);
            session()->put($sessionKey, true);

            if ($hasCacheTable) {
                DB::table('cache')->upsert(
                    [['key' => $cacheKey, 'value' => '1', 'expiration' => $now + 86400]],
                    ['key'],
                    ['value', 'expiration']
                );
            }
        }

        return response()->json([
            'video_clicks' => (int) $product->fresh()->video_clicks,
        ]);
    }

    private function resolveVisitorHash(Request $request): string
    {
        $vid = $request->cookie('catalog_vid');
        if (empty($vid) || !is_string($vid) || strlen($vid) > 64) {
            $vid = session('catalog_vid');
            if (empty($vid)) {
                $vid = (string) Str::uuid();
                session(['catalog_vid' => $vid]);
            }
            cookie()->queue(cookie('catalog_vid', $vid, 60 * 24 * 365));
        }

        return hash('sha256', tenant('id') . '|' . $vid);
    }
}
