<template>
  <div class="min-h-screen bg-slate-950 pb-20">
    <!-- Navbar -->
    <header class="bg-slate-900 border-b border-slate-800 sticky top-0 z-50">
      <div class="px-4 h-16 flex items-center justify-between max-w-2xl mx-auto">
        <Link :href="route('tenant.settings.index')" class="text-indigo-400 hover:text-indigo-300 transition flex items-center gap-1 p-2 -ml-2">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        </Link>
        <h1 class="text-white font-bold text-lg">Subcategorías y Links</h1>
        <Link :href="route('tenant.settings.subcategories.create', filters?.category_id ? { category_id: filters.category_id } : {})" class="text-indigo-400 p-2 -mr-2">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        </Link>
      </div>
    </header>

    <main class="p-4 max-w-2xl mx-auto space-y-5">
      <!-- Flash -->
      <div v-if="$page.props.flash?.success" class="p-4 bg-emerald-950/50 border border-emerald-500/30 text-emerald-300 rounded-2xl flex items-center gap-3 text-sm">
        <svg class="w-6 h-6 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        {{ $page.props.flash.success }}
      </div>

      <!-- Filtro por categoría -->
      <div v-if="categories.length > 0" class="flex items-center gap-2 overflow-x-auto pb-1">
        <button
          @click="filterByCategory(null)"
          class="px-3.5 py-1.5 rounded-full text-xs font-bold border transition whitespace-nowrap"
          :class="!filters?.category_id
            ? 'bg-indigo-600 border-indigo-500 text-white'
            : 'bg-slate-900 border-slate-800 text-slate-400 hover:text-white'"
        >
          Todas
        </button>
        <button
          v-for="cat in categories"
          :key="cat.id"
          @click="filterByCategory(cat.id)"
          class="px-3.5 py-1.5 rounded-full text-xs font-bold border transition whitespace-nowrap"
          :class="Number(filters?.category_id) === cat.id
            ? 'bg-indigo-600 border-indigo-500 text-white'
            : 'bg-slate-900 border-slate-800 text-slate-400 hover:text-white'"
        >
          {{ cat.name }}
        </button>
      </div>

      <!-- Estado vacío -->
      <div v-if="subcategories.length === 0" class="text-center py-10 bg-slate-900/60 rounded-3xl border border-slate-800">
        <svg class="w-16 h-16 mx-auto text-slate-700 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
        <p class="text-slate-400 text-sm">Aún no hay subcategorías creadas.</p>
        <p class="text-slate-500 text-xs mt-1 max-w-xs mx-auto">Úsalas para agrupar productos (ej. Cuadros → Futbolistas, Mascotas) y obtener un link directo para tus campañas.</p>
        <Link :href="route('tenant.settings.subcategories.create')" class="mt-4 inline-block bg-indigo-600/20 text-indigo-400 px-6 py-2 rounded-full font-bold text-sm">Crear primera subcategoría</Link>
      </div>

      <!-- Lista de subcategorías -->
      <div v-else class="space-y-4">
        <div v-for="sub in subcategories" :key="sub.id" class="bg-slate-900 border border-slate-800 rounded-3xl p-4 space-y-3">
          <div class="flex items-start gap-4">
            <div class="w-12 h-12 rounded-2xl bg-cyan-950/60 border border-cyan-900/50 shrink-0 flex items-center justify-center">
              <svg class="w-6 h-6 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
            </div>

            <div class="flex-1 min-w-0">
              <div class="flex items-center justify-between gap-2">
                <h3 class="text-white font-bold truncate">{{ sub.name }}</h3>
                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase shrink-0 bg-cyan-500/15 text-cyan-300 border border-cyan-500/20">
                  {{ sub.products_count }} prod.
                </span>
              </div>
              <p class="text-xs text-indigo-400 font-semibold mt-0.5">{{ sub.category?.name }}</p>
              <p class="text-slate-500 text-[11px] font-mono truncate mt-0.5">slug: {{ sub.slug }}</p>
            </div>

            <div class="flex items-center gap-1.5 shrink-0">
              <Link :href="route('tenant.settings.subcategories.edit', sub.id)" class="w-8 h-8 flex items-center justify-center bg-slate-800 rounded-full text-slate-300 hover:text-white hover:bg-slate-700 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
              </Link>
              <button @click="deleteSubcategory(sub.id)" class="w-8 h-8 flex items-center justify-center bg-rose-500/10 rounded-full text-rose-400 hover:text-rose-300 hover:bg-rose-500/20 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
              </button>
            </div>
          </div>

          <!-- Link de campaña copiable -->
          <div class="bg-slate-950/80 border border-slate-800/80 rounded-2xl p-2.5 flex items-center gap-2">
            <input
              type="text"
              readonly
              :value="campaignUrl(sub)"
              @click="$event.target.select()"
              class="flex-1 min-w-0 bg-transparent text-xs text-slate-300 font-mono focus:outline-none truncate"
            />
            <button
              type="button"
              @click="copyLink(sub.id, campaignUrl(sub))"
              class="px-3 py-1.5 rounded-xl text-xs font-bold transition shrink-0 flex items-center gap-1.5"
              :class="copiedId === sub.id
                ? 'bg-emerald-600 text-white'
                : 'bg-indigo-600/20 hover:bg-indigo-600 text-indigo-300 hover:text-white border border-indigo-500/30'"
            >
              <svg v-if="copiedId === sub.id" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
              <svg v-else class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
              {{ copiedId === sub.id ? '¡Copiado!' : 'Copiar' }}
            </button>
            <a
              :href="campaignUrl(sub)"
              target="_blank"
              class="p-1.5 bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white rounded-xl transition shrink-0"
              title="Abrir en catálogo"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
            </a>
          </div>
        </div>
      </div>
    </main>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'

const props = defineProps({
  subcategories: Array,
  categories: Array,
  filters: Object,
})

const page = usePage()
const copiedId = ref(null)

const campaignUrl = (sub) => {
  const base = page.props.tenant?.catalog_url || `${window.location.origin}/catalogo`
  const params = new URLSearchParams()
  if (sub.category?.slug) params.set('category', sub.category.slug)
  params.set('subcategory', sub.slug)
  return `${base}?${params.toString()}`
}

const copyLink = async (id, url) => {
  try {
    await navigator.clipboard.writeText(url)
    copiedId.value = id
    setTimeout(() => {
      if (copiedId.value === id) copiedId.value = null
    }, 1800)
  } catch (e) {
    window.prompt('Copia este enlace de campaña:', url)
  }
}

const filterByCategory = (categoryId) => {
  router.get(route('tenant.settings.subcategories.index'), categoryId ? { category_id: categoryId } : {}, {
    preserveState: true,
    replace: true,
  })
}

const deleteSubcategory = (id) => {
  if (confirm('¿Estás seguro de que quieres eliminar esta subcategoría? Los productos asociados no se eliminarán.')) {
    router.delete(route('tenant.settings.subcategories.destroy', id), { preserveScroll: true })
  }
}
</script>
