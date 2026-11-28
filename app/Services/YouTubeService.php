<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * MİARGEM TV YouTube kanalının son videoları — API anahtarı gerektirmez.
 *
 * 1) Kanal sayfasından UC… ile başlayan kanal kimliği (channelId) ayıklanır ve kalıcı önbelleğe alınır.
 * 2) YouTube'un resmî RSS akışı (feeds/videos.xml) okunur, son videolar ayrıştırılır.
 * 3) Sonuç 2 saat önbellekte tutulur; her başarılı sonuç ayrıca "yedek" anahtarına yazılır.
 *    YouTube'a ulaşılamazsa sayfa hataya düşmez, son başarılı liste (yoksa boş dizi) gösterilir.
 */
class YouTubeService
{
    private const CHANNEL_ID_KEY = 'miargem_youtube_channel_id';

    private const VIDEOS_KEY = 'miargem_youtube_latest_videos';

    private const FALLBACK_KEY = 'miargem_youtube_latest_videos_fallback';

    private const USER_AGENT = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Safari/537.36';

    public function channelUrl(): string
    {
        return (string) config('services.youtube.channel_url', 'https://www.youtube.com/@M%C4%B0ARGEMTV');
    }

    /**
     * @return list<array{id: string, title: string, url: string, thumbnail: string, published_at: string, published_iso: ?string}>
     */
    public function getLatestVideos(int $limit = 4): array
    {
        $cached = Cache::get(self::VIDEOS_KEY);
        if (is_array($cached)) {
            return array_slice($cached, 0, $limit);
        }

        try {
            $videos = $this->fetchVideos();
        } catch (Throwable $e) {
            Log::warning('YouTube videoları alınamadı: '.$e->getMessage());
            $videos = [];
        }

        if ($videos !== []) {
            Cache::put(self::VIDEOS_KEY, $videos, now()->addHours(2));
            Cache::forever(self::FALLBACK_KEY, $videos);
        } else {
            // Bağlantı sorunu: son başarılı liste gösterilir; YouTube'u her istekte yormamak için
            // kısa bir süre sonra (10 dk) yeniden denenir.
            $videos = Cache::get(self::FALLBACK_KEY, []);
            Cache::put(self::VIDEOS_KEY, $videos, now()->addMinutes(10));
        }

        return array_slice($videos, 0, $limit);
    }

    /** Önbelleği temizler (ör. kanal değiştiğinde). Yedek liste korunur. */
    public function flush(): void
    {
        Cache::forget(self::VIDEOS_KEY);
        Cache::forget(self::CHANNEL_ID_KEY);
    }

    private function fetchVideos(): array
    {
        $channelId = $this->channelId();
        if (! $channelId) {
            return [];
        }

        $response = $this->http()->get('https://www.youtube.com/feeds/videos.xml', ['channel_id' => $channelId]);
        if (! $response->successful()) {
            return [];
        }

        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($response->body());
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if ($xml === false) {
            return [];
        }

        $xml->registerXPathNamespace('atom', 'http://www.w3.org/2005/Atom');
        $videos = [];

        foreach ($xml->entry as $entry) {
            $yt = $entry->children('http://www.youtube.com/xml/schemas/2015');
            $media = $entry->children('http://search.yahoo.com/mrss/');
            $id = trim((string) $yt->videoId);

            if ($id === '' || ! preg_match('/^[A-Za-z0-9_-]{6,20}$/', $id)) {
                continue;
            }

            $title = trim((string) ($media->group->title ?? '')) ?: trim((string) $entry->title);
            $published = trim((string) $entry->published);
            $date = $published !== '' ? Carbon::parse($published)->timezone(config('app.timezone')) : null;

            $videos[] = [
                'id' => $id,
                'title' => $title,
                'url' => 'https://www.youtube.com/watch?v='.$id,
                'thumbnail' => 'https://i.ytimg.com/vi/'.$id.'/hqdefault.jpg',
                'published_at' => $date ? $date->locale('tr')->translatedFormat('j F Y') : '',
                'published_iso' => $date?->toIso8601String(),
            ];
        }

        return $videos;
    }

    /** Kanal sayfasından UC… kanal kimliği; bulunursa kalıcı önbelleğe alınır. */
    private function channelId(): ?string
    {
        $configured = config('services.youtube.channel_id');
        if (is_string($configured) && preg_match('/^UC[A-Za-z0-9_-]{22}$/', $configured)) {
            return $configured;
        }

        $cached = Cache::get(self::CHANNEL_ID_KEY);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $response = $this->http()->get($this->channelUrl());
        if (! $response->successful()) {
            return null;
        }

        $html = $response->body();
        $patterns = [
            '/"externalId"\s*:\s*"(UC[A-Za-z0-9_-]{22})"/',
            '/"channelId"\s*:\s*"(UC[A-Za-z0-9_-]{22})"/',
            '#<link rel="canonical" href="https://www\.youtube\.com/channel/(UC[A-Za-z0-9_-]{22})"#',
            '#feeds/videos\.xml\?channel_id=(UC[A-Za-z0-9_-]{22})#',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $html, $m)) {
                return Cache::rememberForever(self::CHANNEL_ID_KEY, fn () => $m[1]);
            }
        }

        return null;
    }

    private function http(): \Illuminate\Http\Client\PendingRequest
    {
        return Http::withHeaders([
            'User-Agent' => self::USER_AGENT,
            'Accept-Language' => 'tr-TR,tr;q=0.9,en;q=0.8',
            'Cookie' => 'CONSENT=YES+',
        ])->connectTimeout(3)->timeout(6);
    }
}
