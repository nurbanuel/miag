<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rehberler yeniden yapılandırması (veri kaybı yok):
 * - "Rehberler" ana kategorisi altında yalnızca "Vatandaş Rehberi" ve "Belediye Hizmet Rehberi" kalır.
 * - "Bunları Biliyor musunuz?" kategorisine bağlı tüm içerikler
 *   category_id = Rehberler, sub_category_id = Vatandaş Rehberi olacak şekilde taşınır; ardından kategori silinir.
 * - Üst menüdeki "Vatandaş Rehberi" öğesi "Rehberler" (/rehberler) olur; alt menü iki rehberden oluşur.
 */
return new class extends Migration
{
    private const CONTENT_TABLES = ['articles', 'reports', 'news', 'policy_contents', 'events', 'announcements'];

    public function up(): void
    {
        DB::transaction(function () {
            $now = now();

            $rootId = $this->ensureCategory('Rehberler', 'rehberler', null);
            $citizenId = $this->ensureCategory('Vatandaş Rehberi', 'vatandas-rehberi', $rootId);
            $municipalId = $this->ensureCategory('Belediye Hizmet Rehberi', 'belediye-hizmet-rehberi', $rootId);

            // "Bunları Biliyor musunuz?" (ana veya alt kategori olarak) + Rehberler altındaki diğer alt kategoriler.
            $obsolete = DB::table('categories')
                ->where(fn ($q) => $q->where('slug', 'like', '%biliyor-musunuz%')
                    ->orWhere('name', 'like', '%iliyor mu%')
                    ->orWhere(fn ($q) => $q->where('parent_id', $rootId)->whereNotIn('id', [$citizenId, $municipalId])))
                ->whereNotIn('id', [$rootId, $citizenId, $municipalId])
                ->pluck('id');

            if ($obsolete->isEmpty()) {
                return;
            }

            foreach (self::CONTENT_TABLES as $table) {
                if (! Schema::hasTable($table)) {
                    continue;
                }

                DB::table($table)
                    ->where(fn ($q) => $q->whereIn('category_id', $obsolete)->orWhereIn('sub_category_id', $obsolete))
                    ->update(['category_id' => $rootId, 'sub_category_id' => $citizenId, 'updated_at' => $now]);
            }

            // Kaldırılacak kategorinin olası alt kategorileri kökte kalmasın diye boşa çıkarılır.
            DB::table('categories')->whereIn('parent_id', $obsolete)->update(['parent_id' => null, 'updated_at' => $now]);
            DB::table('categories')->whereIn('id', $obsolete)->delete();
        });

        $this->updateHeaderMenu();
    }

    public function down(): void
    {
        // Veri birleştirme geri alınamaz (hangi kaydın hangi kategoriden geldiği tutulmaz).
    }

    private function ensureCategory(string $name, string $slug, ?int $parentId): int
    {
        $existing = DB::table('categories')->where('slug', $slug)->first();

        if ($existing) {
            if ($existing->parent_id !== $parentId) {
                DB::table('categories')->where('id', $existing->id)->update(['parent_id' => $parentId, 'updated_at' => now()]);
            }

            return (int) $existing->id;
        }

        return (int) DB::table('categories')->insertGetId([
            'name' => $name,
            'slug' => $slug,
            'parent_id' => $parentId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function updateHeaderMenu(): void
    {
        if (! Schema::hasTable('site_settings') || ! Schema::hasColumn('site_settings', 'header_menu')) {
            return;
        }

        $guides = [
            'title' => 'Rehberler',
            'url' => '/rehberler',
            'children' => [
                ['title' => 'Vatandaş Rehberi', 'url' => '/rehberler/vatandas-rehberi'],
                ['title' => 'Belediye Hizmet Rehberi', 'url' => '/rehberler/belediye-hizmet-rehberi'],
            ],
        ];

        foreach (DB::table('site_settings')->get(['id', 'header_menu']) as $row) {
            $items = json_decode((string) $row->header_menu, true);
            if (! is_array($items)) {
                continue;
            }

            $items = array_map(
                fn ($item) => in_array($item['url'] ?? '', ['/vatandas-rehberi', '/rehberler'], true) ? $guides : $item,
                $items
            );

            DB::table('site_settings')->where('id', $row->id)->update([
                'header_menu' => json_encode($items, JSON_UNESCAPED_UNICODE),
            ]);
        }
    }
};
