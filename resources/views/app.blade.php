<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        @php
            $tenantName = tenancy()->initialized ? (tenant('company_name') ?: ucfirst((string) tenant('id'))) : null;
            $defaultSiteName = $tenantName ?: config('app.name', 'Catálogo Online');
            $seoTitle = $seo['title'] ?? $defaultSiteName;
            $seoDescription = $seo['description'] ?? ($tenantName ? "Explora el catálogo oficial de {$tenantName} y haz tu pedido directo por WhatsApp." : 'Plataforma de catálogos digitales y pedidos por WhatsApp.');
            $seoUrl = $seo['url'] ?? url()->current();
            $seoType = $seo['type'] ?? 'website';
            $seoSiteName = $seo['site_name'] ?? $defaultSiteName;
            $seoImage = $seo['image'] ?? null;
        @endphp

        <title inertia>{{ $seoTitle }}</title>
        <meta name="description" content="{{ $seoDescription }}" inertia="description">
        <link rel="canonical" href="{{ $seoUrl }}">

        <!-- Open Graph / Facebook / WhatsApp -->
        <meta property="og:locale" content="es_LA">
        <meta property="og:type" content="{{ $seoType }}" inertia="og:type">
        <meta property="og:site_name" content="{{ $seoSiteName }}" inertia="og:site_name">
        <meta property="og:title" content="{{ $seoTitle }}" inertia="og:title">
        <meta property="og:description" content="{{ $seoDescription }}" inertia="og:description">
        <meta property="og:url" content="{{ $seoUrl }}" inertia="og:url">
        @if(!empty($seoImage))
        <meta property="og:image" content="{{ $seoImage }}" inertia="og:image">
        <meta property="og:image:alt" content="{{ $seoTitle }}" inertia="og:image:alt">
        @endif

        <!-- Twitter / X -->
        <meta name="twitter:card" content="{{ !empty($seoImage) ? 'summary_large_image' : 'summary' }}" inertia="twitter:card">
        <meta name="twitter:title" content="{{ $seoTitle }}" inertia="twitter:title">
        <meta name="twitter:description" content="{{ $seoDescription }}" inertia="twitter:description">
        @if(!empty($seoImage))
        <meta name="twitter:image" content="{{ $seoImage }}" inertia="twitter:image">
        @endif

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @routes
        <script>
            window.Laravel = {
                tenant: @json(tenancy()->initialized ? tenant('id') : null)
            };
        </script>
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
