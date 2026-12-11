<template>
  <div class="min-h-screen bg-slate-950 text-slate-100 pb-20">
    <nav class="border-b border-slate-800/80 bg-slate-900/60 backdrop-blur-md sticky top-0 z-50">
      <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between h-16">
        <div class="flex items-center gap-4">
          <Link :href="route('tenant.settings.index')" class="text-slate-400 hover:text-white transition">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
          </Link>
          <p class="text-white font-bold text-sm leading-none flex items-center gap-2">
            <svg class="w-4 h-4 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
            Ajustes de Empresa
          </p>
        </div>
      </div>
    </nav>

    <main class="max-w-3xl mx-auto px-4 py-8">
      <div v-if="$page.props.flash?.success" class="mb-6 p-4 bg-emerald-950/50 border border-emerald-500/30 text-emerald-300 rounded-2xl flex items-center gap-3 text-sm">
        <svg class="w-6 h-6 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        {{ $page.props.flash.success }}
      </div>

      <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-xl">
        <h2 class="text-xl font-extrabold text-white mb-6">Información Pública de tu Empresa</h2>
        
        <form @submit.prevent="submit" class="space-y-6">
          <!-- Logotipo -->
          <div>
            <label class="block text-sm font-bold text-slate-300 mb-3">Logotipo del Sistema</label>
            
            <div class="flex flex-col md:flex-row gap-6 items-start">
              <div 
                class="w-32 h-32 rounded-2xl border-2 border-dashed flex flex-col items-center justify-center shrink-0 relative overflow-hidden transition-colors"
                :class="isDragging ? 'border-indigo-500 bg-indigo-500/10' : 'border-slate-700 bg-slate-950 hover:border-slate-500'"
                @dragover.prevent="isDragging = true"
                @dragleave.prevent="isDragging = false"
                @drop.prevent="handleDrop"
              >
                <!-- Vista previa -->
                <img v-if="previewUrl" :src="previewUrl" class="w-full h-full object-cover z-10" />
                <img v-else-if="$page.props.tenant?.logo" :src="$page.props.tenant.logo" class="w-full h-full object-cover z-10" />
                
                <div v-else class="text-slate-500 flex flex-col items-center z-0">
                  <svg class="w-8 h-8 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                  <span class="text-[10px] font-bold uppercase tracking-wider">Subir Logo</span>
                </div>
                
                <!-- Overlay en hover o drag -->
                <div class="absolute inset-0 bg-black/50 opacity-0 hover:opacity-100 z-20 flex items-center justify-center transition-opacity cursor-pointer" @click="$refs.fileInput.click()">
                  <span class="text-xs font-bold text-white uppercase tracking-wider">Cambiar</span>
                </div>
              </div>
              
              <div class="flex-1">
                <p class="text-sm text-slate-400 mb-4">
                  El logotipo aparecerá en la cabecera de la tienda pública y en el panel administrativo. Recomendamos una imagen cuadrada en formato PNG con fondo transparente.
                </p>
                <input
                  ref="fileInput"
                  type="file"
                  accept="image/jpeg,image/png,image/webp"
                  class="hidden"
                  @change="handleFileChange"
                />
                <button type="button" @click="$refs.fileInput.click()" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 border border-slate-700 text-sm font-bold text-slate-300 rounded-xl transition">
                  Seleccionar Archivo
                </button>
                <div v-if="form.errors.company_logo" class="text-rose-400 text-xs mt-2 font-medium">
                  {{ form.errors.company_logo }}
                </div>
              </div>
            </div>
          </div>

          <hr class="border-slate-800/80">

          <!-- Nombre de Empresa -->
          <div>
            <label class="block text-sm font-bold text-slate-300 mb-2">Nombre Comercial</label>
            <input
              v-model="form.company_name"
              type="text"
              class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-3 text-white focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-shadow"
              placeholder="Ej. Mi Tienda Increíble"
            />
            <p class="text-xs text-slate-500 mt-2">
              Este nombre es tu identidad principal frente a los clientes.
            </p>
            <div v-if="form.errors.company_name" class="text-rose-400 text-xs mt-2 font-medium">
              {{ form.errors.company_name }}
            </div>
          </div>

          <!-- Número de WhatsApp Oficial de la Tienda -->
          <div>
            <label class="block text-sm font-bold text-slate-300 mb-2">
              WhatsApp Oficial de Ventas
              <span class="ml-2 px-2 py-0.5 bg-emerald-900/30 text-emerald-400 text-[10px] rounded-full border border-emerald-800/40 font-semibold">Catálogo público</span>
            </label>
            <div class="relative">
              <span class="absolute left-4 top-1/2 -translate-y-1/2 text-emerald-500">
                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
              </span>
              <input
                v-model="form.whatsapp_phone"
                type="tel"
                class="w-full bg-slate-950 border border-slate-800 rounded-xl pl-10 pr-4 py-3 text-white font-mono focus:outline-none focus:ring-2 focus:ring-emerald-500 transition-shadow placeholder-slate-600"
                placeholder="Ej. +59171234567 (con código de país)"
              />
            </div>
            <p class="text-xs text-slate-500 mt-2">
              A este número llegarán todos los pedidos y consultas del catálogo público, sin depender de usuarios individuales.
            </p>
            <div v-if="form.errors.whatsapp_phone" class="text-rose-400 text-xs mt-2 font-medium">
              {{ form.errors.whatsapp_phone }}
            </div>
          </div>

          <div class="pt-4 flex items-center justify-end">
            <button
              type="submit"
              :disabled="form.processing"
              class="px-6 py-3 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl shadow-lg shadow-indigo-900/30 transition-all active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-2"
            >
              <svg v-if="form.processing" class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
              <span>{{ form.processing ? 'Guardando...' : 'Guardar Ajustes' }}</span>
            </button>
          </div>
        </form>
      </div>
    </main>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { Link, useForm, usePage } from '@inertiajs/vue3'

const props = defineProps({
  whatsappPhone: { type: String, default: '' },
})

const page = usePage()

const form = useForm({
  company_name: page.props.tenant?.name || '',
  whatsapp_phone: props.whatsappPhone || page.props.tenant?.whatsapp_phone || '',
  company_logo: null,
})

const fileInput = ref(null)
const previewUrl = ref(null)
const isDragging = ref(false)

const handleFileChange = (e) => {
  const file = e.target.files[0]
  if (file) {
    form.company_logo = file
    previewUrl.value = URL.createObjectURL(file)
  }
}

const handleDrop = (e) => {
  isDragging.value = false
  const file = e.dataTransfer.files[0]
  if (file && file.type.startsWith('image/')) {
    form.company_logo = file
    previewUrl.value = URL.createObjectURL(file)
  }
}

const submit = () => {
  // Inertia handles file uploads automatically if method is POST
  // We use post to the update route because HTML forms don't support PUT with files easily
  // Actually, Inertia supports files in POST. Let's make sure our route is POST.
  form.post(route('tenant.settings.company.update'), {
    preserveScroll: true,
    onSuccess: () => {
      // Clear file input to avoid re-uploading if not changed again
      form.company_logo = null
    }
  })
}
</script>
