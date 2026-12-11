<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\TenantController;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$centralDomains = array_values(array_unique(array_filter(config('tenancy.central_domains', ['localhost', '127.0.0.1']))));

foreach ($centralDomains as $domain) {
    Route::domain($domain)->group(function () {
        // Redirigir la raíz al panel de administración de tenants
        Route::get('/', function () {
            return redirect()->route('admin.tenants.index');
        });

        // Autenticación central (sin registro público)
        Route::middleware('guest')->group(function () {
            Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
            Route::post('login', [AuthenticatedSessionController::class, 'store']);
        });

        Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
            ->middleware('auth')
            ->name('logout');

        // Panel central de administración de Tenants (protegido)
        Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
            Route::get('/tenants', [TenantController::class, 'index'])->name('tenants.index');
            Route::get('/tenants/create', [TenantController::class, 'create'])->name('tenants.create');
            Route::post('/tenants', [TenantController::class, 'store'])->name('tenants.store');
        });

        // Compatibilidad: redirigir URLs antiguas tipo zagasystem.cc/{tenant}/... hacia {tenant}.zagasystem.cc/...
        Route::get('/{tenant}/{any?}', function (Request $request, string $tenant, ?string $any = null) {
            if (!Tenant::where('id', $tenant)->exists()) {
                abort(404);
            }

            $scheme = $request->getScheme();
            $host = $request->getHost();
            $port = $request->getPort();
            $portSuffix = in_array($port, [80, 443], true) ? '' : ":{$port}";

            $path = $any ? '/' . ltrim($any, '/') : '/catalogo';
            $query = $request->getQueryString();
            $qs = $query ? "?{$query}" : '';

            return redirect()->away("{$scheme}://{$tenant}.{$host}{$portSuffix}{$path}{$qs}", 301);
        })->where([
            'tenant' => '^(?!admin|api|up|storage|login|logout|build)[a-zA-Z0-9_-]+$',
            'any'    => '.*',
        ]);
    });
}
