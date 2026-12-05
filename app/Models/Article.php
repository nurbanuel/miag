<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Article extends Model
{
    use HasFactory, \App\Models\Concerns\HasAutoSlug, \App\Models\Concerns\HasPublishingFields;

    protected $fillable = [
        'category_id',
        'author_id',
        'slug',
        'title',
        'excerpt',
        'content',
        'featured_image',
        'published_at',
        'is_featured',
        'visibility_start',
        'visibility_end',
        'has_360_badge',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'visibility_start' => 'datetime',
            'visibility_end' => 'datetime',
            'has_360_badge' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /** Rehberler ana kategorisinin slug'ı. */
    public const GUIDES_ROOT_SLUG = 'rehberler';

    /**
     * Rehberler menüsündeki alt kategoriler: URL parçası => alt kategori slug'ı.
     */
    public const CITIZEN_GUIDE_CATEGORIES = [
        'vatandas-rehberi' => 'vatandas-rehberi',
        'belediye-hizmet-rehberi' => 'belediye-hizmet-rehberi',
    ];

    /** Rehberler ana kategorisindeki içerikler; $key verilirse yalnızca o alt kategori. */
    public function scopeCitizenGuide($query, ?string $key = null)
    {
        $query->whereHas('category', fn ($q) => $q->where('slug', self::GUIDES_ROOT_SLUG));

        if ($key !== null) {
            $query->whereHas('subCategory', fn ($q) => $q->where('slug', self::CITIZEN_GUIDE_CATEGORIES[$key]));
        }

        return $query;
    }

    public function scopeExcludingCitizenGuide($query)
    {
        return $query->where(fn ($q) => $q->whereNull('category_id')->orWhereDoesntHave('category', fn ($q) => $q->where('slug', self::GUIDES_ROOT_SLUG)));
    }

    public function isCitizenGuide(): bool
    {
        return $this->category?->slug === self::GUIDES_ROOT_SLUG;
    }

    /** Ön yüz adresi: rehberler /rehberler/{slug}, diğer yazılar /yazilar/{slug}. */
    public function publicUrl(): string
    {
        return lroute($this->isCitizenGuide() ? 'guides.show' : 'articles.show', $this);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    /**
     * İçerikteki kelime sayısından (dakikada ~200 kelime) okuma süresi, ör. "4 dk okuma".
     */
    public function getReadingTimeAttribute(): string
    {
        $text = html_entity_decode(strip_tags((string) $this->content), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Türkçe karakterler kelime içi sayılsın diye ek karakter listesi verilir.
        $words = str_word_count($text, 0, 'çÇğĞıİöÖşŞüÜâÂîÎûÛ0123456789');

        return max(1, (int) ceil($words / 200)).' dk okuma';
    }

    protected static function booted(): void
    {
        // Eski "excerpt" sütunu (zorunlu) spot ile eşitlenir; mevcut kartlar/arama çalışmaya devam eder.
        static::saving(function (self $article) {
            if (filled($article->spot)) {
                $article->excerpt = $article->spot;
            } elseif (blank($article->excerpt)) {
                $article->excerpt = '';
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function category(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
