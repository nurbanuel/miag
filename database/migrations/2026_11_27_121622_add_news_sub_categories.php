<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * "Haberler" ana kategorisinin alt kategorileri: Haber, Duyuru, Açıklama.
     * Ana sayfadaki "MİARGEM'den" kartlarında yayının alt kategorisi olarak gösterilir.
     */
    private array $children = [
        ['name' => 'Haber', 'slug' => 'haber'],
        ['name' => 'Duyuru', 'slug' => 'haberler-duyuru'],
        ['name' => 'Açıklama', 'slug' => 'aciklama'],
    ];

    public function up(): void
    {
        $now = now();
        $parentId = DB::table('categories')->where('slug', 'haberler')->value('id');

        if (! $parentId) {
            $parentId = DB::table('categories')->insertGetId([
                'name' => 'Haberler', 'slug' => 'haberler', 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        foreach ($this->children as $child) {
            $exists = DB::table('categories')->where('parent_id', $parentId)->where('name', $child['name'])->exists();
            if (! $exists) {
                $slug = $child['slug'];
                for ($i = 2; DB::table('categories')->where('slug', $slug)->exists(); $i++) {
                    $slug = $child['slug'].'-'.$i;
                }
                DB::table('categories')->insert([
                    'parent_id' => $parentId, 'name' => $child['name'], 'slug' => $slug, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        // Mevcut "Haberler" kategorisindeki ve alt kategorisi boş olan yayınlar "Haber" olarak işaretlenir.
        $haberId = DB::table('categories')->where('parent_id', $parentId)->where('name', 'Haber')->value('id');
        DB::table('news')->where('category_id', $parentId)->whereNull('sub_category_id')->update(['sub_category_id' => $haberId]);
    }

    public function down(): void
    {
        $parentId = DB::table('categories')->where('slug', 'haberler')->value('id');
        if ($parentId) {
            DB::table('categories')->where('parent_id', $parentId)->whereIn('name', array_column($this->children, 'name'))->delete();
        }
    }
};
