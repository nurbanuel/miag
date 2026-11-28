<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Ana / alt kategori hiyerarşisi. Tekrar çalıştırılabilir (idempotent) ve veri kaybı yapmaz:
 * - Var olan kategoriler slug'larına (yoksa adlarına) göre bulunur, ID'leri korunur.
 * - Daha önce ana kategori olan bir kayıt alt kategoriye dönüştürülürse, ona bağlı içerikler
 *   category_id = yeni ana kategori, sub_category_id = bu kategori olacak şekilde taşınır.
 * Sorgular model olayları tetiklenmeden yapılır (ad değişince slug değişmesin).
 */
class CategorySeeder extends Seeder
{
    /** [ana kategori adı, slug, eski adlar] => [[alt kategori adı, slug], …] */
    public const HIERARCHY = [
        ['MİARGEM’den', 'haberler', ['Haberler'], [['Haber', 'haber'], ['Duyuru', 'haberler-duyuru'], ['Açıklama', 'aciklama']]],
        ['Rapor ve Analizler', 'rapor-ve-analizler', [], [['Rapor', 'rapor'], ['Analiz', 'analiz']]],
        ['Politika ve Mevzuat', 'politika-ve-mevzuat', [], [['Mevzuat Etki Notu', 'mevzuat-etki-notu'], ['Düzenleme Önerileri', 'duzenleme-onerileri'], ['Politika Gündemi', 'politika-gundemi']]],
        ['Rehberler', 'rehberler', [], [['Vatandaş Rehberi', 'vatandas-rehberi'], ['Belediye Hizmet Rehberi', 'belediye-hizmet-rehberi']]],
    ];

    private const CONTENT_TABLES = ['articles', 'reports', 'news', 'policy_contents', 'events', 'announcements'];

    public function run(): void
    {
        DB::transaction(function () {
            foreach (self::HIERARCHY as [$name, $slug, $oldNames, $children]) {
                $parentId = $this->upsert($name, $slug, null, $oldNames);

                foreach ($children as [$childName, $childSlug]) {
                    $this->upsert($childName, $childSlug, $parentId);
                }
            }
        });
    }

    private function upsert(string $name, string $slug, ?int $parentId, array $oldNames = []): int
    {
        $now = now();
        $query = DB::table('categories');

        // 1) Aynı üst kategori altında aynı ad, 2) slug, 3) (ana kategoriler için) eski adlar.
        $existing = ($parentId ? (clone $query)->where('parent_id', $parentId)->where('name', $name)->first() : null)
            ?? (clone $query)->where('slug', $slug)->first()
            ?? ($oldNames ? (clone $query)->whereNull('parent_id')->whereIn('name', $oldNames)->first() : null)
            ?? ($parentId === null ? (clone $query)->whereNull('parent_id')->where('name', $name)->first() : null);

        if (! $existing) {
            return DB::table('categories')->insertGetId([
                'name' => $name,
                'slug' => $this->uniqueSlug($slug),
                'parent_id' => $parentId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $wasRoot = $existing->parent_id === null;
        $changes = [];
        if ($existing->name !== $name) {
            $changes['name'] = $name;
        }
        if ($existing->parent_id !== $parentId) {
            $changes['parent_id'] = $parentId;
        }
        if ($changes) {
            DB::table('categories')->where('id', $existing->id)->update($changes + ['updated_at' => $now]);
        }

        // Ana kategoriden alt kategoriye dönüşen kayıt: bağlı içerikler yeni yapıya taşınır.
        if ($wasRoot && $parentId !== null) {
            foreach (self::CONTENT_TABLES as $table) {
                DB::table($table)->where('category_id', $existing->id)->update([
                    'category_id' => $parentId,
                    'sub_category_id' => $existing->id,
                ]);
            }
        }

        return (int) $existing->id;
    }

    private function uniqueSlug(string $slug): string
    {
        $candidate = $slug;
        for ($i = 2; DB::table('categories')->where('slug', $candidate)->exists(); $i++) {
            $candidate = $slug.'-'.$i;
        }

        return $candidate;
    }
}
