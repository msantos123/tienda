<template>
  <div class="min-h-screen bg-slate-950 text-slate-100">
    <nav class="border-b border-slate-800/80 bg-slate-900/60 backdrop-blur-md sticky top-0 z-50">
      <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center gap-4 h-16">
        <Link :href="route('tenant.settings.index')" class="text-slate-400 hover:text-white transition">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        </Link>
        <p class="text-white font-bold text-sm">Perfil de Usuario</p>
      </div>
    </nav>
    <main class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

      <!-- Flash -->
      <div v-if="$page.props.flash?.success" class="mb-6 p-4 rounded-xl bg-emerald-950/50 border border-emerald-900/50 text-emerald-400 text-sm flex items-center gap-3">
        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ $page.props.flash.success }}
      </div>

      <div class="space-y-5">
        <!-- Info card -->
        <div class="bg-slate-900/40 border border-slate-800/80 rounded-2xl p-6 shadow-xl">
          <div class="flex items-center gap-4 mb-6">
            <div class="w-16 h-16 rounded-full bg-indigo-900/50 border border-indigo-800 flex items-center justify-center text-indigo-400 text-2xl font-bold uppercase shrink-0">
              {{ user.name.charAt(0) }}
            </div>
            <div>
              <h2 class="text-xl font-bold text-white">{{ user.name }}</h2>
              <p class="text-sm text-slate-400">Administrador del tenant</p>
            </div>
          </div>

          <form @submit.prevent="submit" class="space-y-4">
            <div>
              <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Nombre Completo</label>
              <input v-model="form.name" type="text" required class="w-full px-4 py-3 bg-slate-950 border border-slate-800 rounded-xl text-white focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition"/>
              <p v-if="form.errors.name" class="mt-1 text-xs text-rose-400">{{ form.errors.name }}</p>
            </div>

            <div>
              <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Correo Electrónico</label>
              <div class="px-4 py-3 bg-slate-950/50 border border-slate-800/50 rounded-xl text-slate-400 font-mono text-sm">{{ user.email }}</div>
              <p class="text-xs text-slate-600 mt-1">El correo no puede modificarse desde aquí.</p>
            </div>

            <div>
              <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">
                Teléfono Personal
              </label>
              <div class="relative">
                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-500">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                </span>
                <input v-model="form.phone" type="tel" placeholder="Ej. +59171234567" class="w-full pl-10 pr-4 py-3 bg-slate-950 border border-slate-800 rounded-xl text-white placeholder-slate-600 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition font-mono"/>
              </div>
              <p v-if="form.errors.phone" class="mt-1 text-xs text-rose-400">{{ form.errors.phone }}</p>
              <p class="text-xs text-slate-500 mt-1.5">
                Para cambiar el WhatsApp oficial de ventas del catálogo público, configúralo en
                <Link :href="route('tenant.settings.company.edit')" class="text-indigo-400 hover:text-indigo-300 underline font-semibold">Ajustes de Empresa</Link>.
              </p>
            </div>

            <div class="pt-4 border-t border-slate-800/80 flex justify-end">
              <button type="submit" :disabled="form.processing" class="inline-flex items-center gap-2 px-6 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white font-semibold rounded-xl shadow-lg shadow-indigo-600/20 transition disabled:opacity-50">
                <svg v-if="form.processing" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"/></svg>
                Guardar Cambios
              </button>
            </div>
          </form>
        </div>
      </div>
    </main>
  </div>
</template>

<script setup>
import { Link, useForm } from '@inertiajs/vue3'

const props = defineProps({
  user: Object
})

const form = useForm({
  name: props.user.name,
  phone: props.user.phone || '',
})

const submit = () => {
  form.put(route('tenant.settings.profile.update'))
}
</script>
