<template>
  <Head>
    <title>{{ props.seo?.title || `${product.name} — ${$page.props.tenant?.name || 'Catálogo'}` }}</title>
    <meta head-key="description" name="description" :content="props.seo?.description || (product.description ? product.description.substring(0, 160) : `Compra ${product.name} al mejor precio.`)" />
    <meta head-key="og:type" property="og:type" content="product" />
    <meta head-key="og:title" property="og:title" :content="props.seo?.title || product.name" />
    <meta head-key="og:description" property="og:description" :content="props.seo?.description || (product.description ? product.description.substring(0, 160) : `Compra ${product.name} al mejor precio.`)" />
    <meta v-if="props.seo?.url" head-key="og:url" property="og:url" :content="props.seo.url" />
    <meta v-if="props.seo?.image" head-key="og:image" property="og:image" :content="props.seo.image" />
  </Head>

  <div class="min-h-screen bg-slate-950 text-slate-100 pb-28 lg:pb-14">

    <!-- HEADER -->
    <header class="sticky top-0 z-50 bg-slate-900/90 backdrop-blur-xl border-b border-slate-800/60">
      <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 h-14 sm:h-16 flex items-center gap-3">
        <a :href="catalogUrl" class="text-slate-400 hover:text-white transition p-1.5 -ml-1.5 rounded-xl hover:bg-slate-800/60 flex items-center gap-1.5">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
          <span class="hidden sm:inline text-xs font-semibold">Catálogo</span>
        </a>
        <span class="text-white font-semibold text-sm sm:text-base truncate flex-1">{{ product.name }}</span>
        <button @click="shareProduct" class="text-slate-400 hover:text-white transition p-2 rounded-xl hover:bg-slate-800/60" title="Compartir">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/></svg>
        </button>
        <button @click="isCartOpen = true" class="text-slate-400 hover:text-white transition p-2 rounded-xl hover:bg-slate-800/60 relative" title="Carrito">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
          </svg>
          <span v-if="totalItemsCount > 0" class="absolute top-0.5 right-0.5 bg-rose-500 text-white text-[10px] font-bold w-4 h-4 rounded-full flex items-center justify-center border-2 border-slate-900">
            {{ totalItemsCount }}
          </span>
        </button>
      </div>
    </header>

    <main class="max-w-6xl mx-auto sm:px-6 lg:px-8 lg:py-8">
      <div class="grid grid-cols-1 lg:grid-cols-12 lg:gap-10 items-start">

        <!-- ── COLUMNA IZQUIERDA (GALERÍA + MINIATURAS EN PC) ── -->
        <div class="lg:col-span-7 lg:sticky lg:top-24 space-y-3">
          <!-- GALERÍA DE IMÁGENES Y VIDEO con swipe táctil y flechas -->
          <div
            class="relative bg-slate-900 aspect-square sm:aspect-[4/3] sm:rounded-3xl overflow-hidden select-none border-b sm:border border-slate-800/80 shadow-2xl"
            @touchstart.passive="handleTouchStart"
            @touchend.passive="handleTouchEnd"
          >
        <template v-if="mediaItems && mediaItems.length > 0">

          <!-- Media elements (Renderizados todos para que scripts externos funcionen) -->
          <div class="w-full h-full relative">
            <div 
              v-for="(item, i) in mediaItems" 
              :key="i"
              class="absolute inset-0 w-full h-full flex items-center justify-center transition-opacity duration-300"
              :class="activeMedia === i ? 'opacity-100 z-10' : 'opacity-0 z-0 pointer-events-none'"
            >
              <!-- Image -->
              <img
                v-if="item.type === 'image'"
                :src="item.url"
                :alt="product.name"
                class="w-full h-full object-contain"
              />
              
              <!-- YouTube Embed -->
              <div v-else-if="item.type === 'video' && item.videoType === 'youtube' && item.youtubeId" class="w-full h-full relative">
                <iframe 
                  :key="`yt-${item.youtubeId}`"
                  :src="`https://www.youtube.com/embed/${item.youtubeId}`" 
                  title="YouTube video player" 
                  frameborder="0" 
                  allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" 
                  allowfullscreen
                  class="w-full h-full"
                ></iframe>
              </div>

              <!-- TikTok Embed (Player iframe oficial compatible con SPA + marco vertical en PC) -->
              <div v-else-if="item.type === 'video' && item.videoType === 'tiktok' && item.tiktokId" class="w-full h-full bg-gradient-to-b from-slate-950 via-black to-slate-950 relative flex items-center justify-center">
                <div class="h-full w-full max-w-[340px] sm:max-w-[360px] aspect-[9/16] bg-black overflow-hidden relative">
                  <iframe
                    :key="`tt-${item.tiktokId}`"
                    :src="`https://www.tiktok.com/player/v1/${item.tiktokId}?rel=0`"
                    title="Video de TikTok"
                    frameborder="0"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen"
                    allowfullscreen
                    class="w-full h-full"
                  ></iframe>
                </div>
                <a
                  :href="item.url"
                  target="_blank"
                  rel="noopener noreferrer"
                  @click="trackVideoClick"
                  class="absolute bottom-10 right-3 z-20 inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-900/85 hover:bg-slate-800 backdrop-blur-md text-white text-xs font-bold rounded-full border border-slate-700/70 shadow-lg transition"
                >
                  <svg class="w-3.5 h-3.5 text-pink-400" fill="currentColor" viewBox="0 0 24 24"><path d="M19.59 6.69a4.83 4.83 0 01-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 01-5.2 1.74 2.89 2.89 0 012.31-4.64 2.93 2.93 0 01.88.13V9.4a6.84 6.84 0 00-1-.05A6.33 6.33 0 005 20.1a6.34 6.34 0 0010.86-4.43v-7a8.16 8.16 0 004.77 1.52v-3.4a4.85 4.85 0 01-1-.1z"/></svg>
                  Abrir en TikTok
                </a>
              </div>

              <!-- Tarjeta de respaldo para TikTok (ej. link corto no resuelto o carrusel) -->
              <div v-else-if="item.type === 'video' && item.videoType === 'tiktok'" class="w-full h-full bg-gradient-to-br from-slate-950 via-slate-900 to-pink-950/40 flex flex-col items-center justify-center p-6 text-center">
                <div class="w-16 h-16 rounded-2xl bg-black/80 border border-pink-500/40 flex items-center justify-center mb-4 shadow-xl shadow-pink-500/10">
                  <svg class="w-8 h-8 text-pink-400" fill="currentColor" viewBox="0 0 24 24"><path d="M19.59 6.69a4.83 4.83 0 01-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 01-5.2 1.74 2.89 2.89 0 012.31-4.64 2.93 2.93 0 01.88.13V9.4a6.84 6.84 0 00-1-.05A6.33 6.33 0 005 20.1a6.34 6.34 0 0010.86-4.43v-7a8.16 8.16 0 004.77 1.52v-3.4a4.85 4.85 0 01-1-.1z"/></svg>
                </div>
                <p class="text-white font-bold text-base mb-1">Video demostrativo en TikTok</p>
                <p class="text-slate-400 text-xs mb-5 max-w-xs">Mira cómo luce {{ product.name }} en acción directamente en TikTok.</p>
                <a
                  :href="item.url"
                  target="_blank"
                  rel="noopener noreferrer"
                  @click="trackVideoClick"
                  class="inline-flex items-center gap-2 px-5 py-3 bg-gradient-to-r from-pink-600 to-rose-500 hover:from-pink-500 hover:to-rose-400 text-white rounded-2xl transition text-sm font-extrabold shadow-lg shadow-pink-900/30 active:scale-95"
                >
                  <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                  Ver video en TikTok
                </a>
              </div>

              <!-- Video genérico -->
              <div v-else-if="item.type === 'video'" class="w-full h-full flex items-center justify-center bg-slate-800">
                <a :href="item.url" target="_blank" rel="noopener noreferrer" @click="trackVideoClick" class="inline-flex items-center gap-2 px-4 py-2 bg-slate-700 hover:bg-slate-600 text-slate-300 rounded-lg transition text-sm font-semibold">
                  <svg class="w-5 h-5 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                  Ver Video Externo
                </a>
              </div>
            </div>
          </div>

          <!-- Flechas de navegación lateral (desktop + cuando hay varios medios) -->
          <template v-if="mediaItems.length > 1">
            <button
              @click="prevMedia"
              v-show="activeMedia > 0"
              class="absolute left-3 top-1/2 -translate-y-1/2 w-9 h-9 flex items-center justify-center bg-slate-900/70 hover:bg-slate-800 backdrop-blur-sm rounded-full text-white shadow-lg transition border border-slate-700/50 z-10"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
            </button>
            <button
              @click="nextMedia"
              v-show="activeMedia < mediaItems.length - 1"
              class="absolute right-3 top-1/2 -translate-y-1/2 w-9 h-9 flex items-center justify-center bg-slate-900/70 hover:bg-slate-800 backdrop-blur-sm rounded-full text-white shadow-lg transition border border-slate-700/50 z-10"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
            </button>

            <!-- Dots indicadores (pill activo, círculo inactivo) -->
            <div class="absolute bottom-3 left-0 right-0 flex justify-center gap-1.5 z-10">
              <button
                v-for="(_, i) in mediaItems"
                :key="i"
                @click="activeMedia = i"
                :class="[
                  'rounded-full transition-all duration-300',
                  i === activeMedia
                    ? 'w-5 h-2 bg-white'
                    : 'w-2 h-2 bg-white/40 hover:bg-white/60'
                ]"
              />
            </div>

            <!-- Contador de medio -->
            <div class="absolute top-3 right-3 px-2 py-0.5 bg-slate-900/70 backdrop-blur-sm rounded-full text-slate-300 text-xs font-semibold z-10">
              {{ activeMedia + 1 }}/{{ mediaItems.length }}
            </div>
          </template>
        </template>

        <!-- Sin medio -->
        <div v-else class="w-full h-full flex items-center justify-center">
          <svg class="w-20 h-20 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
        </div>

        <!-- Badge oferta -->
        <div v-if="product.sale_price && product.show_price" class="absolute top-4 left-4 px-3 py-1 bg-rose-500 text-white text-xs font-bold rounded-full shadow-lg z-10 pointer-events-none">OFERTA</div>
      </div>

      <!-- Miniaturas clickeables (Desktop/Tablet cuando hay múltiples medios) -->
      <div v-if="mediaItems.length > 1" class="hidden sm:flex items-center gap-2.5 px-1">
        <button
          v-for="(item, idx) in mediaItems"
          :key="`thumb-${idx}`"
          type="button"
          @click="activeMedia = idx"
          :class="[
            'w-16 h-16 rounded-2xl overflow-hidden border-2 transition flex items-center justify-center bg-slate-900 shrink-0',
            activeMedia === idx ? 'border-indigo-500 ring-2 ring-indigo-500/30' : 'border-slate-800 opacity-70 hover:opacity-100'
          ]"
        >
          <img v-if="item.type === 'image'" :src="item.url" class="w-full h-full object-cover" />
          <div v-else class="flex flex-col items-center justify-center text-pink-400">
            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
            <span class="text-[9px] font-bold uppercase mt-0.5">Video</span>
          </div>
        </button>
      </div>
    </div>

      <!-- ── COLUMNA DERECHA: CONTENIDO DETALLE ── -->
      <div class="lg:col-span-5 px-4 sm:px-0 pt-5 lg:pt-0 space-y-5">

        <!-- Breadcrumb -->
        <nav class="flex flex-wrap items-center gap-1.5 text-xs text-slate-500">
          <a :href="catalogUrl" class="hover:text-indigo-400 transition">Catálogo</a>
          <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
          <a v-if="product.category" :href="`${catalogUrl}?category=${product.category.slug}`" class="text-indigo-400 hover:underline">{{ product.category.name }}</a>
          <template v-if="product.subcategory">
            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            <a :href="`${catalogUrl}?category=${product.category?.slug || ''}&subcategory=${product.subcategory.slug}`" class="text-cyan-400 hover:underline">{{ product.subcategory.name }}</a>
          </template>
        </nav>

        <!-- Nombre y Precio -->
        <div>
          <h1 class="text-2xl font-extrabold text-white leading-tight">{{ product.name }}</h1>
          <div class="flex flex-wrap items-center gap-3 mt-2 text-xs text-slate-500 font-mono">
            <span>SKU: {{ product.sku }}</span>
            <span v-if="product.views > 0" class="flex items-center gap-1 bg-slate-800/50 px-2 py-0.5 rounded-md">
              <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
              {{ product.views }} vistas
            </span>
            <span v-if="product.likes > 0" class="flex items-center gap-1 bg-rose-500/10 text-rose-400 px-2 py-0.5 rounded-md">
              <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
              {{ product.likes }}
            </span>
          </div>

          <div class="flex items-baseline gap-3 mt-4">
            <template v-if="product.show_price">
              <span class="text-3xl font-black text-white">Bs. {{ Number(product.sale_price || product.price).toFixed(2) }}</span>
              <span v-if="product.sale_price" class="text-lg text-slate-500 line-through">Bs. {{ Number(product.price).toFixed(2) }}</span>
              <span v-if="product.sale_price" class="px-2 py-0.5 bg-rose-500/20 text-rose-400 text-xs font-bold rounded-full">
                {{ discountPercent }}% OFF
              </span>
            </template>
            <template v-else>
              <span class="px-3 py-1 bg-indigo-500/20 text-indigo-400 text-sm font-bold uppercase tracking-wider rounded-lg border border-indigo-500/30">Precio a cotizar</span>
            </template>
          </div>
        </div>

        <!-- Estado de stock + selector de cantidad -->
        <div class="flex items-center justify-between gap-4">
          <div>
            <template v-if="product.stock > 0">
              <div class="inline-flex items-center gap-2 px-3 py-1.5 bg-emerald-950/50 border border-emerald-900/50 rounded-full">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"/>
                <span class="text-emerald-400 text-sm font-medium">
                  {{ product.show_stock ? `${product.stock} en stock` : 'Disponible' }}
                </span>
              </div>
            </template>
            <template v-else>
              <div class="inline-flex items-center gap-2 px-3 py-1.5 bg-rose-950/50 border border-rose-900/50 rounded-full">
                <span class="w-2 h-2 rounded-full bg-rose-400"/>
                <span class="text-rose-400 text-sm font-medium">Agotado</span>
              </div>
            </template>
          </div>

          <!-- Selector de cantidad (solo si hay stock) -->
          <div v-if="product.stock > 0" class="flex items-center gap-1 bg-slate-900 border border-slate-800 rounded-xl p-1">
            <button @click="quantity > 1 ? quantity-- : null" class="w-9 h-9 flex items-center justify-center text-slate-400 hover:text-white hover:bg-slate-800 rounded-lg transition text-lg font-bold">−</button>
            <span class="text-sm font-bold w-8 text-center text-white">{{ quantity }}</span>
            <button @click="quantity < product.stock ? quantity++ : null" class="w-9 h-9 flex items-center justify-center text-slate-400 hover:text-white hover:bg-slate-800 rounded-lg transition text-lg font-bold">+</button>
          </div>
        </div>



        <!-- Botón rápido de Video y Redes Sociales del producto -->
        <div v-if="videoSlideIndex !== -1 || hasSocialLinks" class="flex flex-wrap items-center gap-2">
          <button
            v-if="videoSlideIndex !== -1 && mediaItems.length > 1"
            type="button"
            @click="toggleVideoSlide"
            class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold border transition active:scale-95"
            :class="activeMedia === videoSlideIndex
              ? 'bg-indigo-600/20 border-indigo-500/50 text-indigo-300'
              : 'bg-pink-500/15 hover:bg-pink-500/25 border-pink-500/40 text-pink-300'"
          >
            <svg v-if="activeMedia !== videoSlideIndex" class="w-4 h-4 text-pink-400" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
            <svg v-else class="w-4 h-4 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            <span>{{ activeMedia === videoSlideIndex ? 'Volver a fotos' : (videoType === 'tiktok' ? 'Ver video de TikTok' : 'Ver video del producto') }}</span>
          </button>

          <a
            v-if="product.video_url && videoType === 'tiktok'"
            :href="product.video_url"
            target="_blank"
            rel="noopener noreferrer"
            @click="trackVideoClick"
            class="inline-flex items-center gap-1.5 px-3 py-2 bg-slate-900 hover:bg-slate-800 border border-slate-800 text-slate-300 hover:text-pink-400 rounded-xl text-xs font-semibold transition"
          >
            <svg class="w-3.5 h-3.5 text-pink-400" fill="currentColor" viewBox="0 0 24 24"><path d="M19.59 6.69a4.83 4.83 0 01-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 01-5.2 1.74 2.89 2.89 0 012.31-4.64 2.93 2.93 0 01.88.13V9.4a6.84 6.84 0 00-1-.05A6.33 6.33 0 005 20.1a6.34 6.34 0 0010.86-4.43v-7a8.16 8.16 0 004.77 1.52v-3.4a4.85 4.85 0 01-1-.1z"/></svg>
            TikTok
          </a>

          <a
            v-if="product.instagram_url"
            :href="product.instagram_url"
            target="_blank"
            rel="noopener noreferrer"
            @click="trackVideoClick"
            class="inline-flex items-center gap-1.5 px-3 py-2 bg-slate-900 hover:bg-slate-800 border border-slate-800 text-slate-300 hover:text-fuchsia-400 rounded-xl text-xs font-semibold transition"
          >
            Instagram
          </a>

          <a
            v-if="product.facebook_url"
            :href="product.facebook_url"
            target="_blank"
            rel="noopener noreferrer"
            @click="trackVideoClick"
            class="inline-flex items-center gap-1.5 px-3 py-2 bg-slate-900 hover:bg-slate-800 border border-slate-800 text-slate-300 hover:text-blue-400 rounded-xl text-xs font-semibold transition"
          >
            Facebook
          </a>

          <a
            v-if="product.youtube_url"
            :href="product.youtube_url"
            target="_blank"
            rel="noopener noreferrer"
            @click="trackVideoClick"
            class="inline-flex items-center gap-1.5 px-3 py-2 bg-slate-900 hover:bg-slate-800 border border-slate-800 text-slate-300 hover:text-red-400 rounded-xl text-xs font-semibold transition"
          >
            YouTube
          </a>
        </div>

        <!-- Descripción -->
        <div v-if="product.description" class="bg-slate-900/50 border border-slate-800/60 rounded-2xl p-4">
          <h2 class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Descripción</h2>
          <p class="text-slate-300 text-sm leading-relaxed whitespace-pre-line">{{ product.description }}</p>
        </div>

        <!-- Especificaciones (atributos EAV del admin) -->
        <div v-if="product.attribute_values && product.attribute_values.length > 0" class="bg-slate-900/50 border border-slate-800/60 rounded-2xl overflow-hidden">
          <div class="px-4 py-3 border-b border-slate-800/60">
            <h2 class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Especificaciones</h2>
          </div>
          <div class="divide-y divide-slate-800/60">
            <div v-for="av in product.attribute_values" :key="av.id" class="flex items-center justify-between px-4 py-3">
              <span class="text-sm text-slate-400 font-medium">{{ av.attribute?.name }}</span>
              <span class="text-sm text-white font-semibold text-right max-w-[55%]">{{ av.value }}</span>
            </div>
          </div>
        </div>

        <!-- Opciones interactivas del comprador (select / textarea) -->
        <div v-if="buyerAttributes && buyerAttributes.length > 0" class="space-y-4">
          <div v-for="attr in buyerAttributes" :key="attr.id">

            <!-- SELECT: chips de opciones -->
            <div v-if="attr.type === 'select'">
              <div class="flex items-center justify-between mb-2.5">
                <h2 class="text-sm font-bold text-white">{{ attr.name }}</h2>
                <span v-if="attr.is_required" class="text-xs text-rose-400 font-medium">Requerido</span>
              </div>
              <div class="flex flex-wrap gap-2">
                <button
                  v-for="option in (attr.options || [])" :key="option"
                  type="button"
                  @click="selectBuyerOption(attr.id, option)"
                  class="px-4 py-2 rounded-full text-sm font-semibold border-2 transition-all duration-150"
                  :class="buyerSelections[attr.id] === option
                    ? 'bg-indigo-600 border-indigo-500 text-white shadow-md'
                    : 'bg-slate-900 border-slate-700 text-slate-300 hover:border-indigo-500 hover:text-white'"
                >{{ option }}</button>
              </div>
              <p v-if="buyerErrors[attr.id]" class="text-rose-400 text-xs mt-2">{{ buyerErrors[attr.id] }}</p>
            </div>

            <!-- TEXTAREA: campo libre -->
            <div v-else-if="attr.type === 'textarea'">
              <div class="flex items-center justify-between mb-2.5">
                <h2 class="text-sm font-bold text-white">{{ attr.name }}</h2>
                <span v-if="attr.is_required" class="text-xs text-rose-400 font-medium">Requerido</span>
              </div>
              <textarea
                v-model="buyerSelections[attr.id]"
                rows="3"
                :placeholder="`Escribe tu ${attr.name.toLowerCase()}...`"
                class="w-full bg-slate-900 border-2 border-slate-700 rounded-2xl p-3 text-white text-sm focus:border-indigo-500 focus:outline-none transition resize-none"
                :class="{'border-rose-500': buyerErrors[attr.id]}"
              ></textarea>
              <p v-if="buyerErrors[attr.id]" class="text-rose-400 text-xs mt-2">{{ buyerErrors[attr.id] }}</p>
            </div>
          </div>
        </div>

        <!-- Botones de Acción integrados en Desktop (en móvil van en la barra fija inferior) -->
        <div class="hidden lg:flex items-center gap-2.5 pt-2">
          <button
            @click="toggleLike"
            class="w-12 h-12 flex items-center justify-center rounded-2xl transition shrink-0 shadow-lg border"
            :class="isLiked ? 'bg-rose-500/20 border-rose-500/50 text-rose-500' : 'bg-slate-900 border-slate-800 hover:bg-slate-800 text-slate-300'"
            title="Me gusta"
          >
            <svg class="w-6 h-6 transition-transform" :class="{'scale-110': isLiked}" :fill="isLiked ? 'currentColor' : 'none'" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
          </button>

          <template v-if="product.stock > 0">
            <button
              @click="addToCartAndNotify"
              class="px-4 h-12 flex items-center justify-center gap-2 bg-indigo-600/20 hover:bg-indigo-600/30 border border-indigo-500/30 text-indigo-300 font-bold text-xs uppercase tracking-wider rounded-2xl transition shrink-0 relative overflow-hidden shadow-lg"
              title="Añadir al carrito"
            >
              <span v-if="showAddedNotification" class="absolute inset-0 bg-emerald-500 flex items-center justify-center text-white font-bold text-sm z-10">✓ Añadido</span>
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
              <span>Carrito</span>
            </button>

            <button
              @click="buyOnWhatsApp"
              :disabled="isSubmitting"
              class="flex-1 h-12 flex items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-500 active:scale-[0.98] disabled:opacity-50 disabled:pointer-events-none text-white font-extrabold rounded-2xl shadow-lg shadow-emerald-950/40 transition-all text-xs uppercase tracking-wider"
            >
              <svg v-if="isSubmitting" class="animate-spin h-5 w-5 text-white" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
              </svg>
              <svg v-else class="w-5 h-5 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
              <span>{{ isSubmitting ? 'Procesando...' : 'Pedir por WhatsApp' }}</span>
            </button>
          </template>

          <template v-else>
            <button
              v-if="adminPhone"
              @click="consultWhatsApp"
              class="flex-1 h-12 flex items-center justify-center gap-2 bg-slate-800 hover:bg-slate-700 text-white font-bold rounded-2xl transition-all text-xs uppercase tracking-wider"
            >
              Consultar disponibilidad por WhatsApp
            </button>
            <div v-else class="flex-1 h-12 flex items-center justify-center bg-slate-900 border border-slate-800 text-slate-500 font-bold rounded-2xl text-xs uppercase tracking-wider">
              Producto Agotado
            </div>
          </template>
        </div>

        <!-- Espaciado al fondo en móvil para que no tape la barra fija -->
        <div class="h-4 lg:hidden"></div>
      </div>
      </div>

      <!-- ── PRODUCTOS RELACIONADOS ── -->
      <section v-if="relatedProducts && relatedProducts.length > 0" class="mt-10 lg:mt-14 px-4 sm:px-0">
        <div class="flex items-center justify-between mb-4">
          <h2 class="text-base sm:text-lg font-extrabold text-white">También te puede interesar</h2>
          <a
            v-if="product.category"
            :href="`${catalogUrl}?category=${product.category.slug}`"
            class="text-xs font-semibold text-indigo-400 hover:text-indigo-300 transition"
          >
            Ver más →
          </a>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
          <a
            v-for="rel in relatedProducts"
            :key="rel.id"
            :href="route('tenant.catalog.show', { slug: rel.slug })"
            class="group bg-slate-900 border border-slate-800 hover:border-indigo-600/60 rounded-2xl overflow-hidden transition flex flex-col"
          >
            <div class="aspect-square bg-slate-800 relative overflow-hidden">
              <img
                v-if="rel.images && rel.images.length > 0"
                :src="rel.image_urls?.[0] || `/storage/${rel.images[0]}`"
                :alt="rel.name"
                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
              />
              <div v-else class="w-full h-full flex items-center justify-center text-slate-700">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
              </div>
              <div v-if="rel.stock === 0" class="absolute inset-0 bg-black/60 flex items-center justify-center">
                <span class="px-2 py-0.5 bg-slate-900/90 text-rose-400 text-[10px] font-bold rounded-full">Agotado</span>
              </div>
            </div>
            <div class="p-2.5 sm:p-3 flex-1 flex flex-col justify-between">
              <h3 class="text-white font-semibold text-xs sm:text-sm line-clamp-2 leading-tight">{{ rel.name }}</h3>
              <div class="mt-2">
                <span v-if="rel.show_price" class="text-indigo-400 font-bold text-xs sm:text-sm">
                  Bs. {{ Number(rel.sale_price || rel.price).toFixed(2) }}
                </span>
                <span v-else class="text-[10px] font-bold text-indigo-400 uppercase">A Cotizar</span>
              </div>
            </div>
          </a>
        </div>
      </section>
    </main>

    <!-- ── BARRA DE ACCIONES FIJA (solo móvil/tablet) ── -->
    <div class="fixed bottom-0 left-0 right-0 z-40 bg-slate-900/95 backdrop-blur-xl border-t border-slate-800/60 p-4 lg:hidden">
      <div class="max-w-3xl mx-auto flex gap-2">

        <!-- Me gusta -->
        <button
          @click="toggleLike"
          class="w-12 h-12 flex items-center justify-center rounded-2xl transition shrink-0 shadow-lg border relative"
          :class="isLiked ? 'bg-rose-500/20 border-rose-500/50 text-rose-500' : 'bg-slate-800 border-slate-700 hover:bg-slate-700 text-slate-300'"
          title="Me gusta"
        >
          <svg class="w-6 h-6 transition-transform" :class="{'scale-110': isLiked}" :fill="isLiked ? 'currentColor' : 'none'" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
        </button>

        <!-- Compartir -->
        <button
          @click="shareProduct"
          class="w-12 h-12 flex items-center justify-center bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-2xl transition shrink-0 shadow-lg border border-slate-700"
          title="Compartir"
        >
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/></svg>
        </button>

        <!-- CON STOCK: carrito + WhatsApp directo -->
        <template v-if="product.stock > 0">
          <button
            @click="addToCartAndNotify"
            class="w-12 h-12 flex items-center justify-center bg-indigo-600/20 hover:bg-indigo-600/30 border border-indigo-500/30 text-indigo-400 rounded-2xl transition shrink-0 relative overflow-hidden shadow-lg"
            title="Añadir al carrito"
          >
            <span v-if="showAddedNotification" class="absolute inset-0 bg-emerald-500 flex items-center justify-center text-white font-bold text-lg z-10">✓</span>
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
          </button>

          <button
            @click="buyOnWhatsApp"
            :disabled="isSubmitting"
            class="flex-1 flex items-center justify-center gap-2 py-3.5 bg-emerald-600 hover:bg-emerald-500 active:scale-[0.98] disabled:opacity-50 disabled:pointer-events-none text-white font-extrabold rounded-2xl shadow-lg shadow-emerald-950/40 transition-all text-xs uppercase tracking-wider"
          >
            <svg v-if="isSubmitting" class="animate-spin h-5 w-5 text-white" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <svg v-else class="w-5 h-5 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
            <span>{{ isSubmitting ? 'Procesando...' : 'Pedir por WhatsApp' }}</span>
          </button>
        </template>

        <!-- AGOTADO: consultar disponibilidad vía WhatsApp -->
        <template v-else>
          <button
            v-if="adminPhone"
            @click="consultWhatsApp"
            class="flex-1 flex items-center justify-center gap-2 py-3.5 bg-slate-700 hover:bg-slate-600 active:scale-[0.98] text-white font-bold rounded-2xl transition-all text-xs uppercase tracking-wider"
          >
            <svg class="w-5 h-5 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
            Consultar disponibilidad
          </button>
          <div v-else class="flex-1 flex items-center justify-center py-3.5 bg-slate-800/50 text-slate-500 font-bold rounded-2xl text-xs uppercase tracking-wider">
            Producto Agotado
          </div>
        </template>
      </div>
    </div>

  </div>

  <CartDrawer :adminPhone="adminPhone" />
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import axios from 'axios'
import CartDrawer from '../../../Components/Tenant/CartDrawer.vue'
import { useCart } from '../../../composables/useCart'

const props = defineProps({
  product: Object,
  adminPhone: String,
  buyerAttributes: { type: Array, default: () => [] },
  relatedProducts: { type: Array, default: () => [] },
  seo: Object,
})

const { addToCart, isCartOpen, totalItemsCount } = useCart()

// ── Lógica de Me Gusta (Likes) ────────────────────────────────────────────────
const page = usePage()
const likesStorageKey = computed(() => {
  const tid = page.props?.tenant?.id || window.Laravel?.tenant || 'default'
  return `tenant_liked_products_${tid}`
})
const isLiked = ref(false)

const loadLikeState = () => {
  try {
    const stored = localStorage.getItem(likesStorageKey.value)
    if (stored) {
      const likedSet = new Set(JSON.parse(stored))
      isLiked.value = likedSet.has(props.product.id)
    }
  } catch (e) {
    console.error('Error loading likes', e)
  }
}

const toggleLike = async () => {
  const isCurrentlyLiked = isLiked.value
  const action = isCurrentlyLiked ? 'unlike' : 'like'
  
  // Optimistic update
  isLiked.value = !isCurrentlyLiked
  if (isCurrentlyLiked) {
    if (props.product.likes > 0) props.product.likes--
  } else {
    props.product.likes++
  }
  
  // Update localStorage
  try {
    const stored = localStorage.getItem(likesStorageKey.value)
    let likedSet = stored ? new Set(JSON.parse(stored)) : new Set()
    if (isLiked.value) likedSet.add(props.product.id)
    else likedSet.delete(props.product.id)
    localStorage.setItem(likesStorageKey.value, JSON.stringify([...likedSet]))
  } catch (e) {}
  
  try {
    const res = await axios.post(route('tenant.catalog.toggle-like', { id: props.product.id }), { action })
    props.product.likes = res.data.likes
    if (typeof res.data.liked === 'boolean') {
      isLiked.value = res.data.liked
      try {
        const stored = localStorage.getItem(likesStorageKey.value)
        let likedSet = stored ? new Set(JSON.parse(stored)) : new Set()
        if (isLiked.value) likedSet.add(props.product.id)
        else likedSet.delete(props.product.id)
        localStorage.setItem(likesStorageKey.value, JSON.stringify([...likedSet]))
      } catch (err) {}
    }
  } catch (e) {
    console.error('Error toggling like:', e)
    // Rollback
    isLiked.value = isCurrentlyLiked
    if (isCurrentlyLiked) props.product.likes++
    else if (props.product.likes > 0) props.product.likes--
  }
}

// ── Selecciones del comprador ─────────────────────────────────────────────────
const buyerSelections = ref({})
const buyerErrors     = ref({})
const isSubmitting    = ref(false)

// ── Lógica de Videos Embebidos y Medios ─────────────────────────────────────────
const videoType = computed(() => {
  if (!props.product.video_url) return null;
  const url = props.product.video_url.toLowerCase();
  if (url.includes('youtube.com') || url.includes('youtu.be')) return 'youtube';
  if (url.includes('tiktok.com')) return 'tiktok';
  return 'unknown';
});

const youtubeId = computed(() => {
  if (videoType.value !== 'youtube') return null;
  const match = props.product.video_url.match(/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i);
  return match ? match[1] : null;
});

const tiktokId = computed(() => {
  if (videoType.value !== 'tiktok') return null;
  const match = props.product.video_url.match(/(?:tiktok\.com\/(?:@[^/?#]+\/video|video|v|embed\/v2|player\/v1)\/|vt\.tiktok\.com\/.*\/video\/)([0-9]+)/i);
  return match ? match[1] : null;
});

const hasSocialLinks = computed(() => {
  return Boolean(
    props.product.instagram_url ||
    props.product.facebook_url ||
    props.product.youtube_url ||
    (props.product.video_url && videoType.value === 'tiktok')
  )
})

const mediaItems = computed(() => {
  const items = [];
  
  if (props.product.image_urls && props.product.image_urls.length > 0) {
    props.product.image_urls.forEach((url) => {
      items.push({ type: 'image', url: url });
    });
  } else if (props.product.images && props.product.images.length > 0) {
    props.product.images.forEach((img) => {
      items.push({ type: 'image', url: `/storage/${img}` });
    });
  }
  
  if (props.product.video_url) {
    items.push({
      type: 'video',
      videoType: videoType.value,
      url: props.product.video_url,
      youtubeId: youtubeId.value,
      tiktokId: tiktokId.value
    });
  }
  
  return items;
});

const videoSlideIndex = computed(() => {
  return mediaItems.value.findIndex(item => item.type === 'video')
})

// ── Estado de galería y medición de clics de video ────────────────────────────
const activeMedia           = ref(0)
const quantity              = ref(1)
const showAddedNotification = ref(false)
const hasTrackedVideoClick  = ref(false)

const trackVideoClick = async () => {
  if (hasTrackedVideoClick.value || !props.product?.id) return
  hasTrackedVideoClick.value = true

  try {
    await axios.post(route('tenant.catalog.video-click', { id: props.product.id }))
  } catch (e) {
    // No bloquear la experiencia del usuario si falla la analítica
  }
}

const toggleVideoSlide = () => {
  if (videoSlideIndex.value === -1) return
  if (activeMedia.value === videoSlideIndex.value) {
    activeMedia.value = 0
  } else {
    activeMedia.value = videoSlideIndex.value
    trackVideoClick()
  }
}

onMounted(() => {
  loadLikeState()
  if (mediaItems.value[0]?.type === 'video') {
    trackVideoClick()
  }
})

// Sincronización SPA (Inertia): si cambia el producto sin recargar página, reiniciar galería y estado
watch(() => props.product.id, () => {
  activeMedia.value = 0
  quantity.value = 1
  buyerSelections.value = {}
  buyerErrors.value = {}
  hasTrackedVideoClick.value = false
  loadLikeState()
  if (mediaItems.value[0]?.type === 'video') {
    trackVideoClick()
  }
})

const selectBuyerOption = (attrId, option) => {
  buyerSelections.value[attrId] = option
  if (buyerErrors.value[attrId]) delete buyerErrors.value[attrId]
}

const validateBuyerSelections = () => {
  const errors = {}
  props.buyerAttributes.forEach(attr => {
    if (attr.is_required && !buyerSelections.value[attr.id]) {
      errors[attr.id] = `Por favor, selecciona o ingresa ${attr.name}.`
    }
  })
  buyerErrors.value = errors
  return Object.keys(errors).length === 0
}

watch(activeMedia, (idx) => {
  if (mediaItems.value[idx]?.type === 'video') {
    trackVideoClick()
  }
})

const nextMedia = () => {
  if (activeMedia.value < mediaItems.value.length - 1) {
    activeMedia.value++
  }
}
const prevMedia = () => {
  if (activeMedia.value > 0) activeMedia.value--
}

// ── Swipe táctil ──────────────────────────────────────────────────────────────
const touchStartX = ref(0)
const touchStartY = ref(0)

const handleTouchStart = (e) => {
  touchStartX.value = e.touches[0].clientX
  touchStartY.value = e.touches[0].clientY
}

const handleTouchEnd = (e) => {
  if (mediaItems.value.length <= 1) return
  const deltaX = touchStartX.value - e.changedTouches[0].clientX
  const deltaY = Math.abs(touchStartY.value - e.changedTouches[0].clientY)
  // Ignorar si el movimiento es más vertical que horizontal o muy corto
  if (Math.abs(deltaX) < 40 || deltaY > Math.abs(deltaX)) return
  if (deltaX > 0) nextMedia()
  else prevMedia()
}

// ── Carrito ────────────────────────────────────────────────────────────────────

const addToCartAndNotify = () => {
  if (!validateBuyerSelections()) return

  const buyerChoicesFormatted = {}
  props.buyerAttributes.forEach(attr => {
    if (buyerSelections.value[attr.id]) {
      buyerChoicesFormatted[attr.name] = buyerSelections.value[attr.id]
    }
  })

  addToCart(props.product, quantity.value, buyerChoicesFormatted)
  showAddedNotification.value = true
  setTimeout(() => { showAddedNotification.value = false }, 1500)
}

// ── WhatsApp: pedir producto ──────────────────────────────────────────────────
const buyOnWhatsApp = async () => {
  if (!validateBuyerSelections()) return
  isSubmitting.value = true

  const buyerChoicesFormatted = {}
  props.buyerAttributes.forEach(attr => {
    if (buyerSelections.value[attr.id]) {
      buyerChoicesFormatted[attr.name] = buyerSelections.value[attr.id]
    }
  })

  try {
    const phoneInput = window.prompt("Opcional: Ingresa tu número de WhatsApp para mejor seguimiento de tu pedido:", "")

    const response = await axios.post(route('tenant.orders.store-cart-public'), {
      customer_phone: phoneInput || null,
      items: [
        {
          product_id:    props.product.id,
          quantity:      quantity.value,
          buyer_choices: buyerChoicesFormatted,
        }
      ]
    })
    if (response.data?.whatsapp_url) {
      window.location.href = response.data.whatsapp_url
    }
  } catch (err) {
    console.error('Error al iniciar compra por WhatsApp:', err)
    alert(err.response?.data?.error || 'Ocurrió un error. Por favor intenta de nuevo.')
  } finally {
    isSubmitting.value = false
  }
}

// ── WhatsApp: consultar disponibilidad (agotado) ──────────────────────────────
const consultWhatsApp = () => {
  if (!props.adminPhone) return
  const phone = props.adminPhone.replace(/\D/g, '')
  const msg = encodeURIComponent(
    `Hola! Me interesa el producto *${props.product.name}* (SKU: ${props.product.sku}) pero aparece agotado. ¿Cuándo estará disponible?`
  )
  window.open(`https://wa.me/${phone}?text=${msg}`, '_blank')
}

// ── Compartir ─────────────────────────────────────────────────────────────────
const shareProduct = async () => {
  const shareData = {
    title: props.product.name,
    text: `Mira este producto: ${props.product.name}`,
    url: window.location.href,
  }
  if (navigator.share) {
    try { await navigator.share(shareData) } catch {}
  } else {
    await navigator.clipboard.writeText(window.location.href)
    alert('¡Enlace copiado al portapapeles!')
  }
}

const catalogUrl = computed(() => route('tenant.catalog.index'))

const discountPercent = computed(() => {
  if (!props.product.sale_price) return 0
  return Math.round(((props.product.price - props.product.sale_price) / props.product.price) * 100)
})
</script>

<style scoped>
/* Transición suave al cambiar imagen */
.img-fade-enter-active, .img-fade-leave-active { transition: opacity 0.2s ease; }
.img-fade-enter-from, .img-fade-leave-to { opacity: 0; }
</style>
