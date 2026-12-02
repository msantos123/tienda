<?php

declare(strict_types=1);

use App\Http\Controllers\Tenant\TenantAuthController;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByPath;

/*
|--------------------------------------------------------------------------
| Tenant Routes
|--------------------------------------------------------------------------
| Estas rutas son accesibles usando la ruta del tenant como prefijo (ej: /vertice).
| El middleware InitializeTenancyByPath identifica el tenant basándose en el
| parámetro {tenant} y cambia el contexto de la base de datos a su schema en PostgreSQL.
|*/

Route::middleware([
    'web',
    InitializeTenancyByPath::class,
])->prefix('{tenant}')->where(['tenant' => '^(?!admin|api|up|storage)[a-zA-Z0-9_-]+$'])->group(function () {

    // Ruta raíz del tenant
    Route::get('/', function () {
        return redirect()->route('tenant.login');
    });

    // Login del tenant
    Route::get('/login', [TenantAuthController::class, 'create'])->name('tenant.login');
    Route::post('/login', [TenantAuthController::class, 'store'])->name('tenant.login.store');

    // Logout
    Route::post('/logout', [TenantAuthController::class, 'destroy'])->name('tenant.logout');

    // ─── Catálogo público (sin autenticación) ───────────────────────────────
    Route::get('/catalogo', [\App\Http\Controllers\Tenant\CatalogController::class, 'index'])->name('tenant.catalog.index');
    Route::get('/catalogo/{slug}', [\App\Http\Controllers\Tenant\CatalogController::class, 'show'])->name('tenant.catalog.show');
    Route::post('/catalogo/producto/{id}/toggle-like', [\App\Http\Controllers\Tenant\CatalogController::class, 'toggleLike'])->name('tenant.catalog.toggle-like');
    Route::post('/orders/store-cart', [\App\Http\Controllers\Tenant\OrderController::class, 'storeCartPublic'])->name('tenant.orders.store-cart-public');


    // Dashboard del tenant (protegido por auth)
    Route::middleware('auth')->group(function () {
        Route::get('/dashboard', function () {
            // Intentar contar orders, si la tabla no existe (ej. falta migración) devolver 0
            $activeLeadsCount = 0;
            try {
                $activeLeadsCount = \App\Models\Order::where('current_status', 'pendiente')->count();
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('No se pudo contar Orders en Dashboard: ' . $e->getMessage());
            }

            // Top 10 productos
            $topViewed = \App\Models\Product::orderByDesc('views')->take(10)->get(['id', 'name', 'views']);
            $topLiked = \App\Models\Product::orderByDesc('likes')->take(10)->get(['id', 'name', 'likes']);
            $topSold = \App\Models\Product::orderByDesc('sales_count')->take(10)->get(['id', 'name', 'sales_count']);
            $topWhatsapp = \Illuminate\Support\Facades\Schema::hasColumn('products', 'whatsapp_clicks')
                ? \App\Models\Product::orderByDesc('whatsapp_clicks')->take(10)->get(['id', 'name', 'whatsapp_clicks'])
                : collect();

            return inertia('Tenant/Dashboard', [
                'user' => auth()->user(),
                'tenantId' => tenant('id'),
                'productsCount' => \App\Models\Product::count(),
                'activeLeadsCount' => $activeLeadsCount,
                'topViewed' => $topViewed,
                'topLiked' => $topLiked,
                'topSold' => $topSold,
                'topWhatsapp' => $topWhatsapp,
            ]);
        })->name('tenant.dashboard');

        // Pedidos y Ventas
        Route::get('/orders', [\App\Http\Controllers\Tenant\OrderController::class, 'index'])->name('tenant.orders.index');
        Route::post('/orders/quick-sale', [\App\Http\Controllers\Tenant\OrderController::class, 'storeQuickSale'])->name('tenant.orders.store-quick-sale');
        Route::post('/orders/{order}/status', [\App\Http\Controllers\Tenant\OrderController::class, 'updateStatus'])->name('tenant.orders.update-status');
        Route::delete('/orders/{order}', [\App\Http\Controllers\Tenant\OrderController::class, 'destroy'])->name('tenant.orders.destroy');

        // Productos
        Route::get('/products', [\App\Http\Controllers\Tenant\ProductController::class, 'index'])->name('tenant.products.index');
        Route::get('/products/create', [\App\Http\Controllers\Tenant\ProductController::class, 'create'])->name('tenant.products.create');
        Route::post('/products', [\App\Http\Controllers\Tenant\ProductController::class, 'store'])->name('tenant.products.store');
        Route::post('/products/bulk', [\App\Http\Controllers\Tenant\ProductController::class, 'storeBulk'])->name('tenant.products.bulk');
        Route::get('/products/{product}/edit', [\App\Http\Controllers\Tenant\ProductController::class, 'edit'])->name('tenant.products.edit');
        Route::put('/products/{product}', [\App\Http\Controllers\Tenant\ProductController::class, 'update'])->name('tenant.products.update');
        Route::delete('/products/{product}', [\App\Http\Controllers\Tenant\ProductController::class, 'destroy'])->name('tenant.products.destroy');


        // Configuraciones
        Route::get('/settings/company', [\App\Http\Controllers\Tenant\CompanySettingsController::class, 'edit'])->name('tenant.settings.company.edit');
        Route::post('/settings/company', [\App\Http\Controllers\Tenant\CompanySettingsController::class, 'update'])->name('tenant.settings.company.update');

        // API Interna para Vue (Atributos dinámicos por categoría)
        Route::get('/api/categories/{category}/attributes', [\App\Http\Controllers\Tenant\ProductController::class, 'getAttributesByCategory'])->name('tenant.api.categories.attributes');

        // Configuraciones
        Route::get('/settings', function () {
            return inertia('Tenant/Settings/Index');
        })->name('tenant.settings.index');

        Route::get('/settings/profile', function () {
            return inertia('Tenant/Settings/Profile', [
                'user' => auth()->user()
            ]);
        })->name('tenant.settings.profile');

        Route::put('/settings/profile', function (\Illuminate\Http\Request $request) {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'phone' => 'nullable|string|max:30',
            ]);
            auth()->user()->update($validated);
            return redirect()->route('tenant.settings.profile')->with('success', 'Perfil actualizado correctamente.');
        })->name('tenant.settings.profile.update');


        // Categorías
        Route::get('/settings/categories', [\App\Http\Controllers\Tenant\CategoryController::class, 'index'])->name('tenant.settings.categories.index');
        Route::get('/settings/categories/create', [\App\Http\Controllers\Tenant\CategoryController::class, 'create'])->name('tenant.settings.categories.create');
        Route::post('/settings/categories', [\App\Http\Controllers\Tenant\CategoryController::class, 'store'])->name('tenant.settings.categories.store');
        Route::get('/settings/categories/{category}/edit', [\App\Http\Controllers\Tenant\CategoryController::class, 'edit'])->name('tenant.settings.categories.edit');
        Route::put('/settings/categories/{category}', [\App\Http\Controllers\Tenant\CategoryController::class, 'update'])->name('tenant.settings.categories.update');
        Route::delete('/settings/categories/{category}', [\App\Http\Controllers\Tenant\CategoryController::class, 'destroy'])->name('tenant.settings.categories.destroy');

        // Atributos
        Route::get('/settings/attributes', [\App\Http\Controllers\Tenant\AttributeController::class, 'index'])->name('tenant.settings.attributes.index');
        Route::get('/settings/attributes/create', [\App\Http\Controllers\Tenant\AttributeController::class, 'create'])->name('tenant.settings.attributes.create');
        Route::post('/settings/attributes', [\App\Http\Controllers\Tenant\AttributeController::class, 'store'])->name('tenant.settings.attributes.store');
        Route::get('/settings/attributes/{attribute}/edit', [\App\Http\Controllers\Tenant\AttributeController::class, 'edit'])->name('tenant.settings.attributes.edit');
        Route::put('/settings/attributes/{attribute}', [\App\Http\Controllers\Tenant\AttributeController::class, 'update'])->name('tenant.settings.attributes.update');
        Route::delete('/settings/attributes/{attribute}', [\App\Http\Controllers\Tenant\AttributeController::class, 'destroy'])->name('tenant.settings.attributes.destroy');
    });
});
