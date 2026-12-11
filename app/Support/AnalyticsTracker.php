<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AnalyticsTracker
{
    /**
     * Patrones conocidos de bots, crawlers, spiders y previsualizadores de enlaces (WhatsApp, Meta, Google, TikTok, etc.).
     */
    private const BOT_PATTERNS = [
        'bot',
        'crawl',
        'spider',
        'slurp',
        'whatsapp',
        'facebookexternalhit',
        'facebot',
        'meta-externalagent',
        'meta-externalfetcher',
        'twitterbot',
        'telegrambot',
        'discordbot',
        'linkedinbot',
        'slackbot',
        'pinterest',
        'tiktokspider',
        'bytespider',
        'mediapartners-google',
        'adsbot-google',
        'apis-google',
        'googleother',
        'applebot',
        'petalbot',
        'semrush',
        'ahrefs',
        'mj12bot',
        'dotbot',
        'headlesschrome',
        'phantomjs',
        'playwright',
        'puppeteer',
        'selenium',
        'lighthouse',
        'pagespeed',
        'gtmetrix',
        'uptimerobot',
        'pingdom',
        'statuscake',
        'curl/',
        'wget/',
        'python-requests',
        'python-urllib',
        'go-http-client',
        'java/',
        'okhttp',
        'apache-httpclient',
        'postmanruntime',
        'insomnia',
    ];

    /**
     * Detecta si la petición proviene de un bot, crawler, previsualizador de links o prefetch en segundo plano.
     */
    public static function isBot(Request $request): bool
    {
        if ($request->isMethod('HEAD')) {
            return true;
        }

        // Ignorar prefetches especulativos del navegador
        $purpose = strtolower((string) ($request->header('Sec-Purpose') ?? $request->header('Purpose') ?? $request->header('X-Moz') ?? ''));
        if (str_contains($purpose, 'prefetch') || str_contains($purpose, 'preview')) {
            return true;
        }

        $ua = strtolower(trim((string) $request->userAgent()));
        if ($ua === '' || strlen($ua) < 12) {
            return true;
        }

        foreach (self::BOT_PATTERNS as $pattern) {
            if (str_contains($ua, $pattern)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Incrementa de forma atómica un evento diario en analytics_daily_metrics.
     * Usa product_id = 0 para métricas globales de tienda (ej. catalog_visit, order_whatsapp, order_completed).
     */
    public static function record(string $eventType, int $productId = 0, int $amount = 1, ?CarbonInterface $date = null): void
    {
        if ($amount <= 0 || !self::hasMetricsTable()) {
            return;
        }

        $metricDate = ($date ?? now())->toDateString();
        $now = now()->toDateTimeString();
        $driver = DB::getDriverName();

        try {
            if ($driver === 'mysql' || $driver === 'mariadb') {
                DB::statement(
                    'INSERT INTO analytics_daily_metrics (metric_date, event_type, product_id, total, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE total = total + VALUES(total), updated_at = VALUES(updated_at)',
                    [$metricDate, $eventType, $productId, $amount, $now, $now]
                );
            } else {
                // PostgreSQL y SQLite
                DB::statement(
                    'INSERT INTO analytics_daily_metrics (metric_date, event_type, product_id, total, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?)
                     ON CONFLICT (metric_date, event_type, product_id)
                     DO UPDATE SET total = analytics_daily_metrics.total + EXCLUDED.total, updated_at = EXCLUDED.updated_at',
                    [$metricDate, $eventType, $productId, $amount, $now, $now]
                );
            }
        } catch (\Throwable $e) {
            // No interrumpir el flujo comercial si ocurre algún error de analítica
        }
    }

    /**
     * Revierte un conteo diario sin bajar de 0 (útil cuando un pedido completado se cancela o elimina).
     */
    public static function decrement(string $eventType, int $productId = 0, int $amount = 1, ?CarbonInterface $date = null): void
    {
        if ($amount <= 0 || !self::hasMetricsTable()) {
            return;
        }

        $metricDate = ($date ?? now())->toDateString();

        try {
            $row = DB::table('analytics_daily_metrics')
                ->where('metric_date', $metricDate)
                ->where('event_type', $eventType)
                ->where('product_id', $productId)
                ->first(['id', 'total']);

            if ($row && (int) $row->total > 0) {
                DB::table('analytics_daily_metrics')
                    ->where('id', $row->id)
                    ->update([
                        'total'      => max(0, (int) $row->total - $amount),
                        'updated_at' => now(),
                    ]);
            }
        } catch (\Throwable $e) {
        }
    }

    public static function hasMetricsTable(): bool
    {
        try {
            return Schema::hasTable('analytics_daily_metrics');
        } catch (\Throwable $e) {
            return false;
        }
    }
}
