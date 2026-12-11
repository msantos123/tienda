<?php

declare(strict_types=1);

use App\Http\Controllers\Tenant\TenantAuthController;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomainOrSubdomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

/*
|--------------------------------------------------------------------------
| Tenant Routes
|--------------------------------------------------------------------------
| Estas rutas son accesibles mediante el subdominio o dominio propio del tenant
| (ej: https://vertice.zagasystem.cc/catalogo o http://vertice.localhost/catalogo).
|*/

Route::middleware([
    'web',
    InitializeTenancyByDomainOrSubdomain::class,
    PreventAccessFromCentralDomains::class,
])->group(function () {

    // Ruta raíz del subdominio del tenant: abre directo el catálogo público
    Route::get('/', function () {
        return redirect()->route('tenant.catalog.index');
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
    Route::post('/catalogo/producto/{id}/video-click', [\App\Http\Controllers\Tenant\CatalogController::class, 'recordVideoClick'])->name('tenant.catalog.video-click');
    Route::post('/orders/store-cart', [\App\Http\Controllers\Tenant\OrderController::class, 'storeCartPublic'])->name('tenant.orders.store-cart-public');


    // Dashboard del tenant (protegido por auth)
    Route::middleware('auth')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Tenant\DashboardController::class, 'index'])->name('tenant.dashboard');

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

        // Subcategorías (Agrupaciones para campañas)
        Route::get('/settings/subcategories', [\App\Http\Controllers\Tenant\SubcategoryController::class, 'index'])->name('tenant.settings.subcategories.index');
        Route::get('/settings/subcategories/create', [\App\Http\Controllers\Tenant\SubcategoryController::class, 'create'])->name('tenant.settings.subcategories.create');
        Route::post('/settings/subcategories', [\App\Http\Controllers\Tenant\SubcategoryController::class, 'store'])->name('tenant.settings.subcategories.store');
        Route::get('/settings/subcategories/{subcategory}/edit', [\App\Http\Controllers\Tenant\SubcategoryController::class, 'edit'])->name('tenant.settings.subcategories.edit');
        Route::put('/settings/subcategories/{subcategory}', [\App\Http\Controllers\Tenant\SubcategoryController::class, 'update'])->name('tenant.settings.subcategories.update');
        Route::delete('/settings/subcategories/{subcategory}', [\App\Http\Controllers\Tenant\SubcategoryController::class, 'destroy'])->name('tenant.settings.subcategories.destroy');

        // Atributos
        Route::get('/settings/attributes', [\App\Http\Controllers\Tenant\AttributeController::class, 'index'])->name('tenant.settings.attributes.index');
        Route::get('/settings/attributes/create', [\App\Http\Controllers\Tenant\AttributeController::class, 'create'])->name('tenant.settings.attributes.create');
        Route::post('/settings/attributes', [\App\Http\Controllers\Tenant\AttributeController::class, 'store'])->name('tenant.settings.attributes.store');
        Route::get('/settings/attributes/{attribute}/edit', [\App\Http\Controllers\Tenant\AttributeController::class, 'edit'])->name('tenant.settings.attributes.edit');
        Route::put('/settings/attributes/{attribute}', [\App\Http\Controllers\Tenant\AttributeController::class, 'update'])->name('tenant.settings.attributes.update');
        Route::delete('/settings/attributes/{attribute}', [\App\Http\Controllers\Tenant\AttributeController::class, 'destroy'])->name('tenant.settings.attributes.destroy');
    });
});
