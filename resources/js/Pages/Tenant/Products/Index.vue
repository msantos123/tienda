<template>
  <div class="min-h-screen bg-slate-950 pb-24">
    <!-- Navbar / Header -->
    <header class="bg-slate-900/90 backdrop-blur-md border-b border-slate-800 sticky top-0 z-50">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
        <div class="flex items-center gap-3 min-w-0">
          <Link :href="route('tenant.dashboard')" class="text-indigo-400 hover:text-indigo-300 transition flex items-center gap-1 p-2 -ml-2 rounded-xl hover:bg-slate-800/60">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            <span class="hidden sm:inline text-xs font-semibold">Dashboard</span>
          </Link>
          <div class="h-4 w-px bg-slate-800 hidden sm:block"></div>
          <h1 class="text-white font-bold text-lg truncate">Productos</h1>
          <span class="hidden sm:inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-500/10 text-indigo-400 border border-indigo-500/20">
            {{ products.total }} total
          </span>
        </div>

        <Link
          :href="route('tenant.products.create')"
          class="inline-flex items-center gap-2 px-3.5 sm:px-4 py-2 bg-indigo-600 hover:bg-indigo-500 active:scale-95 text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-600/25 transition shrink-0"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
          <span class="hidden sm:inline">Nuevo Producto</span>
        </Link>
      </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
      <!-- Mensajes de estado -->
      <div v-if="$page.props.flash?.success" class="p-4 bg-emerald-950/50 border border-emerald-500/30 text-emerald-300 rounded-2xl flex items-center gap-3 text-sm">
        <svg class="w-5 h-5 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        {{ $page.props.flash.success }}
      </div>

      <!-- Barra de búsqueda y filtros (adaptativa móvil / desktop) -->
      <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-3 sm:p-4 flex flex-col md:flex-row gap-3">
        <div class="relative flex-1">
          <svg class="w-4 h-4 text-slate-500 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
          <input
            v-model="search"
            @input="debouncedFilter"
            type="text"
            placeholder="Buscar por nombre o SKU..."
            class="w-full bg-slate-950 border border-slate-800 rounded-xl pl-10 pr-4 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 transition"
          />
        </div>

        <div class="grid grid-cols-2 sm:flex gap-2.5 shrink-0">
          <select
            v-model="categoryId"
            @change="applyFilters"
            class="bg-slate-950 border border-slate-800 rounded-xl px-3 py-2.5 text-sm text-slate-200 focus:outline-none focus:border-indigo-500 transition min-w-0 sm:w-48"
          >
            <option value="">Todas las categorías</option>
            <option v-for="cat in categories" :key="cat.id" :value="String(cat.id)">{{ cat.name }}</option>
          </select>

          <select
            v-model="statusFilter"
            @change="applyFilters"
            class="bg-slate-950 border border-slate-800 rounded-xl px-3 py-2.5 text-sm text-slate-200 focus:outline-none focus:border-indigo-500 transition min-w-0 sm:w-36"
          >
            <option value="">Todos</option>
            <option value="active">Activos</option>
            <option value="inactive">Inactivos</option>
          </select>

          <button
            v-if="hasActiveFilters"
            type="button"
            @click="clearFilters"
            class="col-span-2 sm:col-span-1 px-3 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl transition"
          >
            Limpiar
          </button>
        </div>
      </div>

      <!-- Estado vacío -->
      <div v-if="products.data.length === 0" class="text-center py-14 bg-slate-900/60 rounded-3xl border border-slate-800">
        <svg class="w-16 h-16 mx-auto text-slate-700 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
        <p class="text-slate-400 font-medium">{{ hasActiveFilters ? 'No hay productos con esos filtros.' : 'No hay productos registrados.' }}</p>
        <button v-if="hasActiveFilters" @click="clearFilters" class="mt-4 inline-block bg-slate-800 hover:bg-slate-700 text-indigo-400 px-6 py-2 rounded-full font-bold text-sm transition">Ver todos</button>
        <Link v-else :href="route('tenant.products.create')" class="mt-4 inline-block bg-indigo-600/20 text-indigo-400 px-6 py-2 rounded-full font-bold text-sm">Crear tu primer producto</Link>
      </div>

      <!-- Grilla responsiva: 1 col móvil, 2 cols tablet, 3 cols desktop -->
      <div v-else>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
          <div
            v-for="product in products.data"
            :key="product.id"
            class="bg-slate-900/90 border border-slate-800 hover:border-slate-700 rounded-3xl p-4 flex flex-col justify-between gap-3.5 transition shadow-lg"
          >
            <div class="flex gap-3.5">
              <!-- Miniatura -->
              <div class="w-24 h-24 rounded-2xl bg-slate-800 shrink-0 overflow-hidden border border-slate-700/80 relative flex items-center justify-center">
                <img v-if="product.images && product.images.length > 0" :src="product.image_urls?.[0] || `/storage/${product.images[0]}`" class="w-full h-full object-cover" :alt="product.name">
                <svg v-else class="w-8 h-8 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <span v-if="product.video_url" class="absolute bottom-1 left-1 px-1.5 py-0.5 bg-black/75 text-pink-300 text-[9px] font-bold rounded-md">▶ Video</span>
              </div>

              <!-- Datos -->
              <div class="flex-1 min-w-0 flex flex-col justify-between">
                <div>
                  <div class="flex items-start justify-between gap-2">
                    <h3 class="text-white font-bold text-sm leading-snug line-clamp-2">{{ product.name }}</h3>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold tracking-wide uppercase shrink-0" :class="product.status ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/20' : 'bg-rose-500/15 text-rose-400 border border-rose-500/20'">
                      {{ product.status ? 'Activo' : 'Inactivo' }}
                    </span>
                  </div>
                  <p class="text-slate-400 text-xs mt-1 truncate">
                    {{ product.category?.name }}<span v-if="product.subcategory"> · <span class="text-cyan-400">{{ product.subcategory.name }}</span></span>
                  </p>
                  <p class="text-slate-500 text-[11px] font-mono truncate mt-0.5">{{ product.sku }}</p>
                </div>

                <div class="flex items-center justify-between mt-2 pt-1">
                  <div class="flex items-baseline gap-1.5">
                    <span class="text-indigo-400 font-extrabold text-sm">Bs. {{ Number(product.sale_price || product.price).toFixed(2) }}</span>
                    <span v-if="product.sale_price" class="text-slate-600 text-[11px] line-through">Bs. {{ Number(product.price).toFixed(2) }}</span>
                  </div>
                  <span class="text-xs font-semibold px-2 py-0.5 rounded-lg" :class="product.stock > 0 ? 'bg-slate-800 text-slate-300' : 'bg-rose-950/60 text-rose-400'">
                    Stock: {{ product.stock }}
                  </span>
                </div>
              </div>
            </div>

            <!-- Métricas rápidas + Acciones -->
            <div class="flex items-center justify-between text-[11px] text-slate-400 px-1">
              <div class="flex items-center gap-3">
                <span>👁️ {{ product.views || 0 }}</span>
                <span>❤️ {{ product.likes || 0 }}</span>
                <span>🛍️ {{ product.sales_count || 0 }}</span>
              </div>
              <div class="flex items-center gap-1.5">
                <Link :href="route('tenant.products.edit', product.id)" class="px-2.5 py-1.5 bg-slate-800 hover:bg-slate-700 rounded-xl text-slate-200 hover:text-white font-semibold transition flex items-center gap-1">
                  <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                  Editar
                </Link>
                <button @click="deleteProduct(product.id)" class="p-1.5 bg-rose-500/10 rounded-xl text-rose-400 hover:text-rose-300 hover:bg-rose-500/20 transition" title="Eliminar">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </button>
              </div>
            </div>

            <!-- Link directo del producto copiable -->
            <div class="bg-slate-950/80 border border-slate-800/80 rounded-2xl p-2 flex items-center gap-2">
              <input
                type="text"
                readonly
                :value="productPublicUrl(product)"
                @click="$event.target.select()"
                class="flex-1 min-w-0 bg-transparent text-[11px] text-slate-300 font-mono focus:outline-none truncate"
              />
              <button
                type="button"
                @click="copyLink(product.id, productPublicUrl(product))"
                class="px-2.5 py-1.5 rounded-xl text-[11px] font-bold transition shrink-0"
                :class="copiedId === product.id
                  ? 'bg-emerald-600 text-white'
                  : 'bg-indigo-600/20 hover:bg-indigo-600 text-indigo-300 hover:text-white border border-indigo-500/30'"
              >
                {{ copiedId === product.id ? '¡Copiado!' : 'Copiar' }}
              </button>
              <a
                :href="productPublicUrl(product)"
                target="_blank"
                class="p-1.5 bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white rounded-xl transition shrink-0"
                title="Abrir producto"
              >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
              </a>
            </div>
          </div>
        </div>

        <!-- Paginación -->
        <div class="flex justify-between items-center mt-8 p-4 bg-slate-900/40 border border-slate-800/60 rounded-2xl">
          <Link v-if="products.prev_page_url" :href="products.prev_page_url" class="text-indigo-400 hover:text-indigo-300 font-bold text-sm transition">← Anterior</Link>
          <span v-else class="text-slate-600 text-sm">← Anterior</span>
          <span class="text-slate-400 text-xs sm:text-sm text-center">Página {{ products.current_page }} de {{ products.last_page }}</span>
          <Link v-if="products.next_page_url" :href="products.next_page_url" class="text-indigo-400 hover:text-indigo-300 font-bold text-sm transition">Siguiente →</Link>
          <span v-else class="text-slate-600 text-sm">Siguiente →</span>
        </div>
      </div>
    </main>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'

const props = defineProps({
  products: {
    type: Object,
    required: true
  },
  categories: {
    type: Array,
    default: () => []
  },
  filters: {
    type: Object,
    default: () => ({})
  }
})

const page = usePage()
const copiedId = ref(null)

const search = ref(props.filters.q || '')
const categoryId = ref(props.filters.category_id ? String(props.filters.category_id) : '')
const statusFilter = ref(props.filters.status || '')

const hasActiveFilters = computed(() => Boolean(search.value || categoryId.value || statusFilter.value))

let filterTimer = null
const debouncedFilter = () => {
  clearTimeout(filterTimer)
  filterTimer = setTimeout(() => applyFilters(), 350)
}

const applyFilters = () => {
  const params = {}
  if (search.value.trim()) params.q = search.value.trim()
  if (categoryId.value) params.category_id = categoryId.value
  if (statusFilter.value) params.status = statusFilter.value

  router.get(route('tenant.products.index'), params, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
  })
}

const clearFilters = () => {
  search.value = ''
  categoryId.value = ''
  statusFilter.value = ''
  applyFilters()
}

const productPublicUrl = (product) => {
  const base = page.props.tenant?.catalog_url || `${window.location.origin}/catalogo`
  return `${base}/${product.slug}`
}

const copyLink = async (id, url) => {
  try {
    await navigator.clipboard.writeText(url)
    copiedId.value = id
    setTimeout(() => {
      if (copiedId.value === id) copiedId.value = null
    }, 1800)
  } catch (e) {
    window.prompt('Copia este enlace del producto:', url)
  }
}

const deleteProduct = (id) => {
  if (confirm('¿Estás seguro de que quieres eliminar este producto? Esta acción no se puede deshacer.')) {
    router.delete(route('tenant.products.destroy', id), {
      preserveScroll: true
    })
  }
}
</script>
