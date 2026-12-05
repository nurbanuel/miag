<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Article;
use App\Models\Event;
use App\Models\News;
use App\Models\PolicyContent;
use App\Models\Report;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(\App\Services\YouTubeService $youtube): View
    {
        // MİARGEM TV: son 4 YouTube videosu (2 saat önbellekli; bağlantı sorununda son başarılı liste).
        $youtubeVideos = $youtube->getLatestVideos(4);
        $youtubeChannelUrl = $youtube->channelUrl();

        // "MİARGEM’den" bölümü: "Haberlerde Yer Alsın" işaretli tüm içerik modüllerinden son 4 yayın.
        $news = $this->newsFeed();

        // Manşet slider'ı: "Manşette Yer Alsın" işaretli en son 5 yayın; hiç yoksa son yayınlar.
        $heroSlides = $this->heroSlides();

        $featuredReports = Report::with('category')->latest('created_at')->latest('id')->take(3)->get();

        $featuredArticles = Article::with('author')->excludingCitizenGuide()->latest('published_at')->take(3)->get();

        $upcomingEvent = Event::where('starts_at', '>', now())->orderBy('starts_at')->first();

        return view('home', compact('youtubeVideos', 'youtubeChannelUrl', 'news', 'heroSlides', 'upcomingEvent', 'featuredReports', 'featuredArticles'));
    }

    /** "MİARGEM’den" bölümündeki kart sayısı (tasarımdaki 4'lü ızgara). */
    private const NEWS_LIMIT = 4;

    /**
     * "Haberlerde Yer Alsın" (show_in_news) işaretli, yayında olan içerikler tüm modüllerden
     * birleştirilir ve yayın tarihine göre (yoksa yüklenme tarihi) en yeniden eskiye sıralanır.
     * Not: Haber kayıtları toplu aktarıldığı için created_at değerleri aynıdır; bu nedenle
     * sıralamada önce yayın tarihi esas alınır.
     */
    private function newsFeed(): Collection
    {
        return collect($this->modules())
            ->flatMap(function (array $module) {
                [, $model, $dateColumn] = $module;

                return $model::with(['category', 'subCategory'])
                    ->where('show_in_news', true)
                    ->orderByDesc($dateColumn)
                    ->orderByDesc('created_at')
                    ->take(self::NEWS_LIMIT)
                    ->get()
                    ->map(fn ($item) => $this->normalizeNewsCard($item, $module));
            })
            ->sortByDesc(fn (array $card) => [$card['date']?->getTimestamp() ?? 0, $card['created_at']?->getTimestamp() ?? 0])
            ->take(self::NEWS_LIMIT)
            ->values();
    }

    /** Kart verisi: başlık, spot, görsel, adres, tarih ve görsel altı etiketi (alt kategori). */
    private function normalizeNewsCard(Model $item, array $module): array
    {
        [$type, , $dateColumn, $moduleLabel, $route] = $module;

        $label = $item->subCategory?->name
            ?? match ($type) {
                'news' => __('Haber'),
                'report' => $item->sub_category ?: __('Rapor'),            // Rapor / Analiz
                'announcement' => __('Duyuru'),
                'event' => __('Etkinlik'),
                default => $item->category?->name ?? __($moduleLabel),
            };

        return [
            'type' => $type,
            'title' => $item->title,
            'spot' => $item->lead,
            'image' => $item->featured_image ? asset('storage/'.$item->featured_image) : null,
            'url' => $item instanceof Article ? $item->publicUrl() : lroute($route, $item),
            'date' => $item->{$dateColumn} ?? $item->created_at,
            'label' => $label,
            'created_at' => $item->created_at,
        ];
    }

    /** Manşet slider'ındaki en fazla slayt sayısı. */
    private const HERO_LIMIT = 5;

    /**
     * [tür, model, tarih sütunu, modül adı, detay rotası]
     * Pasif (is_active = false) içerikler modellerin global kapsamıyla zaten dışarıda kalır.
     */
    private function modules(): array
    {
        return [
            ['report', Report::class, 'published_at', 'Rapor ve Analizler', 'reports.show'],
            ['article', Article::class, 'published_at', 'Yazılar', 'articles.show'],
            ['policy', PolicyContent::class, 'published_at', 'Politika ve Mevzuat', 'policy.show'],
            ['news', News::class, 'published_at', 'Haberler', 'news.show'],
            ['event', Event::class, 'starts_at', 'Etkinlikler', 'events.show'],
            ['announcement', Announcement::class, 'created_at', 'Duyurular', 'announcements.show'],
        ];
    }

    /**
     * "Manşette Yer Alsın" işaretli ve manşet görünürlük aralığındaki yayınlar, tüm modüllerden
     * ortak yapıda birleştirilir; en son yüklenenden en eskiye sıralanıp ilk 5'i alınır.
     * Hiç işaretli yayın yoksa boş manşet oluşmaması için son yayımlanan rapor/yazı/haber/politika
     * içerikleri yedek olarak gösterilir.
     */
    private function heroSlides(): Collection
    {
        $now = now();

        $featured = collect($this->modules())->flatMap(function (array $module) use ($now) {
            [, $model, $dateColumn] = $module;

            return $model::with('category')
                ->where('is_featured', true)
                ->where(fn ($q) => $q->whereNull('visibility_start')->orWhere('visibility_start', '<=', $now))
                ->where(fn ($q) => $q->whereNull('visibility_end')->orWhere('visibility_end', '>=', $now))
                ->latest('created_at')
                ->take(self::HERO_LIMIT)
                ->get()
                ->map(fn ($item) => $this->normalizeSlide($item, $module));
        });

        $featured = $featured
            ->sortByDesc(fn (array $slide) => $slide['created_at']?->getTimestamp() ?? 0)
            ->take(self::HERO_LIMIT)
            ->values();

        // İşaretli yayın 5'ten azsa kalan yerler en son yayımlanan rapor / yazı / politika / haber
        // içerikleriyle tamamlanır (işaretliler önce gelir, aynı kayıt iki kez gösterilmez).
        $missing = self::HERO_LIMIT - $featured->count();

        if ($missing > 0) {
            $taken = $featured->pluck('key')->all();

            $latest = collect($this->modules())
                ->filter(fn (array $module) => in_array($module[0], ['report', 'article', 'policy', 'news'], true))
                ->flatMap(function (array $module) use ($now) {
                    [, $model, $dateColumn] = $module;

                    return $model::with('category')
                        ->whereNotNull($dateColumn)
                        ->where($dateColumn, '<=', $now)
                        ->latest($dateColumn)
                        ->take(self::HERO_LIMIT)
                        ->get()
                        ->map(fn ($item) => $this->normalizeSlide($item, $module));
                })
                ->reject(fn (array $slide) => in_array($slide['key'], $taken, true))
                ->sortByDesc(fn (array $slide) => $slide['date']?->getTimestamp() ?? 0)
                ->take($missing);

            $featured = $featured->concat($latest)->values();
        }

        return $featured;
    }

    /** Farklı modüllerdeki kayıtları manşet kartının beklediği ortak yapıya çevirir. */
    private function normalizeSlide(Model $item, array $module): array
    {
        [$type, , $dateColumn, $moduleLabel, $route] = $module;

        $typeLabel = match ($type) {
            'report' => $item->type_label,                                   // RAPOR / ANALİZ
            'article' => $item->isCitizenGuide() ? ($item->subCategory?->name ?? $item->category?->name) : ($item->category?->name ?: __('YAZI')),              // Yazı kategorisi
            default => __($moduleLabel),
        };

        return [
            'key' => $type.':'.$item->getKey(),
            'type' => $type,
            'title' => $item->title,
            'spot' => $item->lead,
            'date' => $item->{$dateColumn} ?? $item->created_at,
            'url' => $item instanceof Article ? $item->publicUrl() : lroute($route, $item),
            'image' => $item->featured_image ? asset('storage/'.$item->featured_image) : null,
            'module' => $moduleLabel,
            'type_label' => $typeLabel,
            'is_analysis' => $item instanceof Report && $item->isAnalysis(),
            'category' => $item->category?->name,
            'has_360_badge' => (bool) $item->has_360_badge,
            'created_at' => $item->created_at,
        ];
    }
}
