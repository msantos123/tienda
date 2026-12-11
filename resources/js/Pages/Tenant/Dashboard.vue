<template>
  <div class="min-h-screen bg-slate-950 text-slate-100">
    <!-- Topbar -->
    <nav class="border-b border-slate-800/80 bg-slate-900/60 backdrop-blur-md sticky top-0 z-50">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between h-16">
        <div class="flex items-center gap-3">
          <div v-if="$page.props.tenant?.logo" class="w-9 h-9 rounded-xl overflow-hidden shrink-0 shadow-lg">
            <img :src="$page.props.tenant.logo" class="w-full h-full object-cover" />
          </div>
          <div v-else class="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center shadow-lg shadow-indigo-500/25 shrink-0">
            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
            </svg>
          </div>
          <div class="min-w-0">
            <p class="text-white font-bold text-sm leading-none truncate max-w-[200px]">
              {{ $page.props.tenant?.name || 'Portal de Empresa' }}
            </p>
            <p class="text-indigo-400 text-[11px] mt-0.5 font-mono truncate">{{ tenantId }}.localhost</p>
          </div>
        </div>

        <div class="flex items-center gap-4">
          <div class="hidden sm:flex flex-col items-end">
            <span class="text-sm font-semibold text-white">{{ user.name }}</span>
            <span class="text-xs text-slate-400">{{ user.email }}</span>
          </div>
          <button @click="logout" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-rose-400 hover:text-rose-300 bg-rose-950/30 hover:bg-rose-950/50 border border-rose-900/60 rounded-lg transition">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
            </svg>
            Cerrar Sesión
          </button>
        </div>
      </div>
    </nav>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <!-- Encabezado Analítico y Filtro de Fechas -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
          <h1 class="text-2xl font-extrabold text-white">Analítica y Conversión</h1>
          <p class="text-xs text-slate-400 mt-0.5">Métricas filtradas sin tráfico de bots ni previsualizadores</p>
        </div>
        <div class="inline-flex bg-slate-900 border border-slate-800 rounded-xl p-1 self-start sm:self-auto">
          <button
            v-for="p in periods"
            :key="p.value"
            @click="changePeriod(p.value)"
            :class="[
              'px-3.5 py-1.5 rounded-lg text-xs font-bold transition whitespace-nowrap',
              period === p.value
                ? 'bg-indigo-600 text-white shadow'
                : 'text-slate-400 hover:text-white'
            ]"
          >
            {{ p.label }}
          </button>
        </div>
      </div>

      <!-- KPIs de Tráfico y Tasa de Conversión -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-5">
          <div class="flex items-center justify-between mb-2">
            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Visitas al Catálogo</span>
            <span class="text-indigo-400 text-sm">🌐</span>
          </div>
          <p class="text-3xl font-black text-white">{{ analyticsSummary.catalogVisits }}</p>
          <p class="text-xs text-slate-500 mt-1">{{ periodLabel }} · Visitantes humanos</p>
        </div>

        <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-5">
          <div class="flex items-center justify-between mb-2">
            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Vistas de Productos</span>
            <span class="text-violet-400 text-sm">👁️</span>
          </div>
          <p class="text-3xl font-black text-white">{{ analyticsSummary.productViews }}</p>
          <p class="text-xs text-violet-400/90 mt-1 font-medium">🎬 {{ analyticsSummary.videoClicks }} clics en videos</p>
        </div>

        <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-5">
          <div class="flex items-center justify-between mb-2">
            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Pedidos WhatsApp</span>
            <span class="text-teal-400 text-sm">💬</span>
          </div>
          <p class="text-3xl font-black text-teal-400">{{ analyticsSummary.whatsappOrders }}</p>
          <p class="text-xs text-slate-500 mt-1">{{ analyticsSummary.whatsappUnits }} unidades consultadas</p>
        </div>

        <div class="bg-slate-900/60 border border-emerald-900/40 rounded-2xl p-5 relative overflow-hidden">
          <div class="flex items-center justify-between mb-2">
            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Conversión</span>
            <span class="text-emerald-400 text-sm">📈</span>
          </div>
          <div class="flex items-baseline gap-2">
            <p class="text-3xl font-black text-emerald-400">{{ analyticsSummary.whatsappConversionRate }}%</p>
            <span class="text-xs text-slate-400">vistas → pedido</span>
          </div>
          <p class="text-xs text-emerald-300/80 mt-1 font-medium">
            ✓ {{ analyticsSummary.completedOrders }} completados ({{ analyticsSummary.closeRate }}% cierre)
          </p>
        </div>
      </div>

      <!-- Gráfica de Tendencia Diaria -->
      <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-6 mb-6 relative overflow-hidden">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-5">
          <div>
            <h2 class="text-lg font-bold text-white">Tendencia Diaria ({{ trendSeries.labels.length }} días)</h2>
            <p class="text-xs text-slate-400">Evolución día a día de visitas, productos vistos, intención WhatsApp y ventas</p>
          </div>
        </div>
        <div class="w-full h-[260px] relative">
          <Line v-if="hasTrendActivity" :data="trendChartData" :options="trendChartOptions" />
          <div v-else class="absolute inset-0 flex flex-col items-center justify-center text-slate-500 text-sm font-medium bg-slate-900/40 rounded-xl p-4 text-center">
            <span>Las visitas y clics diarios comenzarán a graficarse automáticamente desde hoy.</span>
          </div>
        </div>
      </div>

      <!-- Stats Charts (Top 10) -->
      <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-6 mb-8 relative overflow-hidden">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-6">
          <h2 class="text-xl font-bold text-white">Rendimiento del Catálogo (Top 10 · {{ periodLabel }})</h2>
        </div>
        
        <!-- Tabs -->
        <div class="flex gap-2 mb-6 overflow-x-auto scrollbar-hide pb-2">
          <button @click="activeChart = 'views'" :class="['px-4 py-2 rounded-xl text-sm font-semibold transition whitespace-nowrap', activeChart === 'views' ? 'bg-indigo-600 text-white shadow-lg' : 'bg-slate-800/80 text-slate-400 hover:text-white']">
            👁️ Más Vistos
          </button>
          <button @click="activeChart = 'video'" :class="['px-4 py-2 rounded-xl text-sm font-semibold transition whitespace-nowrap', activeChart === 'video' ? 'bg-violet-600 text-white shadow-lg' : 'bg-slate-800/80 text-slate-400 hover:text-white']">
            🎬 Clics en Video
          </button>
          <button @click="activeChart = 'whatsapp'" :class="['px-4 py-2 rounded-xl text-sm font-semibold transition whitespace-nowrap', activeChart === 'whatsapp' ? 'bg-teal-600 text-white shadow-lg' : 'bg-slate-800/80 text-slate-400 hover:text-white']">
            💬 Intención WhatsApp
          </button>
          <button @click="activeChart = 'sales'" :class="['px-4 py-2 rounded-xl text-sm font-semibold transition whitespace-nowrap', activeChart === 'sales' ? 'bg-emerald-600 text-white shadow-lg' : 'bg-slate-800/80 text-slate-400 hover:text-white']">
            🛍️ Más Vendidos
          </button>
          <button @click="activeChart = 'likes'" :class="['px-4 py-2 rounded-xl text-sm font-semibold transition whitespace-nowrap', activeChart === 'likes' ? 'bg-rose-600 text-white shadow-lg' : 'bg-slate-800/80 text-slate-400 hover:text-white']">
            ❤️ Más Gustados
          </button>
        </div>

        <!-- Chart Container -->
        <div class="w-full h-[300px] relative">
          <Bar v-if="chartData.labels.length > 0" :data="chartData" :options="chartOptions" />
          <div v-else class="absolute inset-0 flex flex-col items-center justify-center gap-3 text-slate-500 font-medium bg-slate-900/40 rounded-xl p-4 text-center">
            <span>Sin actividad registrada para este filtro en "{{ periodLabel }}".</span>
            <button
              v-if="period !== 'all'"
              @click="changePeriod('all')"
              class="px-4 py-1.5 bg-slate-800 hover:bg-slate-700 text-indigo-400 text-xs font-bold rounded-lg border border-slate-700 transition"
            >
              Ver Histórico Acumulado
            </button>
          </div>
        </div>
      </div>

      <!-- Stats Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-3 gap-5 mb-8">
        <!-- Schema -->
        <div class="bg-slate-900/40 border border-slate-800/80 rounded-2xl p-6 hover:border-indigo-800/50 transition group">
          <div class="flex items-center justify-between mb-4">
            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Schema PostgreSQL</span>
            <div class="w-9 h-9 rounded-lg bg-indigo-950/60 border border-indigo-800/40 flex items-center justify-center group-hover:bg-indigo-900/40 transition">
              <svg class="w-4 h-4 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582 4-8 4"/></svg>
            </div>
          </div>
          <p class="text-xl font-bold text-white font-mono">tenant_{{ tenantId }}</p>
          <p class="text-xs text-slate-500 mt-1">Base de datos aislada en PostgreSQL</p>
        </div>

        <!-- Domain -->
        <div class="bg-slate-900/40 border border-slate-800/80 rounded-2xl p-6 hover:border-purple-800/50 transition group">
          <div class="flex items-center justify-between mb-4">
            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Dominio Exclusivo</span>
            <div class="w-9 h-9 rounded-lg bg-purple-950/60 border border-purple-800/40 flex items-center justify-center group-hover:bg-purple-900/40 transition">
              <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
            </div>
          </div>
          <p class="text-xl font-bold text-white font-mono">{{ tenantId }}.localhost</p>
          <p class="text-xs text-slate-500 mt-1">Subdominio único del tenant</p>
        </div>

        <!-- Pedidos (CRM) -->
        <Link :href="route('tenant.orders.index')" class="bg-slate-900/40 border border-slate-800/80 rounded-2xl p-6 hover:border-emerald-800/50 transition group block cursor-pointer relative overflow-hidden">
          <div class="absolute inset-0 bg-gradient-to-br from-emerald-500/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none"></div>
          <div class="flex items-center justify-between mb-4 relative z-10">
            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Pedidos y Ventas</span>
            <div class="flex items-center gap-2">
              <span v-if="activeLeadsCount > 0" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 animate-pulse">
                {{ activeLeadsCount }} Pendientes
              </span>
              <div class="w-9 h-9 rounded-lg bg-emerald-950/60 border border-emerald-800/40 flex items-center justify-center group-hover:bg-emerald-900/40 transition">
                <svg class="w-4.5 h-4.5 text-emerald-400" fill="currentColor" viewBox="0 0 24 24">
                  <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/>
                </svg>
              </div>
            </div>
          </div>
          <div class="relative z-10">
            <p class="text-xl font-bold text-white">Gestor de Pedidos</p>
            <p class="text-xs text-slate-500 mt-1">Monitorear ventas y pedidos</p>
            <div class="mt-4 flex items-center gap-1 text-xs font-semibold text-emerald-400 group-hover:text-emerald-300 transition-colors">
              <span>Ver pedidos</span>
              <svg class="w-3.5 h-3.5 transform group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
              </svg>
            </div>
          </div>
        </Link>

        <!-- Products -->
        <Link :href="route('tenant.products.index')" class="bg-slate-900/40 border border-slate-800/80 rounded-2xl p-6 hover:border-emerald-800/50 transition group block cursor-pointer relative overflow-hidden">
          <div class="absolute inset-0 bg-gradient-to-br from-emerald-500/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none"></div>
          <div class="flex items-center justify-between mb-4 relative z-10">
            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Catálogo</span>
            <div class="flex items-center gap-2">
              <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                {{ productsCount }} {{ productsCount === 1 ? 'Producto' : 'Productos' }}
              </span>
              <div class="w-9 h-9 rounded-lg bg-emerald-950/60 border border-emerald-800/40 flex items-center justify-center group-hover:bg-emerald-900/40 transition">
                <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
              </div>
            </div>
          </div>
          <div class="relative z-10">
            <p class="text-xl font-bold text-white">Gestionar Productos</p>
            <p class="text-xs text-slate-500 mt-1">Ver, editar y crear catálogo EAV</p>
            <div class="mt-4 flex items-center gap-1 text-xs font-semibold text-emerald-400 group-hover:text-emerald-300 transition-colors">
              <span>Ir a productos</span>
              <svg class="w-3.5 h-3.5 transform group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
              </svg>
            </div>
          </div>
        </Link>
        
        <!-- Settings -->
        <Link :href="route('tenant.settings.index')" class="bg-slate-900/40 border border-slate-800/80 rounded-2xl p-6 hover:border-purple-800/50 transition group block cursor-pointer relative overflow-hidden">
          <div class="absolute inset-0 bg-gradient-to-br from-purple-500/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none"></div>
          <div class="flex items-center justify-between mb-4 relative z-10">
            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Ajustes</span>
            <div class="w-9 h-9 rounded-lg bg-purple-950/60 border border-purple-800/40 flex items-center justify-center group-hover:bg-purple-900/40 transition">
              <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </div>
          </div>
          <div class="relative z-10">
            <p class="text-xl font-bold text-white">Configuraciones</p>
            <p class="text-xs text-slate-500 mt-1">Perfil, categorías y atributos EAV</p>
            <div class="mt-4 flex items-center gap-1 text-xs font-semibold text-purple-400 group-hover:text-purple-300 transition-colors">
              <span>Gestionar ajustes</span>
              <svg class="w-3.5 h-3.5 transform group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
              </svg>
            </div>
          </div>
        </Link>

        <!-- Catálogo Público -->
        <Link :href="route('tenant.catalog.index')" class="bg-slate-900/40 border border-slate-800/80 rounded-2xl p-6 hover:border-teal-800/50 transition group block cursor-pointer relative overflow-hidden">
          <div class="absolute inset-0 bg-gradient-to-br from-teal-500/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none"></div>
          <div class="flex items-center justify-between mb-4 relative z-10">
            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Público</span>
            <div class="w-9 h-9 rounded-lg bg-teal-950/60 border border-teal-800/40 flex items-center justify-center group-hover:bg-teal-900/40 transition">
              <svg class="w-4 h-4 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            </div>
          </div>
          <div class="relative z-10">
            <p class="text-xl font-bold text-white">Catálogo</p>
            <p class="text-xs text-slate-500 mt-1">Vista pública compartible</p>
            <div class="mt-4 flex items-center gap-1 text-xs font-semibold text-teal-400 group-hover:text-teal-300 transition-colors">
              <span>Ver catálogo</span>
              <svg class="w-3.5 h-3.5 transform group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
              </svg>
            </div>
          </div>
        </Link>
      </div>

      <!-- Confirmation -->
      <div class="bg-slate-900/30 border border-slate-800/50 rounded-2xl p-8 text-center">
        <div class="w-14 h-14 rounded-full bg-emerald-950/50 border border-emerald-800/40 flex items-center justify-center mx-auto mb-4">
          <svg class="w-7 h-7 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
          </svg>
        </div>
        <h2 class="text-xl font-bold text-white mb-2">Multi-Tenancy Funcionando ✓</h2>
        <p class="text-slate-400 text-sm max-w-xl mx-auto leading-relaxed">
          Este dashboard pertenece exclusivamente al tenant
          <strong class="text-indigo-400 font-mono">{{ tenantId }}</strong>.
          Cada tenant tiene su propio schema en PostgreSQL con usuarios, datos y sesiones completamente
          independientes. Prueba abriendo otro subdominio para comprobarlo.
        </p>
      </div>
    </main>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import { router, Link } from '@inertiajs/vue3'

import { Bar, Line } from 'vue-chartjs'
import {
  Chart as ChartJS,
  Title,
  Tooltip,
  Legend,
  BarElement,
  PointElement,
  LineElement,
  Filler,
  CategoryScale,
  LinearScale,
} from 'chart.js'

ChartJS.register(Title, Tooltip, Legend, BarElement, PointElement, LineElement, Filler, CategoryScale, LinearScale)

const props = defineProps({
  user: Object,
  tenantId: String,
  productsCount: Number,
  activeLeadsCount: Number,
  period: { type: String, default: '7d' },
  analyticsSummary: {
    type: Object,
    default: () => ({
      catalogVisits: 0,
      productViews: 0,
      videoClicks: 0,
      whatsappOrders: 0,
      whatsappUnits: 0,
      completedOrders: 0,
      soldUnits: 0,
      whatsappConversionRate: 0,
      closeRate: 0,
    }),
  },
  trendSeries: {
    type: Object,
    default: () => ({
      labels: [],
      catalogVisits: [],
      productViews: [],
      whatsappClicks: [],
      sales: [],
      videoClicks: [],
    }),
  },
  topViewed: { type: Array, default: () => [] },
  topLiked: { type: Array, default: () => [] },
  topSold: { type: Array, default: () => [] },
  topWhatsapp: { type: Array, default: () => [] },
  topVideo: { type: Array, default: () => [] },
})

const periods = [
  { value: 'today', label: 'Hoy' },
  { value: '7d', label: '7 días' },
  { value: '30d', label: '30 días' },
  { value: 'all', label: 'Histórico' },
]

const periodLabel = computed(() => {
  return periods.find(p => p.value === props.period)?.label || '7 días'
})

const changePeriod = (newPeriod) => {
  router.get(route('tenant.dashboard'), { period: newPeriod }, {
    preserveScroll: true,
    preserveState: true,
    replace: true,
  })
}

const hasTrendActivity = computed(() => {
  const s = props.trendSeries
  return [...(s.catalogVisits || []), ...(s.productViews || []), ...(s.whatsappClicks || []), ...(s.sales || [])]
    .some(v => Number(v) > 0)
})

const trendChartData = computed(() => ({
  labels: props.trendSeries.labels || [],
  datasets: [
    {
      label: 'Vistas Productos',
      data: props.trendSeries.productViews || [],
      borderColor: '#6366f1',
      backgroundColor: 'rgba(99, 102, 241, 0.15)',
      fill: true,
      tension: 0.35,
      pointRadius: 3,
    },
    {
      label: 'Visitas Catálogo',
      data: props.trendSeries.catalogVisits || [],
      borderColor: '#a855f7',
      backgroundColor: 'rgba(168, 85, 247, 0.08)',
      fill: false,
      tension: 0.35,
      pointRadius: 3,
    },
    {
      label: 'Intención WhatsApp',
      data: props.trendSeries.whatsappClicks || [],
      borderColor: '#14b8a6',
      backgroundColor: 'rgba(20, 184, 166, 0.1)',
      fill: false,
      tension: 0.35,
      pointRadius: 3,
    },
    {
      label: 'Unidades Vendidas',
      data: props.trendSeries.sales || [],
      borderColor: '#10b981',
      backgroundColor: 'rgba(16, 185, 129, 0.1)',
      fill: false,
      tension: 0.35,
      pointRadius: 3,
    },
  ],
}))

const trendChartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  interaction: { mode: 'index', intersect: false },
  plugins: {
    legend: {
      display: true,
      labels: { color: '#cbd5e1', boxWidth: 12, usePointStyle: true, font: { size: 11 } },
    },
    tooltip: {
      backgroundColor: 'rgba(15, 23, 42, 0.95)',
      titleColor: '#fff',
      bodyColor: '#cbd5e1',
      borderColor: 'rgba(51, 65, 85, 0.8)',
      borderWidth: 1,
      padding: 10,
      cornerRadius: 8,
    },
  },
  scales: {
    y: {
      beginAtZero: true,
      grid: { color: 'rgba(51, 65, 85, 0.3)' },
      ticks: { color: '#94a3b8', precision: 0 },
    },
    x: {
      grid: { display: false },
      ticks: { color: '#94a3b8', maxTicksLimit: 10 },
    },
  },
}

const activeChart = ref('views')

// Configuración global para dark mode
const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: { display: false },
    tooltip: {
      backgroundColor: 'rgba(15, 23, 42, 0.9)',
      titleColor: '#fff',
      bodyColor: '#cbd5e1',
      borderColor: 'rgba(51, 65, 85, 0.8)',
      borderWidth: 1,
      padding: 12,
      cornerRadius: 8,
    }
  },
  scales: {
    y: {
      beginAtZero: true,
      grid: { color: 'rgba(51, 65, 85, 0.3)' },
      ticks: { color: '#94a3b8', precision: 0 }
    },
    x: {
      grid: { display: false },
      ticks: {
        color: '#94a3b8',
        callback: function(val, index) {
          // Truncar etiquetas largas
          const label = this.getLabelForValue(val)
          return label.length > 15 ? label.substr(0, 15) + '...' : label
        }
      }
    }
  }
}

// Data dinámica basada en tab
const chartData = computed(() => {
  let list = []
  let labelAttr = ''
  let bgColors = []

  if (activeChart.value === 'views') {
    list = props.topViewed
    labelAttr = 'views'
    bgColors = 'rgba(79, 70, 229, 0.8)' // indigo-600
  } else if (activeChart.value === 'video') {
    list = props.topVideo
    labelAttr = 'video_clicks'
    bgColors = 'rgba(124, 58, 237, 0.8)' // violet-600
  } else if (activeChart.value === 'whatsapp') {
    list = props.topWhatsapp
    labelAttr = 'whatsapp_clicks'
    bgColors = 'rgba(13, 148, 136, 0.8)' // teal-600
  } else if (activeChart.value === 'sales') {
    list = props.topSold
    labelAttr = 'sales_count'
    bgColors = 'rgba(5, 150, 105, 0.8)' // emerald-600
  } else if (activeChart.value === 'likes') {
    list = props.topLiked
    labelAttr = 'likes'
    bgColors = 'rgba(225, 29, 72, 0.8)' // rose-600
  }

  // Filtrar solo los que tienen datos > 0
  const validData = list.filter(item => item[labelAttr] > 0)

  const datasetLabels = {
    views: 'Vistas',
    video: 'Clics / Reproducciones de video',
    whatsapp: 'Intención WhatsApp (unidades)',
    sales: 'Unidades vendidas',
    likes: 'Me gusta',
  }

  return {
    labels: validData.map(p => p.name),
    datasets: [
      {
        label: datasetLabels[activeChart.value] || 'Total',
        backgroundColor: bgColors,
        borderRadius: 6,
        data: validData.map(p => p[labelAttr])
      }
    ]
  }
})

const logout = () => {
  router.post(route('tenant.logout'))
}
</script>
