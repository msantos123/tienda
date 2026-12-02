<template>
  <div class="min-h-screen bg-slate-950 text-slate-100 pb-20">
    <!-- Header -->
    <nav class="border-b border-slate-800/80 bg-slate-900/60 backdrop-blur-md sticky top-0 z-50">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between h-16">
        <div class="flex items-center gap-4">
          <Link :href="route('tenant.dashboard')" class="text-slate-400 hover:text-white transition p-1">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
          </Link>
          <p class="text-white font-bold text-sm leading-none flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-indigo-500"></span>
            Pedidos y Ventas
          </p>
        </div>
        <button
          @click="showQuickSaleModal = true"
          class="flex items-center gap-2 px-3 py-1.5 bg-indigo-600 hover:bg-indigo-500 text-white rounded-lg text-sm font-bold shadow-lg shadow-indigo-900/20 transition-all active:scale-95"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
          <span class="hidden sm:inline">Venta Rápida</span>
        </button>
      </div>
    </nav>

    <main class="max-w-4xl mx-auto px-4 py-6">
      <!-- Mensajes Flash -->
      <div v-if="$page.props.flash?.error" class="mb-4 p-4 bg-rose-950/60 border border-rose-500/40 text-rose-300 rounded-2xl flex items-center gap-3 text-sm font-medium">
        <svg class="w-5 h-5 text-rose-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span>{{ $page.props.flash.error }}</span>
      </div>
      <div v-if="$page.props.flash?.success" class="mb-4 p-4 bg-emerald-950/60 border border-emerald-500/40 text-emerald-300 rounded-2xl flex items-center gap-3 text-sm font-medium">
        <svg class="w-5 h-5 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span>{{ $page.props.flash.success }}</span>
      </div>

      <!-- Buscador -->
      <div class="mb-6">
        <div class="relative rounded-2xl shadow-xl">
          <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
            <svg class="h-5 w-5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
          </div>
          <input
            v-model="searchQuery"
            type="text"
            placeholder="Buscar referencia, cliente o teléfono..."
            @input="debouncedSearch"
            class="block w-full pl-11 pr-4 py-3.5 bg-slate-900 border border-slate-800 rounded-2xl text-white placeholder-slate-500 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all font-medium"
          />
          <button 
            v-if="searchQuery" 
            @click="clearSearch"
            class="absolute inset-y-0 right-0 pr-4 flex items-center text-slate-400 hover:text-white transition"
          >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
          </button>
        </div>
      </div>

      <!-- Tabs por estado -->
      <div class="mb-6 -mx-4 px-4 overflow-x-auto whitespace-nowrap scrollbar-none flex gap-2">
        <button
          @click="selectStatus(null)"
          class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full text-xs font-bold border transition-all duration-150 active:scale-95"
          :class="!selectedStatus 
            ? 'bg-indigo-600 border-indigo-500 text-white shadow-lg shadow-indigo-900/30' 
            : 'bg-slate-900 border-slate-800 text-slate-400 hover:text-white'"
        >
          <span>Todos</span>
          <span class="px-1.5 py-0.5 rounded text-[10px]" :class="!selectedStatus ? 'bg-indigo-700' : 'bg-slate-800'">
            {{ Object.values(statusCounts).reduce((a, b) => a + b, 0) }}
          </span>
        </button>

        <button
          v-for="state in statesConfig" :key="state.value"
          @click="selectStatus(state.value)"
          class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full text-xs font-bold border transition-all duration-150 active:scale-95"
          :class="selectedStatus === state.value 
            ? `${state.bg} ${state.border} text-white shadow-lg` 
            : 'bg-slate-900 border-slate-800 text-slate-400 hover:text-white'"
        >
          <span class="flex items-center gap-1.5">
            <span class="w-2 h-2 rounded-full" :class="state.dot"></span>
            {{ state.label }}
          </span>
          <span class="px-1.5 py-0.5 rounded text-[10px]" :class="selectedStatus === state.value ? 'bg-black/20' : 'bg-slate-800'">
            {{ statusCounts[state.value] || 0 }}
          </span>
        </button>
      </div>

      <!-- Lista de pedidos -->
      <div v-if="orders.data.length > 0" class="space-y-4">
        <div v-for="order in orders.data" :key="order.id" class="bg-slate-900 border border-slate-800/80 rounded-2xl overflow-hidden shadow-lg relative group">
          <!-- Etiqueta lateral de color según estado -->
          <div class="absolute left-0 top-0 bottom-0 w-1" :class="getStateConfig(order.current_status).dot"></div>

          <div class="p-4 sm:p-5 pl-5 sm:pl-6">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
              <!-- Info del pedido -->
              <div class="flex-1">
                <div class="flex items-center gap-3 mb-2">
                  <span class="px-2 py-0.5 bg-slate-800 text-slate-300 text-xs font-mono font-bold rounded">{{ order.reference }}</span>
                  <span class="text-xs font-semibold text-slate-500">{{ formatDate(order.created_at) }}</span>
                </div>
                
                <h3 class="text-base font-bold text-white leading-tight mb-1">
                  {{ order.customer_name || order.phone_number || 'Cliente Anónimo' }}
                </h3>
                <div v-if="order.phone_number" class="flex items-center gap-2 mt-1">
                  <p v-if="order.customer_name" class="text-sm text-slate-400 font-mono">{{ order.phone_number }}</p>
                  <a :href="`https://wa.me/${order.phone_number.replace(/\D/g, '')}`" target="_blank" class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-500/10 text-emerald-400 hover:bg-emerald-500/20 rounded border border-emerald-500/20 text-xs font-bold transition">
                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946C.06 5.348 5.397.01 12.008.01c3.202.001 6.212 1.246 8.477 3.514 2.266 2.268 3.507 5.28 3.505 8.484-.004 6.657-5.34 11.997-11.953 11.997-2.005-.001-3.973-.5-5.739-1.446L0 24zm6.59-4.846c1.6.95 3.188 1.449 4.825 1.451 5.436 0 9.86-4.42 9.864-9.859.002-2.637-1.019-5.114-2.88-6.974-1.86-1.861-4.333-2.885-6.974-2.887-5.441 0-9.87 4.426-9.875 9.866-.002 1.776.471 3.51 1.37 5.054l-.896 3.277 3.37-.882z"/></svg>
                    Contactar
                  </a>
                </div>

                <p v-if="order.notes" class="text-xs text-slate-500 mt-2 bg-slate-950 p-2 rounded-lg italic">"{{ order.notes }}"</p>

                <!-- Detalle de productos -->
                <div class="mt-4 space-y-2">
                  <div v-for="item in order.items" :key="item.id" class="flex items-start gap-3 bg-slate-800/30 p-2 rounded-lg">
                    <div class="flex-1 min-w-0">
                      <p class="text-sm font-semibold text-slate-200 truncate">{{ item.quantity }}x {{ item.product?.name || 'Producto eliminado' }}</p>
                      <div v-if="item.buyer_choices && Object.keys(item.buyer_choices).length > 0" class="flex flex-wrap gap-1 mt-1">
                        <span v-for="(v, k) in item.buyer_choices" :key="k" class="text-[10px] bg-slate-700 text-slate-300 px-1.5 py-0.5 rounded">
                          {{ k }}: {{ v }}
                        </span>
                      </div>
                    </div>
                    <p class="text-sm font-bold text-white whitespace-nowrap">Bs. {{ Number(item.unit_price).toFixed(2) }}</p>
                  </div>
                </div>

              </div>

              <!-- Acciones y Total -->
              <div class="flex flex-col items-end justify-between shrink-0 border-t border-slate-800/60 pt-4 sm:border-0 sm:pt-0">
                <div class="text-right mb-4 w-full sm:w-auto flex flex-row sm:flex-col justify-between sm:justify-start items-center sm:items-end">
                  <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Total</p>
                  <p class="text-xl font-black text-emerald-400">Bs. {{ Number(order.total_amount).toFixed(2) }}</p>
                </div>

                <div class="flex flex-col sm:items-end w-full gap-2">
                  <!-- Select para cambiar estado -->
                  <div class="w-full sm:w-40 relative">
                    <select
                      :value="order.current_status"
                      @change="updateOrderStatus(order, $event)"
                      class="appearance-none w-full bg-slate-800 border border-slate-700 text-slate-200 text-xs font-bold rounded-xl pl-3 pr-8 py-2.5 focus:outline-none focus:ring-1 focus:ring-indigo-500 cursor-pointer"
                      :class="getStateConfig(order.current_status).text"
                    >
                      <option v-for="s in statesConfig" :key="s.value" :value="s.value">{{ s.label }}</option>
                    </select>
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-slate-400">
                      <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>
                  </div>

                  <!-- Botón eliminar -->
                  <button
                    @click="deleteOrder(order.id)"
                    class="w-full sm:w-auto text-xs text-rose-400/70 hover:text-rose-400 font-semibold py-1.5 transition"
                  >
                    Eliminar
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      
      <div v-else class="text-center py-20 bg-slate-900/30 rounded-3xl border border-slate-800/30 border-dashed">
        <svg class="w-16 h-16 text-slate-700 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
        <p class="text-slate-400 font-medium">No se encontraron pedidos</p>
      </div>

      <!-- Paginación -->
      <div v-if="orders.links && orders.links.length > 3" class="mt-8 flex justify-center gap-1 flex-wrap">
        <template v-for="(link, k) in orders.links" :key="k">
          <Link
            v-if="link.url"
            :href="link.url"
            class="px-3 py-1.5 rounded-lg text-sm font-semibold transition-all border"
            :class="link.active 
              ? 'bg-indigo-600 border-indigo-500 text-white' 
              : 'bg-slate-900 border-slate-800 text-slate-400 hover:text-white hover:bg-slate-800'"
            v-html="link.label"
          />
          <span v-else class="px-3 py-1.5 rounded-lg text-sm font-semibold text-slate-600 bg-slate-900/50 border border-slate-800/50" v-html="link.label"></span>
        </template>
      </div>
    </main>

    <!-- Modal Venta Rápida -->
    <Transition name="fade">
      <div v-if="showQuickSaleModal" class="fixed inset-0 z-[60] flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/80 backdrop-blur-sm" @click="showQuickSaleModal = false"></div>
        <div class="relative bg-slate-900 border border-slate-800 rounded-3xl w-full max-w-lg shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
          
          <div class="p-5 border-b border-slate-800 flex justify-between items-center bg-slate-900/90 z-10">
            <h2 class="text-lg font-black text-white flex items-center gap-2">
              <svg class="w-5 h-5 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
              Nueva Venta Rápida
            </h2>
            <button @click="showQuickSaleModal = false" class="text-slate-400 hover:text-white p-2 rounded-xl bg-slate-800 hover:bg-slate-700 transition">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
          </div>

          <div class="p-5 overflow-y-auto flex-1 space-y-5">
            <div v-if="$page.props.flash?.error" class="p-3 bg-rose-950/60 border border-rose-500/40 text-rose-300 rounded-xl flex items-center gap-2 text-xs font-medium">
              <svg class="w-4 h-4 text-rose-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
              <span>{{ $page.props.flash.error }}</span>
            </div>

            <!-- Info cliente -->
            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="block text-xs font-bold text-slate-400 mb-1.5 uppercase tracking-wider">Cliente (Opcional)</label>
                <input v-model="quickSaleForm.customer_name" type="text" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-sm text-white focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500" placeholder="Ej. Juan Pérez" />
              </div>
              <div>
                <label class="block text-xs font-bold text-slate-400 mb-1.5 uppercase tracking-wider">Teléfono (Opcional)</label>
                <input v-model="quickSaleForm.phone_number" type="text" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-sm text-white focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500" placeholder="Ej. 71234567" />
              </div>
            </div>

            <!-- Notas -->
            <div>
              <label class="block text-xs font-bold text-slate-400 mb-1.5 uppercase tracking-wider">Notas / Descripción (Opcional)</label>
              <textarea v-model="quickSaleForm.notes" rows="2" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-sm text-white focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 resize-none" placeholder="Venta en tienda física..."></textarea>
            </div>

            <div class="border-t border-slate-800 pt-5">
              <div class="flex justify-between items-end mb-3">
                <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider">Productos Vendidos</label>
                <span class="text-xs text-indigo-400 font-bold">{{ quickSaleForm.items.length }} ítems</span>
              </div>

              <!-- Buscador de productos -->
              <div class="relative mb-3">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                  <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
                <input 
                  v-model="productSearch"
                  type="text" 
                  placeholder="Buscar producto para añadir..."
                  class="w-full bg-slate-800 border border-slate-700 rounded-xl pl-9 pr-3 py-2 text-sm text-white focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
                />
                
                <!-- Resultados de búsqueda -->
                <div v-if="productSearch && filteredProducts.length > 0" class="absolute z-10 mt-1 w-full bg-slate-800 border border-slate-700 rounded-xl shadow-xl overflow-hidden max-h-40 overflow-y-auto">
                  <button
                    v-for="p in filteredProducts" :key="p.id"
                    @click="addQuickSaleItem(p)"
                    :disabled="p.stock <= 0"
                    class="w-full text-left px-4 py-3 hover:bg-indigo-600/20 hover:text-indigo-300 disabled:opacity-40 disabled:pointer-events-none text-slate-300 text-sm transition border-b border-slate-700/50 last:border-0 flex items-center gap-3"
                  >
                    <div class="w-10 h-10 rounded-lg bg-slate-900 border border-slate-700 shrink-0 overflow-hidden">
                      <img v-if="p.images && p.images.length > 0" :src="p.image_urls?.[0] || p.images[0]" class="w-full h-full object-cover" />
                      <div v-else class="w-full h-full flex items-center justify-center text-slate-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                      </div>
                    </div>
                    <div class="flex-1 min-w-0">
                      <div class="font-bold truncate">{{ p.name }}</div>
                      <div class="text-xs text-slate-500 flex justify-between mt-0.5">
                        <span class="truncate pr-2">{{ p.sku }} · <span :class="p.stock > 0 ? 'text-slate-400' : 'text-rose-400 font-bold'">{{ p.stock > 0 ? `Stock: ${p.stock}` : 'Agotado' }}</span></span>
                        <span class="text-emerald-400 whitespace-nowrap">Bs. {{ p.sale_price || p.price }}</span>
                      </div>
                    </div>
                  </button>
                </div>
              </div>

              <!-- Lista de items seleccionados -->
              <div class="space-y-2 max-h-48 overflow-y-auto pr-1">
                <div v-if="quickSaleForm.items.length === 0" class="text-center py-6 text-sm text-slate-500 border border-dashed border-slate-700 rounded-xl">
                  Busca y selecciona productos arriba
                </div>
                
                <div v-for="(item, idx) in quickSaleForm.items" :key="idx" class="flex items-center gap-3 bg-slate-950 border border-slate-800 p-2 rounded-xl">
                  <div class="w-12 h-12 rounded-lg bg-slate-900 border border-slate-800 shrink-0 overflow-hidden">
                    <img v-if="item.product.images && item.product.images.length > 0" :src="item.product.image_urls?.[0] || item.product.images[0]" class="w-full h-full object-cover" />
                    <div v-else class="w-full h-full flex items-center justify-center text-slate-700">
                      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </div>
                  </div>

                  <div class="flex-1 min-w-0 py-1">
                    <p class="text-sm font-bold text-white truncate">{{ item.product.name }}</p>
                    <p class="text-xs font-mono text-emerald-400 mt-0.5">Bs. {{ item.product.sale_price || item.product.price }} c/u · <span class="text-slate-500">Disp: {{ item.product.stock }}</span></p>
                  </div>
                  
                  <div class="flex items-center gap-1 bg-slate-900 border border-slate-700 rounded-lg p-0.5 shrink-0">
                    <button @click="item.quantity > 1 ? item.quantity-- : null" type="button" class="w-6 h-6 flex items-center justify-center text-slate-400 hover:text-white hover:bg-slate-800 rounded transition text-base font-bold">−</button>
                    <span class="text-sm font-bold w-6 text-center text-white">{{ item.quantity }}</span>
                    <button @click="item.quantity < item.product.stock ? item.quantity++ : null" :disabled="item.quantity >= item.product.stock" type="button" class="w-6 h-6 flex items-center justify-center text-slate-400 hover:text-white hover:bg-slate-800 disabled:opacity-30 rounded transition text-base font-bold">+</button>
                  </div>

                  <button @click="quickSaleForm.items.splice(idx, 1)" type="button" class="w-8 h-8 flex items-center justify-center text-rose-500/70 hover:text-rose-400 hover:bg-rose-500/10 rounded-lg transition shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                  </button>
                </div>
              </div>
            </div>
          </div>

          <div class="p-5 border-t border-slate-800 bg-slate-900/90 z-10 flex justify-between items-center">
            <div>
              <p class="text-xs font-bold text-slate-400 uppercase">Total Venta</p>
              <p class="text-2xl font-black text-emerald-400">Bs. {{ quickSaleTotal.toFixed(2) }}</p>
            </div>
            <button 
              @click="submitQuickSale" 
              :disabled="quickSaleForm.items.length === 0 || isSubmitting"
              class="px-6 py-3 bg-indigo-600 hover:bg-indigo-500 active:scale-95 disabled:opacity-50 disabled:pointer-events-none text-white font-black rounded-xl shadow-lg shadow-indigo-900/30 transition-all flex items-center gap-2"
            >
              <span v-if="!isSubmitting">Guardar Venta</span>
              <span v-else>Guardando...</span>
            </button>
          </div>
        </div>
      </div>
    </Transition>

  </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'

const props = defineProps({
  orders: Object,
  filters: Object,
  statusCounts: Object,
  products: Array,
})

const searchQuery = ref(props.filters.search || '')
const selectedStatus = ref(props.filters.status || null)

// Implementación manual de debounce para no depender de lodash
const debounce = (fn, delay) => {
  let timeoutId
  return (...args) => {
    clearTimeout(timeoutId)
    timeoutId = setTimeout(() => fn.apply(this, args), delay)
  }
}

// Configuración visual de estados
const statesConfig = [
  { value: 'pendiente', label: 'Pendientes', bg: 'bg-yellow-500/10', border: 'border-yellow-500/30', text: 'text-yellow-400', dot: 'bg-yellow-400' },
  { value: 'completado', label: 'Completados', bg: 'bg-emerald-500/10', border: 'border-emerald-500/30', text: 'text-emerald-400', dot: 'bg-emerald-400' },
  { value: 'cancelado', label: 'Cancelados', bg: 'bg-rose-500/10', border: 'border-rose-500/30', text: 'text-rose-400', dot: 'bg-rose-400' },
]

const getStateConfig = (status) => {
  return statesConfig.find(s => s.value === status) || statesConfig[0]
}

// Búsqueda
const debouncedSearch = debounce(() => {
  fetchOrders()
}, 400)

const clearSearch = () => {
  searchQuery.value = ''
  fetchOrders()
}

const selectStatus = (status) => {
  selectedStatus.value = status
  fetchOrders()
}

const fetchOrders = () => {
  router.get(route('tenant.orders.index'), {
    search: searchQuery.value,
    status: selectedStatus.value
  }, {
    preserveState: true,
    replace: true,
  })
}

// Acciones sobre pedidos
const updateOrderStatus = (order, event) => {
  const newStatus = event.target.value
  router.post(route('tenant.orders.update-status', order.id), {
    status: newStatus
  }, {
    preserveScroll: true,
    onSuccess: () => {
      // Si el servidor rechazó el cambio (ej. stock insuficiente), sincronizar el select con el estado real del prop
      const updated = props.orders.data.find(o => o.id === order.id)
      if (updated) {
        event.target.value = updated.current_status
      }
    },
    onError: () => {
      event.target.value = order.current_status
    }
  })
}

const deleteOrder = (id) => {
  if (confirm('¿Estás seguro de que deseas eliminar este pedido?')) {
    router.delete(route('tenant.orders.destroy', id), {
      preserveScroll: true
    })
  }
}

// Utilidades
const formatDate = (dateString) => {
  const d = new Date(dateString)
  return d.toLocaleDateString('es-ES', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' })
}

// ── Venta Rápida ──
const showQuickSaleModal = ref(false)
const isSubmitting = ref(false)
const productSearch = ref('')

const quickSaleForm = ref({
  customer_name: '',
  phone_number: '',
  notes: '',
  items: []
})

const filteredProducts = computed(() => {
  if (!productSearch.value) return []
  const search = productSearch.value.toLowerCase()
  return props.products.filter(p => 
    p.name.toLowerCase().includes(search) || 
    (p.sku && p.sku.toLowerCase().includes(search))
  )
})

const quickSaleTotal = computed(() => {
  return quickSaleForm.value.items.reduce((sum, item) => {
    return sum + ((item.product.sale_price || item.product.price || 0) * item.quantity)
  }, 0)
})

const addQuickSaleItem = (product) => {
  if (product.stock <= 0) return
  const exists = quickSaleForm.value.items.find(i => i.product.id === product.id)
  if (exists) {
    if (exists.quantity < product.stock) {
      exists.quantity++
    }
  } else {
    quickSaleForm.value.items.push({
      product: product,
      quantity: 1
    })
  }
  productSearch.value = ''
}

const submitQuickSale = () => {
  if (quickSaleForm.value.items.length === 0) return
  isSubmitting.value = true

  router.post(route('tenant.orders.store-quick-sale'), {
    customer_name: quickSaleForm.value.customer_name,
    phone_number: quickSaleForm.value.phone_number,
    notes: quickSaleForm.value.notes,
    items: quickSaleForm.value.items.map(i => ({
      product_id: i.product.id,
      quantity: i.quantity
    }))
  }, {
    preserveScroll: true,
    onSuccess: (page) => {
      if (!page.props?.flash?.error) {
        showQuickSaleModal.value = false
        quickSaleForm.value = { customer_name: '', phone_number: '', notes: '', items: [] }
        productSearch.value = ''
      }
    },
    onFinish: () => isSubmitting.value = false
  })
}
</script>

<style scoped>
.scrollbar-none::-webkit-scrollbar { display: none; }
.scrollbar-none { -ms-overflow-style: none; scrollbar-width: none; }

.fade-enter-active, .fade-leave-active { transition: opacity 0.3s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>
