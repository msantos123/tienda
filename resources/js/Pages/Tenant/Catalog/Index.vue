<template>
  <!-- SEO: título y meta dinámicos -->
  <Head>
    <title>{{ props.seo?.title || `Catálogo — ${$page.props.tenant?.name || 'Tienda'}` }}</title>
    <meta head-key="description" name="description" :content="props.seo?.description || `Explora nuestro catálogo de ${props.products.total} productos. Pide directo por WhatsApp.`" />
    <meta head-key="og:type" property="og:type" content="website" />
    <meta head-key="og:title" property="og:title" :content="props.seo?.title || `Catálogo — ${$page.props.tenant?.name || 'Tienda'}`" />
    <meta head-key="og:description" property="og:description" :content="props.seo?.description || `Explora nuestro catálogo de ${props.products.total} productos. Pide directo por WhatsApp.`" />
    <meta v-if="props.seo?.url" head-key="og:url" property="og:url" :content="props.seo.url" />
    <meta v-if="props.seo?.image" head-key="og:image" property="og:image" :content="props.seo.image" />
  </Head>

  <div class="min-h-screen bg-slate-950 text-slate-100 pb-24">

    <!-- ── HEADER ── -->
    <header class="sticky top-0 z-50 bg-slate-900/95 backdrop-blur-xl border-b border-slate-800/60">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- Fila 1: Logo + Carrito + Filtros -->
        <div class="h-14 sm:h-16 flex items-center gap-3">
          <div class="flex-1 flex items-center gap-2.5 min-w-0">
            <div v-if="$page.props.tenant?.logo" class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl overflow-hidden shrink-0 shadow-md">
              <img :src="$page.props.tenant.logo" class="w-full h-full object-cover" />
            </div>
            <div v-else class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center shrink-0">
              <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            </div>
            <span class="font-bold text-white text-base sm:text-lg truncate max-w-[160px] sm:max-w-xs flex flex-col leading-tight">
              {{ $page.props.tenant?.name || 'Catálogo' }}
              <span v-if="props.catalogVisits !== undefined" class="text-[10px] font-normal text-slate-400 mt-0.5 flex items-center gap-1">
                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                {{ props.catalogVisits }} visitas
              </span>
            </span>
          </div>

          <!-- Buscador solo en desktop -->
          <div class="hidden md:flex flex-1 max-w-md relative">
            <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/></svg>
            <input v-model="searchInput" @input="debouncedSearch" type="text" placeholder="Buscar producto o SKU..." class="w-full bg-slate-950 border border-slate-800 rounded-xl pl-10 pr-3 py-2 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 transition"/>
          </div>

          <div class="flex items-center gap-2">
            <!-- Carrito -->
            <button @click="isCartOpen = true" class="p-2 text-slate-400 hover:text-white transition bg-slate-800/50 hover:bg-slate-800 rounded-xl relative">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
              <Transition name="bounce">
                <span v-if="totalItemsCount > 0" class="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-rose-500 text-white text-[10px] font-bold flex items-center justify-center">{{ totalItemsCount }}</span>
              </Transition>
            </button>

            <!-- Filtros drawer -->
            <button @click="drawerOpen = true" class="md:hidden flex items-center gap-1.5 px-3 py-2 bg-slate-800 hover:bg-slate-700 rounded-xl text-slate-300 text-sm font-medium relative transition">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-.293.707L13 13.414V19a1 1 0 01-.553.894l-4 2A1 1 0 017 21v-7.586L3.293 6.707A1 1 0 013 6V4z"/></svg>
              Filtros
              <span v-if="extraFiltersCount > 0" class="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-indigo-500 text-white text-[10px] font-bold flex items-center justify-center">{{ extraFiltersCount }}</span>
            </button>
          </div>
        </div>

        <!-- Fila 2 (móvil): Buscador colapsable al hacer scroll -->
        <div
          class="md:hidden overflow-hidden transition-all duration-300 ease-in-out"
          :style="{ maxHeight: hideSearch ? '0px' : '56px', opacity: hideSearch ? '0' : '1', paddingBottom: hideSearch ? '0' : '10px' }"
        >
          <div class="relative">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/></svg>
            <input v-model="searchInput" @input="debouncedSearch" type="text" placeholder="Buscar por nombre o SKU..." class="w-full bg-slate-950 border border-slate-800 rounded-xl pl-9 pr-3 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 transition"/>
          </div>
        </div>

        <!-- Fila 3: Chips de categorías scrolleables -->
        <div class="pb-2.5 -mx-4 px-4">
          <div class="flex gap-2 overflow-x-auto scrollbar-hide pb-1">
            <button
              @click="selectCategory('')"
              :class="['flex-none px-4 py-1.5 rounded-full text-xs font-semibold border transition whitespace-nowrap', !localFilters.category ? 'bg-indigo-600 border-indigo-500 text-white shadow-lg shadow-indigo-600/20' : 'bg-slate-800/80 border-slate-700/80 text-slate-300 hover:border-indigo-600 hover:text-white']"
            >Todos</button>
            <button
              v-for="cat in categories"
              :key="cat.id"
              @click="selectCategory(cat.slug)"
              :class="['flex-none px-4 py-1.5 rounded-full text-xs font-semibold border transition whitespace-nowrap', localFilters.category === cat.slug ? 'bg-indigo-600 border-indigo-500 text-white shadow-lg shadow-indigo-600/20' : 'bg-slate-800/80 border-slate-700/80 text-slate-300 hover:border-indigo-600 hover:text-white']"
            >{{ cat.name }}</button>
          </div>

          <!-- Subcategorías dinámicas de la categoría seleccionada -->
          <div v-if="visibleSubcategories.length > 0" class="flex gap-2 overflow-x-auto scrollbar-hide pt-2">
            <button
              @click="selectSubcategory('')"
              :class="['flex-none px-3.5 py-1 rounded-full text-[11px] font-semibold border transition whitespace-nowrap', !localFilters.subcategory ? 'bg-cyan-600 border-cyan-500 text-white shadow' : 'bg-slate-900 border-slate-700/80 text-slate-300 hover:border-cyan-500 hover:text-white']"
            >Todas</button>
            <button
              v-for="sub in visibleSubcategories"
              :key="sub.id"
              @click="selectSubcategory(sub.slug)"
              :class="['flex-none px-3.5 py-1 rounded-full text-[11px] font-semibold border transition whitespace-nowrap', localFilters.subcategory === sub.slug ? 'bg-cyan-600 border-cyan-500 text-white shadow' : 'bg-slate-900 border-slate-700/80 text-slate-300 hover:border-cyan-500 hover:text-white']"
            >{{ sub.name }}</button>
          </div>
        </div>
      </div>
    </header>

    <!-- ── DRAWER FILTROS AVANZADOS ── -->
    <Transition name="fade">
      <div v-if="drawerOpen" class="fixed inset-0 z-[60] bg-black/60 backdrop-blur-sm md:hidden" @click="drawerOpen = false"/>
    </Transition>
    <Transition name="slide-up">
      <div v-if="drawerOpen" class="fixed bottom-0 left-0 right-0 z-[70] bg-slate-900 border-t border-slate-800 rounded-t-3xl p-6 md:hidden max-h-[80vh] overflow-y-auto">
        <div class="w-12 h-1.5 bg-slate-800 rounded-full mx-auto mb-5"></div>
        <div class="flex items-center justify-between mb-6">
          <h3 class="text-white font-bold text-lg">Filtros Avanzados</h3>
          <button @click="drawerOpen = false" class="text-slate-400 hover:text-white transition">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
          </button>
        </div>
        <div class="mb-6">
          <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-3">Rango de Precio (Bs.)</p>
          <div class="flex items-center gap-2">
            <input v-model="localFilters.min_price" type="number" placeholder="Mín" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2.5 text-sm text-white focus:outline-none focus:border-indigo-500 transition"/>
            <span class="text-slate-600 shrink-0">—</span>
            <input v-model="localFilters.max_price" type="number" placeholder="Máx" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2.5 text-sm text-white focus:outline-none focus:border-indigo-500 transition"/>
          </div>
        </div>
        <div class="mb-6">
          <label class="flex items-center gap-3 cursor-pointer">
            <div @click="localFilters.in_stock = !localFilters.in_stock" :class="['w-11 h-6 rounded-full transition relative shrink-0', localFilters.in_stock ? 'bg-indigo-600' : 'bg-slate-700']">
              <span :class="['absolute top-1 left-1 w-4 h-4 bg-white rounded-full transition-transform', localFilters.in_stock ? 'translate-x-5' : 'translate-x-0']"/>
            </div>
            <span class="text-sm text-slate-300 font-medium">Solo productos disponibles</span>
          </label>
        </div>
        <div class="flex gap-3">
          <button @click="clearAdvancedFilters" class="flex-1 py-3 bg-slate-800 hover:bg-slate-700 text-slate-300 font-semibold rounded-2xl transition text-sm">Limpiar</button>
          <button @click="applyFilters(localFilters); drawerOpen = false" class="flex-1 py-3 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-2xl transition text-sm">
            Ver {{ props.products.total }} resultado(s)
          </button>
        </div>
      </div>
    </Transition>

    <!-- ── LAYOUT PRINCIPAL ── -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-5">
      <div class="flex gap-6 lg:gap-8">

        <!-- Sidebar filtros desktop -->
        <aside class="hidden md:block w-64 shrink-0">
          <div class="bg-slate-900/50 border border-slate-800/60 rounded-2xl p-5 sticky top-[152px] space-y-6">
            <div class="flex items-center justify-between">
              <h3 class="text-white font-semibold text-sm">Filtros</h3>
              <button v-if="activeFiltersCount > 0" @click="clearFilters" class="text-xs text-indigo-400 hover:text-indigo-300 transition">Limpiar todo</button>
            </div>

            <!-- Categorías en sidebar (desktop) -->
            <div v-if="categories.length > 0">
              <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2.5">Categorías</p>
              <div class="space-y-1 max-h-56 overflow-y-auto pr-1">
                <button
                  @click="selectCategory('')"
                  :class="['w-full text-left px-3 py-1.5 rounded-lg text-xs font-semibold transition', !localFilters.category ? 'bg-indigo-600/20 text-indigo-300 border border-indigo-500/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60']"
                >Todas</button>
                <button
                  v-for="cat in categories"
                  :key="`side-${cat.id}`"
                  @click="selectCategory(cat.slug)"
                  :class="['w-full text-left px-3 py-1.5 rounded-lg text-xs font-semibold transition truncate', localFilters.category === cat.slug ? 'bg-indigo-600/20 text-indigo-300 border border-indigo-500/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60']"
                >{{ cat.name }}</button>
              </div>
            </div>

            <!-- Subcategorías en sidebar (desktop) -->
            <div v-if="visibleSubcategories.length > 0">
              <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2.5">Subcategorías</p>
              <div class="space-y-1 max-h-48 overflow-y-auto pr-1">
                <button
                  @click="selectSubcategory('')"
                  :class="['w-full text-left px-3 py-1.5 rounded-lg text-xs font-semibold transition', !localFilters.subcategory ? 'bg-cyan-600/20 text-cyan-300 border border-cyan-500/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60']"
                >Todas</button>
                <button
                  v-for="sub in visibleSubcategories"
                  :key="`sidesub-${sub.id}`"
                  @click="selectSubcategory(sub.slug)"
                  :class="['w-full text-left px-3 py-1.5 rounded-lg text-xs font-semibold transition truncate', localFilters.subcategory === sub.slug ? 'bg-cyan-600/20 text-cyan-300 border border-cyan-500/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60']"
                >{{ sub.name }}</button>
              </div>
            </div>

            <div>
              <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-3">Precio (Bs.)</p>
              <div class="flex items-center gap-2">
                <input v-model="localFilters.min_price" @change="applyFilters(localFilters)" type="number" placeholder="Mín" class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-indigo-500 transition"/>
                <span class="text-slate-600">—</span>
                <input v-model="localFilters.max_price" @change="applyFilters(localFilters)" type="number" placeholder="Máx" class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-indigo-500 transition"/>
              </div>
            </div>
            <label class="flex items-center gap-3 cursor-pointer">
              <div @click="localFilters.in_stock = !localFilters.in_stock; applyFilters(localFilters)" :class="['w-10 h-6 rounded-full transition relative shrink-0', localFilters.in_stock ? 'bg-indigo-600' : 'bg-slate-700']">
                <span :class="['absolute top-1 left-1 w-4 h-4 bg-white rounded-full transition-transform', localFilters.in_stock ? 'translate-x-4' : 'translate-x-0']"/>
              </div>
              <span class="text-sm text-slate-300">Solo disponibles</span>
            </label>
          </div>
        </aside>

        <!-- Contenido principal -->
        <main class="flex-1 min-w-0">

          <!-- Banner de campaña / filtro activo -->
          <div v-if="activeCategoryObj || activeSubcategoryObj" class="mb-4 bg-gradient-to-r from-indigo-950/60 via-slate-900 to-slate-900 border border-indigo-500/20 rounded-2xl px-4 py-3 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2 min-w-0 flex-wrap">
              <span class="text-xs font-semibold text-slate-400">Mostrando:</span>
              <span v-if="activeCategoryObj" class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-600/20 text-indigo-300 border border-indigo-500/30">
                {{ activeCategoryObj.name }}
              </span>
              <span v-if="activeCategoryObj && activeSubcategoryObj" class="text-slate-600 text-xs">›</span>
              <span v-if="activeSubcategoryObj" class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-cyan-600/20 text-cyan-300 border border-cyan-500/30">
                {{ activeSubcategoryObj.name }}
              </span>
            </div>
            <button @click="clearFilters" class="text-xs font-semibold text-slate-400 hover:text-white transition shrink-0">
              Ver todo
            </button>
          </div>

          <!-- Barra info + ordenamiento -->
          <div class="flex items-center justify-between mb-4 gap-3">
            <p class="text-sm text-slate-400 shrink-0">
              <span class="text-white font-semibold">{{ props.products.total }}</span> productos
            </p>
            <div class="relative">
              <select
                v-model="localFilters.sort"
                @change="applyFilters(localFilters)"
                class="appearance-none bg-slate-900 border border-slate-800 text-slate-300 text-xs font-semibold rounded-xl pl-3 pr-8 py-2 focus:outline-none focus:border-indigo-500 transition cursor-pointer hover:border-slate-700"
              >
                <option value="newest">Más reciente</option>
                <option value="price_asc">Precio: menor a mayor</option>
                <option value="price_desc">Precio: mayor a menor</option>
                <option value="on_sale">Ofertas primero</option>
              </select>
              <svg class="absolute right-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-slate-500 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4 4 4-4"/></svg>
            </div>
          </div>

          <!-- ── SKELETON LOADER (mientras navega Inertia) ── -->
          <div v-if="isNavigating" class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-4">
            <div v-for="i in 6" :key="i" class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden animate-pulse">
              <div class="aspect-square bg-slate-800"></div>
              <div class="p-3 space-y-2">
                <div class="h-2.5 bg-slate-800 rounded-full w-2/5"></div>
                <div class="h-4 bg-slate-800 rounded-full w-4/5"></div>
                <div class="h-4 bg-slate-800 rounded-full w-3/5"></div>
                <div class="h-8 bg-slate-800 rounded-xl mt-3"></div>
              </div>
            </div>
          </div>

          <!-- ── GRID DE PRODUCTOS (2 cols móvil, 3 cols tablet/laptop, 4 cols desktop) ── -->
          <div v-else-if="allProducts.length > 0" class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-4">
            <div
              v-for="product in allProducts"
              :key="product.id"
              class="group bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden hover:border-indigo-700/60 transition-all hover:-translate-y-0.5 hover:shadow-xl hover:shadow-indigo-900/20 flex flex-col relative"
            >
              <!-- Imagen -->
              <a :href="productUrl(product.slug)" class="block aspect-square bg-slate-800 relative overflow-hidden">
                <img v-if="product.images && product.images.length > 0" :src="product.image_urls?.[0] || `/storage/${product.images[0]}`" :alt="product.name" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"/>
                <div v-else class="w-full h-full flex items-center justify-center">
                  <svg class="w-10 h-10 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </div>
                <div v-if="product.stock === 0" class="absolute inset-0 bg-black/65 backdrop-blur-[1px] flex items-center justify-center z-10">
                  <span class="px-3 py-1 bg-slate-900/95 text-rose-400 text-xs font-bold rounded-full border border-rose-800/80 shadow">Agotado</span>
                </div>
                <div v-if="product.stock > 0 && product.sale_price && product.show_price" class="absolute top-2 left-2 px-2 py-0.5 bg-rose-500 text-white text-[10px] font-extrabold rounded-full shadow">
                  {{ discountPercent(product) > 0 ? `-${discountPercent(product)}%` : 'OFERTA' }}
                </div>
                <div v-if="product.stock > 0 && product.video_url" class="absolute bottom-2 left-2 px-2 py-0.5 bg-black/70 backdrop-blur-sm border border-pink-500/40 text-pink-300 text-[10px] font-bold rounded-full flex items-center gap-1 shadow">
                  <svg class="w-2.5 h-2.5 text-pink-400" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                  Video
                </div>
                
                <!-- Insignias de Vistas y Me gusta -->
                <div class="absolute top-2 right-2 flex flex-col gap-1.5 items-end z-20">
                  <div v-if="product.views > 0" class="px-1.5 py-0.5 bg-black/55 backdrop-blur-sm text-white text-[10px] font-semibold rounded-md flex items-center gap-1 shadow">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    {{ product.views }}
                  </div>
                  <button 
                    @click.prevent="toggleLike(product)"
                    class="h-7 px-2 bg-black/55 hover:bg-black/75 backdrop-blur-sm rounded-full flex items-center justify-center gap-1 transition shadow"
                    :class="{'text-rose-500': isLiked(product.id), 'text-white': !isLiked(product.id)}"
                    title="Me gusta"
                  >
                    <svg class="w-3.5 h-3.5 shrink-0" :fill="isLiked(product.id) ? 'currentColor' : 'none'" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                    <span v-if="product.likes > 0" class="text-[10px] font-bold">{{ product.likes }}</span>
                  </button>
                </div>
              </a>

              <!-- Info -->
              <div class="p-3 flex-1 flex flex-col">
                <a :href="productUrl(product.slug)" class="block flex-1">
                  <p class="text-[10px] font-medium text-indigo-400 uppercase tracking-wider truncate">
                    {{ product.category?.name }}<span v-if="product.subcategory" class="text-cyan-400"> · {{ product.subcategory.name }}</span>
                  </p>
                  <h3 class="text-white font-semibold text-sm leading-tight mt-0.5 line-clamp-2">{{ product.name }}</h3>
                  <div class="mt-2 flex items-baseline gap-2">
                    <template v-if="product.show_price">
                      <span class="text-white font-bold">Bs. {{ Number(product.sale_price || product.price).toFixed(2) }}</span>
                      <span v-if="product.sale_price" class="text-slate-500 text-xs line-through">Bs. {{ Number(product.price).toFixed(2) }}</span>
                    </template>
                    <template v-else>
                      <span class="text-xs font-bold text-indigo-400 uppercase tracking-wider">A Cotizar</span>
                    </template>
                  </div>
                </a>

                <!-- Acciones: Preguntar por WhatsApp + Botón solo ícono de carrito -->
                <div v-if="product.stock > 0" class="mt-3 flex items-center gap-2">
                  <a
                    v-if="adminPhone"
                    :href="productWhatsAppUrl(product)"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="flex-1 h-9 px-2.5 bg-emerald-600 hover:bg-emerald-500 active:scale-[0.98] text-white text-xs font-bold rounded-xl transition-all flex items-center justify-center gap-1.5 shadow-sm shadow-emerald-950/30 min-w-0"
                  >
                    <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                    <span class="truncate">Preguntar</span>
                  </a>

                  <a
                    v-if="requiresOptions(product)"
                    :href="productUrl(product.slug)"
                    class="h-9 flex items-center justify-center rounded-xl transition-all bg-slate-800 hover:bg-indigo-600 text-slate-200 hover:text-white border border-slate-700/80 shrink-0"
                    :class="adminPhone ? 'w-10' : 'flex-1'"
                    title="Elegir opciones y añadir al carrito"
                    aria-label="Elegir opciones y añadir al carrito"
                  >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                  </a>
                  <button
                    v-else
                    type="button"
                    @click="handleAddToCart(product)"
                    class="h-9 flex items-center justify-center rounded-xl transition-all shrink-0 border"
                    :class="[
                      adminPhone ? 'w-10' : 'flex-1',
                      addedProductIds.has(product.id)
                        ? 'bg-emerald-600 border-emerald-500 text-white'
                        : 'bg-slate-800 hover:bg-indigo-600 border-slate-700/80 text-slate-200 hover:text-white'
                    ]"
                    title="Añadir al carrito"
                    aria-label="Añadir al carrito"
                  >
                    <svg v-if="!addedProductIds.has(product.id)" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                  </button>
                </div>

                <!-- Agotado: consultar vía WhatsApp -->
                <div v-else class="mt-3 w-full text-xs font-bold rounded-xl overflow-hidden">
                  <a
                    v-if="adminPhone"
                    :href="`https://wa.me/${adminPhone.replace(/\D/g, '')}?text=${encodeURIComponent('Hola! Me interesa el producto *' + product.name + '* pero aparece agotado. ¿Cuándo estará disponible?')}`"
                    target="_blank"
                    class="flex items-center justify-center gap-1.5 py-2 bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-emerald-400 transition w-full"
                  >
                    <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                    Consultar
                  </a>
                  <div v-else class="py-2 bg-slate-800/40 text-slate-500 text-center">Agotado</div>
                </div>
              </div>
            </div>
          </div>

          <!-- Estado vacío -->
          <div v-else class="text-center py-20 bg-slate-900/40 rounded-2xl border border-slate-800">
            <svg class="w-16 h-16 mx-auto text-slate-700 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/></svg>
            <p class="text-slate-400 font-medium">No se encontraron productos</p>
            <p class="text-slate-500 text-sm mt-1">Intenta con otros filtros</p>
            <button @click="clearFilters" class="mt-4 px-5 py-2 bg-indigo-600/20 text-indigo-400 rounded-full text-sm font-medium hover:bg-indigo-600/30 transition">Limpiar filtros</button>
          </div>

          <!-- ── BOTÓN "CARGAR MÁS" (reemplaza paginación) ── -->
          <div v-if="displayedPage < displayedLastPage" class="flex justify-center mt-8">
            <button
              @click="loadMore"
              :disabled="isLoadingMore"
              class="flex items-center gap-2.5 px-8 py-3.5 bg-slate-900 hover:bg-slate-800 border border-slate-800 hover:border-indigo-700/60 text-slate-300 hover:text-white font-semibold rounded-2xl transition-all text-sm disabled:opacity-50 disabled:pointer-events-none"
            >
              <svg v-if="isLoadingMore" class="animate-spin w-4 h-4 text-indigo-400" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"/>
              </svg>
              <svg v-else class="w-4 h-4 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
              {{ isLoadingMore ? 'Cargando...' : 'Cargar más productos' }}
            </button>
          </div>
          <!-- Indicador de cuántos se muestran -->
          <p v-if="allProducts.length > 0 && displayedLastPage > 1" class="text-center text-xs text-slate-600 mt-3">
            Mostrando {{ allProducts.length }} de {{ props.products.total }} productos
          </p>
        </main>
      </div>
    </div>

    <!-- ── BOTÓN FLOTANTE WHATSAPP ── -->
    <Transition name="float-in">
      <a
        v-if="adminPhone && !isCartOpen"
        :href="`https://wa.me/${adminPhone.replace(/\D/g, '')}?text=${encodeURIComponent('Hola! Me gustaría obtener más información sobre sus productos.')}`"
        target="_blank"
        class="fixed bottom-6 right-4 sm:right-6 z-30 w-14 h-14 bg-emerald-600 hover:bg-emerald-500 rounded-full flex items-center justify-center shadow-xl shadow-emerald-900/50 transition-all hover:scale-110 active:scale-95"
        title="Escribir por WhatsApp"
      >
        <svg class="w-7 h-7 text-white" fill="currentColor" viewBox="0 0 24 24">
          <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
        </svg>
      </a>
    </Transition>
  </div>

  <CartDrawer :adminPhone="adminPhone" />
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { router, Head, usePage } from '@inertiajs/vue3'
import axios from 'axios'
import CartDrawer from '../../../Components/Tenant/CartDrawer.vue'
import { useCart } from '../../../composables/useCart'

const props = defineProps({
  products: Object,
  categories: Array,
  subcategories: { type: Array, default: () => [] },
  requiredOptionCategoryIds: { type: Array, default: () => [] },
  priceRange: Object,
  filters: Object,
  adminPhone: String,
  catalogVisits: Number,
  seo: Object,
})

const activeCategoryObj = computed(() => {
  if (!props.filters?.category) return null
  return props.categories.find(c => c.slug === props.filters.category) || null
})

const activeSubcategoryObj = computed(() => {
  if (!props.filters?.subcategory) return null
  return props.subcategories.find(s =>
    s.slug === props.filters.subcategory &&
    (!activeCategoryObj.value || s.category_id === activeCategoryObj.value.id)
  ) || null
})

const discountPercent = (product) => {
  const price = Number(product.price || 0)
  const sale = Number(product.sale_price || 0)
  if (!price || !sale || sale >= price) return 0
  return Math.round(((price - sale) / price) * 100)
}

const requiresOptions = (product) => {
  return props.requiredOptionCategoryIds.includes(Number(product.category_id))
}

const productWhatsAppUrl = (product) => {
  if (!props.adminPhone) return '#'
  const phone = props.adminPhone.replace(/\D/g, '')
  const priceText = product.show_price
    ? ` (Bs. ${Number(product.sale_price || product.price).toFixed(2)})`
    : ''
  const link = typeof window !== 'undefined'
    ? new URL(productUrl(product.slug), window.location.origin).href
    : productUrl(product.slug)
  const msg = `Hola! Me interesa el producto *${product.name}*${priceText}.\n🔗 ${link}\n¿Me brindas más información?`
  return `https://wa.me/${phone}?text=${encodeURIComponent(msg)}`
}

const { addToCart, isCartOpen, totalItemsCount } = useCart()

// ── Estado de UI ────────────────────────────────────────────────────────────────
const drawerOpen   = ref(false)
const searchInput  = ref(props.filters.q || '')
const localFilters = ref({
  category:    props.filters.category    || '',
  subcategory: props.filters.subcategory || '',
  min_price:   props.filters.min_price   || '',
  max_price:   props.filters.max_price   || '',
  in_stock:    props.filters.in_stock    || false,
  sort:        props.filters.sort        || 'newest',
})

const visibleSubcategories = computed(() => {
  if (!props.subcategories || props.subcategories.length === 0) return []
  if (localFilters.value.category) {
    const cat = props.categories.find(c => c.slug === localFilters.value.category)
    return cat ? props.subcategories.filter(s => s.category_id === cat.id) : []
  }
  if (localFilters.value.subcategory) {
    return props.subcategories
  }
  return []
})

// ── Acumulación de productos para "Cargar más" ─────────────────────────────────
const allProducts       = ref([...props.products.data])
const displayedPage     = ref(props.products.current_page)
const displayedLastPage = ref(props.products.last_page)
const isLoadingMore     = ref(false)
const isAppendingPage   = ref(false)

// Cuando Inertia actualiza los props (filtros o load more), sincronizar
watch(() => props.products, (newProducts) => {
  if (isAppendingPage.value) {
    // "Cargar más": agregar al final
    allProducts.value = [...allProducts.value, ...newProducts.data]
    isAppendingPage.value = false
  } else {
    // Cambio de filtros: reemplazar todo
    allProducts.value = [...newProducts.data]
  }
  displayedPage.value     = newProducts.current_page
  displayedLastPage.value = newProducts.last_page
  isLoadingMore.value     = false
}, { deep: true })

const buildParams = () => {
  const params = {}
  if (searchInput.value)             params.q           = searchInput.value
  if (localFilters.value.category)    params.category    = localFilters.value.category
  if (localFilters.value.subcategory) params.subcategory = localFilters.value.subcategory
  if (localFilters.value.min_price)   params.min_price   = localFilters.value.min_price
  if (localFilters.value.max_price)   params.max_price   = localFilters.value.max_price
  if (localFilters.value.in_stock)    params.in_stock    = '1'
  if (localFilters.value.sort && localFilters.value.sort !== 'newest') params.sort = localFilters.value.sort
  return params
}

const loadMore = () => {
  if (displayedPage.value >= displayedLastPage.value || isLoadingMore.value) return
  isLoadingMore.value   = true
  isAppendingPage.value = true
  router.get(window.location.pathname, { ...buildParams(), page: displayedPage.value + 1 }, {
    preserveState:  true,
    preserveScroll: true,
    only: ['products'],
    replace: true,
  })
}

// ── Feedback visual al añadir al carrito ───────────────────────────────────────
const addedProductIds = ref(new Set())

const handleAddToCart = (product) => {
  addToCart(product, 1, {})
  addedProductIds.value.add(product.id)
  setTimeout(() => {
    addedProductIds.value.delete(product.id)
    addedProductIds.value = new Set(addedProductIds.value)
  }, 1500)
}

// ── Contadores de filtros ───────────────────────────────────────────────────────
const extraFiltersCount = computed(() => {
  let count = 0
  if (localFilters.value.min_price) count++
  if (localFilters.value.max_price) count++
  if (localFilters.value.in_stock)  count++
  return count
})

const activeFiltersCount = computed(() => {
  let count = extraFiltersCount.value
  if (props.filters.q)           count++
  if (props.filters.category)    count++
  if (props.filters.subcategory) count++
  return count
})

// ── Navegación Inertia ──────────────────────────────────────────────────────────
const applyFilters = (newFilters) => {
  // Al cambiar filtros, resetear acumulación
  isAppendingPage.value = false
  allProducts.value     = []

  router.get(window.location.pathname, buildParams(), {
    preserveScroll: false,
    replace: true,
  })
}

const selectCategory = (slug) => {
  localFilters.value.category = slug
  localFilters.value.subcategory = ''
  applyFilters(localFilters.value)
}

const selectSubcategory = (slug) => {
  localFilters.value.subcategory = slug
  applyFilters(localFilters.value)
}

const clearAdvancedFilters = () => {
  localFilters.value.min_price = ''
  localFilters.value.max_price = ''
  localFilters.value.in_stock  = false
}

const clearFilters = () => {
  searchInput.value = ''
  localFilters.value = { category: '', subcategory: '', min_price: '', max_price: '', in_stock: false, sort: 'newest' }
  isAppendingPage.value = false
  router.get(window.location.pathname, {}, { replace: true })
}

let searchTimeout = null
const debouncedSearch = () => {
  clearTimeout(searchTimeout)
  searchTimeout = setTimeout(() => applyFilters(localFilters.value), 400)
}

const productUrl = (slug) => route('tenant.catalog.show', { slug })

// ── Skeleton loader (detectar navegación Inertia) ─────────────────────────────
const isNavigating = ref(false)

// ── Buscador colapsable al hacer scroll ───────────────────────────────────────
const hideSearch = ref(false)
let lastScrollY = 0

const handleScroll = () => {
  const currentY = window.scrollY
  hideSearch.value = currentY > lastScrollY && currentY > 80
  lastScrollY = currentY
}

// ── Lógica de Me Gusta (Likes) ────────────────────────────────────────────────
const page = usePage()
const likesStorageKey = computed(() => {
  const tid = page.props?.tenant?.id || window.Laravel?.tenant || 'default'
  return `tenant_liked_products_${tid}`
})
const likedProducts = ref(new Set())

const loadLikedProducts = () => {
  try {
    const stored = localStorage.getItem(likesStorageKey.value)
    if (stored) {
      likedProducts.value = new Set(JSON.parse(stored))
    }
  } catch (e) {
    console.error('Error loading likes', e)
  }
}

const saveLikedProducts = () => {
  localStorage.setItem(likesStorageKey.value, JSON.stringify([...likedProducts.value]))
}

const isLiked = (id) => likedProducts.value.has(id)

const toggleLike = async (product) => {
  const isCurrentlyLiked = isLiked(product.id)
  const action = isCurrentlyLiked ? 'unlike' : 'like'
  
  // Optimistic update
  if (isCurrentlyLiked) {
    likedProducts.value.delete(product.id)
    if (product.likes > 0) product.likes--
  } else {
    likedProducts.value.add(product.id)
    product.likes++
  }
  
  likedProducts.value = new Set(likedProducts.value) // force reactivity
  saveLikedProducts()
  
  try {
    const res = await axios.post(route('tenant.catalog.toggle-like', { id: product.id }), { action })
    // Sincronizar el conteo y estado real del servidor
    product.likes = res.data.likes
    if (typeof res.data.liked === 'boolean') {
      if (res.data.liked) likedProducts.value.add(product.id)
      else likedProducts.value.delete(product.id)
      likedProducts.value = new Set(likedProducts.value)
      saveLikedProducts()
    }
  } catch (e) {
    console.error('Error toggling like:', e)
    // Rollback en caso de error
    if (isCurrentlyLiked) {
      likedProducts.value.add(product.id)
      product.likes++
    } else {
      likedProducts.value.delete(product.id)
      if (product.likes > 0) product.likes--
    }
    likedProducts.value = new Set(likedProducts.value)
    saveLikedProducts()
  }
}

onMounted(() => {
  window.addEventListener('scroll', handleScroll, { passive: true })
  loadLikedProducts()
  // Detectar navegaciones Inertia para mostrar skeleton
  router.on('start', (event) => {
    // Solo mostrar skeleton en navegaciones de filtro (no en "cargar más")
    if (!isAppendingPage.value) isNavigating.value = true
  })
  router.on('finish', () => { isNavigating.value = false })
})
onUnmounted(() => window.removeEventListener('scroll', handleScroll))
</script>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.25s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }

.slide-up-enter-active, .slide-up-leave-active { transition: transform 0.3s cubic-bezier(0.32,0.72,0,1); }
.slide-up-enter-from, .slide-up-leave-to { transform: translateY(100%); }

.bounce-enter-active { animation: pop 0.3s cubic-bezier(0.36,0.07,0.19,0.97); }
@keyframes pop { 0% { transform: scale(0); } 70% { transform: scale(1.2); } 100% { transform: scale(1); } }

.float-in-enter-active { transition: transform 0.4s cubic-bezier(0.34,1.56,0.64,1), opacity 0.3s ease; }
.float-in-leave-active { transition: transform 0.2s ease, opacity 0.2s ease; }
.float-in-enter-from, .float-in-leave-to { transform: scale(0) translateY(20px); opacity: 0; }

/* Ocultar scrollbar */
.scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }
.scrollbar-hide::-webkit-scrollbar { display: none; }
</style>
