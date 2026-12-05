<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

/**
 * Rehberler (Vatandaş Rehberi, Belediye Hizmet Rehberi).
 *
 * Rehber içerikleri tarihsel olarak "articles" tablosunda, "Rehberler" ana kategorisi altında
 * tutulur ve ön yüz (/vatandas-rehberi, makale detay, manşet ve MİARGEM’den blokları) bu tablodan
 * okur. Mevcut kayıtlar hiçbir taşıma yapılmadan korunsun diye bu model aynı tabloyu kullanır;
 * yalnızca "Rehberler" ana kategorisindeki kayıtlarla sınırlandırılır.
 */
class Guide extends Article
{
    public const ROOT_CATEGORY_SLUG = 'rehberler';

    protected $table = 'articles';

    protected static function booted(): void
    {
        parent::booted();

        static::addGlobalScope('guides', function (Builder $query) {
            $query->where($query->qualifyColumn('category_id'), static::rootCategoryId());
        });

        // Veritabanında author_id zorunlu; rehberlerde yazar gösterilmediği için otomatik atanır.
        static::creating(function (self $guide) {
            if (blank($guide->author_id)) {
                $guide->author_id = static::defaultAuthorId();
            }
        });

        // Ana kategori her zaman "Rehberler" olarak sabitlenir.
        static::saving(function (self $guide) {
            $guide->category_id = static::rootCategoryId();
        });
    }

    public static function rootCategoryId(): ?int
    {
        return once(fn () => Category::where('slug', self::ROOT_CATEGORY_SLUG)->value('id'));
    }

    /** Mevcut rehberlerin kurumsal yazarı (yoksa ilk yazar). */
    public static function defaultAuthorId(): ?int
    {
        return static::withoutGlobalScopes()->where('category_id', static::rootCategoryId())->latest('id')->value('author_id')
            ?? Author::query()->orderBy('id')->value('id');
    }

    /** Alt kategori seçenekleri: Vatandaş Rehberi, Belediye Hizmet Rehberi. */
    public static function subCategoryOptions(): array
    {
        return Category::where('parent_id', static::rootCategoryId())->orderByRaw("slug = 'vatandas-rehberi' desc")->orderBy('name')->pluck('name', 'id')->all();
    }
}
