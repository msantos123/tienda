<template>
  <div class="min-h-screen bg-slate-950 text-slate-100">
    <nav class="border-b border-slate-800/80 bg-slate-900/60 backdrop-blur-md sticky top-0 z-50">
      <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center gap-4 h-16">
        <Link :href="route('tenant.settings.subcategories.index')" class="text-slate-400 hover:text-white transition">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        </Link>
        <p class="text-white font-bold text-sm">Nueva Subcategoría</p>
      </div>
    </nav>
    <main class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <div class="bg-slate-900/40 border border-slate-800/80 rounded-2xl p-6 shadow-xl">
        <form @submit.prevent="submit" class="space-y-6">
          <div>
            <label class="block text-sm font-medium text-slate-300 mb-2">Categoría Principal <span class="text-rose-500">*</span></label>
            <select v-model="form.category_id" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-white focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition">
              <option value="" disabled>Selecciona una categoría...</option>
              <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
            </select>
            <p v-if="form.errors.category_id" class="mt-2 text-sm text-rose-400">{{ form.errors.category_id }}</p>
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-300 mb-2">Nombre de la Subcategoría <span class="text-rose-500">*</span></label>
            <input v-model="form.name" type="text" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-white focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition" placeholder="Ej. Futbolistas, Mascotas, Amor" required />
            <p v-if="form.errors.name" class="mt-2 text-sm text-rose-400">{{ form.errors.name }}</p>
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-300 mb-2">Slug (Opcional)</label>
            <input v-model="form.slug" type="text" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-white focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition font-mono text-sm" placeholder="Se generará automáticamente si se deja en blanco" />
            <p v-if="form.errors.slug" class="mt-2 text-sm text-rose-400">{{ form.errors.slug }}</p>
          </div>

          <div class="pt-4 border-t border-slate-800/80 flex justify-end">
            <button type="submit" :disabled="form.processing" class="inline-flex items-center gap-2 px-6 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white font-semibold rounded-xl shadow-lg shadow-indigo-600/20 transition disabled:opacity-50">
              Guardar Subcategoría
            </button>
          </div>
        </form>
      </div>
    </main>
  </div>
</template>

<script setup>
import { Link, useForm } from '@inertiajs/vue3'

const props = defineProps({
  categories: Array,
  defaultCategoryId: Number,
})

const form = useForm({
  category_id: props.defaultCategoryId || '',
  name: '',
  slug: '',
})

const submit = () => {
  form.post(route('tenant.settings.subcategories.store'))
}
</script>
