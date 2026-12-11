<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

class VideoUrlNormalizer
{
    /**
     * Normaliza URLs de video. Si es un enlace corto de TikTok (vm.tiktok.com, vt.tiktok.com, tiktok.com/t/...),
     * sigue la redirección HTTP para obtener la URL larga con /video/{id} apta para embebido.
     */
    public static function normalize(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }

        $url = trim($url);
        if ($url === '') {
            return null;
        }

        if (!str_contains(strtolower($url), 'tiktok.com')) {
            return $url;
        }

        // Si ya contiene el ID numérico del video en formato largo o /v/{id}, limpiamos query params de tracking
        if ($canonical = self::extractCleanTiktokVideoUrl($url)) {
            return $canonical;
        }

        // Si es un enlace acortado (vm.tiktok.com, vt.tiktok.com, tiktok.com/t/, etc.), resolver redirección
        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
                'Range'      => 'bytes=0-1024',
            ])
                ->timeout(5)
                ->connectTimeout(3)
                ->withOptions([
                    'allow_redirects' => [
                        'max'             => 5,
                        'track_redirects' => true,
                    ],
                ])
                ->get($url);

            $effectiveUrl = (string) ($response->effectiveUri() ?? '');
            if ($effectiveUrl !== '') {
                if ($canonical = self::extractCleanTiktokVideoUrl($effectiveUrl)) {
                    return $canonical;
                }

                // Si redirigió a otra URL válida de tiktok.com (ej. /photo/...), quitar query string innecesario
                if (str_contains(strtolower($effectiveUrl), 'tiktok.com')) {
                    return strtok($effectiveUrl, '?') ?: $effectiveUrl;
                }
            }
        } catch (\Throwable $e) {
            // Si TikTok bloquea o hay timeout de red, conservamos la URL original para usar la tarjeta de respaldo
        }

        return $url;
    }

    /**
     * Determina si un video_url de TikTok aún está en formato corto sin ID numérico extraíble.
     */
    public static function isUnresolvedShortTiktok(?string $url): bool
    {
        if (empty($url) || !str_contains(strtolower($url), 'tiktok.com')) {
            return false;
        }

        return self::extractCleanTiktokVideoUrl($url) === null;
    }

    private static function extractCleanTiktokVideoUrl(string $url): ?string
    {
        if (preg_match('#tiktok\.com/(@[^/?\#]+)/video/(\d+)#i', $url, $m)) {
            return "https://www.tiktok.com/{$m[1]}/video/{$m[2]}";
        }

        if (preg_match('#tiktok\.com/(?:v|embed/v2|player/v1)/(\d+)#i', $url, $m)) {
            return "https://www.tiktok.com/video/{$m[1]}";
        }

        if (preg_match('#tiktok\.com/.*?(?:/video/)(\d+)#i', $url, $m)) {
            return "https://www.tiktok.com/video/{$m[1]}";
        }

        return null;
    }
}
