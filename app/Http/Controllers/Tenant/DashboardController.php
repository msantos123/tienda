<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Support\AnalyticsTracker;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $period = in_array($request->input('period'), ['today', '7d', '30d', 'all'], true)
            ? $request->input('period')
            : '7d';

        $activeLeadsCount = 0;
        try {
            $activeLeadsCount = Order::where('current_status', 'pendiente')->count();
        } catch (\Throwable $e) {
            Log::warning('No se pudo contar Orders en Dashboard: ' . $e->getMessage());
        }

        $hasAnalyticsTable = AnalyticsTracker::hasMetricsTable();
        $hasWhatsappCol = Schema::hasColumn('products', 'whatsapp_clicks');
        $hasVideoCol = Schema::hasColumn('products', 'video_clicks');

        $today = Carbon::today();
        [$kpiStart, $kpiEnd] = match ($period) {
            'today' => [$today->copy(), $today->copy()],
            '7d'    => [$today->copy()->subDays(6), $today->copy()],
            '30d'   => [$today->copy()->subDays(29), $today->copy()],
            default => [null, null], // 'all'
        };

        // Rango para la gráfica de tendencia diaria (7 días para today/7d, 30 días para 30d/all)
        $trendDays = in_array($period, ['30d', 'all'], true) ? 30 : 7;
        $trendStart = $today->copy()->subDays($trendDays - 1);

        $trendLabels = [];
        $dateKeys = [];
        for ($i = 0; $i < $trendDays; $i++) {
            $d = $trendStart->copy()->addDays($i);
            $dateKeys[] = $d->toDateString();
            $trendLabels[] = $d->format('d/m');
        }

        $trendMap = [
            'catalog_visit'  => array_fill_keys($dateKeys, 0),
            'product_view'   => array_fill_keys($dateKeys, 0),
            'whatsapp_click' => array_fill_keys($dateKeys, 0),
            'sale'           => array_fill_keys($dateKeys, 0),
            'video_click'    => array_fill_keys($dateKeys, 0),
        ];

        if ($hasAnalyticsTable) {
            $dailyRows = DB::table('analytics_daily_metrics')
                ->selectRaw('metric_date, event_type, SUM(total) as sum_total')
                ->whereBetween('metric_date', [$trendStart->toDateString(), $today->toDateString()])
                ->whereIn('event_type', array_keys($trendMap))
                ->groupBy('metric_date', 'event_type')
                ->get();

            foreach ($dailyRows as $row) {
                $dKey = substr((string) $row->metric_date, 0, 10);
                if (isset($trendMap[$row->event_type][$dKey])) {
                    $trendMap[$row->event_type][$dKey] = (int) $row->sum_total;
                }
            }
        }

        $trendSeries = [
            'labels'         => $trendLabels,
            'catalogVisits'  => array_values($trendMap['catalog_visit']),
            'productViews'   => array_values($trendMap['product_view']),
            'whatsappClicks' => array_values($trendMap['whatsapp_click']),
            'sales'          => array_values($trendMap['sale']),
            'videoClicks'    => array_values($trendMap['video_click']),
        ];

        // Cálculo de KPIs y Top 10 según el periodo seleccionado
        if ($period !== 'all' && $hasAnalyticsTable && $kpiStart && $kpiEnd) {
            $totalsByEvent = DB::table('analytics_daily_metrics')
                ->selectRaw('event_type, SUM(total) as sum_total')
                ->whereBetween('metric_date', [$kpiStart->toDateString(), $kpiEnd->toDateString()])
                ->groupBy('event_type')
                ->pluck('sum_total', 'event_type');

            $catalogVisits = (int) ($totalsByEvent['catalog_visit'] ?? 0);
            $productViews = (int) ($totalsByEvent['product_view'] ?? 0);
            $videoClicks = (int) ($totalsByEvent['video_click'] ?? 0);
            $whatsappUnits = (int) ($totalsByEvent['whatsapp_click'] ?? 0);
            $whatsappOrders = (int) ($totalsByEvent['order_whatsapp'] ?? 0);
            $completedOrders = (int) ($totalsByEvent['order_completed'] ?? 0);
            $soldUnits = (int) ($totalsByEvent['sale'] ?? 0);

            $topViewed = $this->topProductsByEvent('product_view', 'views', $kpiStart, $kpiEnd);
            $topVideo = $this->topProductsByEvent('video_click', 'video_clicks', $kpiStart, $kpiEnd);
            $topWhatsapp = $this->topProductsByEvent('whatsapp_click', 'whatsapp_clicks', $kpiStart, $kpiEnd);
            $topSold = $this->topProductsByEvent('sale', 'sales_count', $kpiStart, $kpiEnd);
            $topLiked = $this->topProductsByEvent('like', 'likes', $kpiStart, $kpiEnd);
        } else {
            // Histórico acumulado total
            $catalogVisits = (int) (tenant('catalog_visits') ?? 0);
            $productViews = (int) Product::sum('views');
            $videoClicks = $hasVideoCol ? (int) Product::sum('video_clicks') : 0;
            $whatsappUnits = $hasWhatsappCol ? (int) Product::sum('whatsapp_clicks') : 0;
            $soldUnits = (int) Product::sum('sales_count');

            $whatsappOrders = 0;
            $completedOrders = 0;
            try {
                $whatsappOrders = Order::where('reference', 'like', 'WEB-%')->count();
                $completedOrders = Order::where('current_status', 'completado')->count();
            } catch (\Throwable $e) {
            }

            $topViewed = Product::orderByDesc('views')->take(10)->get(['id', 'name', 'views']);
            $topLiked = Product::orderByDesc('likes')->take(10)->get(['id', 'name', 'likes']);
            $topSold = Product::orderByDesc('sales_count')->take(10)->get(['id', 'name', 'sales_count']);
            $topWhatsapp = $hasWhatsappCol
                ? Product::orderByDesc('whatsapp_clicks')->take(10)->get(['id', 'name', 'whatsapp_clicks'])
                : collect();
            $topVideo = $hasVideoCol
                ? Product::orderByDesc('video_clicks')->take(10)->get(['id', 'name', 'video_clicks'])
                : collect();
        }

        // Tasas de conversión (Vistas de producto -> Pedidos WhatsApp, y Pedidos -> Completados)
        $baseViews = max($productViews, $catalogVisits);
        $whatsappConversionRate = $baseViews > 0
            ? round(min(100, ($whatsappOrders / $baseViews) * 100), 1)
            : 0.0;

        $totalOrdersDenominator = max($whatsappOrders, $completedOrders);
        $closeRate = $totalOrdersDenominator > 0
            ? round(min(100, ($completedOrders / $totalOrdersDenominator) * 100), 1)
            : 0.0;

        $analyticsSummary = [
            'catalogVisits'          => $catalogVisits,
            'productViews'           => $productViews,
            'videoClicks'            => $videoClicks,
            'whatsappOrders'         => $whatsappOrders,
            'whatsappUnits'          => $whatsappUnits,
            'completedOrders'        => $completedOrders,
            'soldUnits'              => $soldUnits,
            'whatsappConversionRate' => $whatsappConversionRate,
            'closeRate'              => $closeRate,
        ];

        return Inertia::render('Tenant/Dashboard', [
            'user'             => auth()->user(),
            'tenantId'         => tenant('id'),
            'productsCount'    => Product::count(),
            'activeLeadsCount' => $activeLeadsCount,
            'period'           => $period,
            'analyticsSummary' => $analyticsSummary,
            'trendSeries'      => $trendSeries,
            'topViewed'        => $topViewed,
            'topLiked'         => $topLiked,
            'topSold'          => $topSold,
            'topWhatsapp'      => $topWhatsapp,
            'topVideo'         => $topVideo,
        ]);
    }

    private function topProductsByEvent(string $eventType, string $aliasColumn, Carbon $start, Carbon $end)
    {
        $rows = DB::table('analytics_daily_metrics as m')
            ->join('products as p', 'p.id', '=', 'm.product_id')
            ->selectRaw("p.id, p.name, SUM(m.total) as {$aliasColumn}")
            ->where('m.event_type', $eventType)
            ->where('m.product_id', '>', 0)
            ->whereBetween('m.metric_date', [$start->toDateString(), $end->toDateString()])
            ->groupBy('p.id', 'p.name')
            ->havingRaw('SUM(m.total) > 0')
            ->orderByDesc($aliasColumn)
            ->limit(10)
            ->get();

        return $rows->map(fn ($r) => [
            'id'          => (int) $r->id,
            'name'        => $r->name,
            $aliasColumn  => (int) $r->{$aliasColumn},
        ]);
    }
}
