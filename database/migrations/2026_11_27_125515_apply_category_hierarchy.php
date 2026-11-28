<?php

use Database\Seeders\CategorySeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Kategori hiyerarşisini canlı veritabanına da uygular (Haberler → MİARGEM’den, Rapor ve
     * Analizler, Politika ve Mevzuat, Rehberler ve alt kategorileri). Ayrıntılar CategorySeeder'da.
     */
    public function up(): void
    {
        (new CategorySeeder)->run();
    }

    public function down(): void
    {
        // Veri taşıması geri alınmaz.
    }
};
