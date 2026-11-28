<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->string('social_facebook')->nullable();
            $table->string('social_x')->nullable();
            $table->string('social_instagram')->nullable();
        });

        // Kurumsal iletişim bilgileri (Kurumsal sayfası ve İletişim sayfası bu kayıttan beslenir).
        DB::table('site_settings')->update([
            'contact_address' => 'Öveçler 1315 Cad. 16/8 Çankaya / ANKARA',
            'contact_email' => 'miargem@miargem.org.tr',
            'contact_phone' => '0312 473 84 24',
            'social_facebook' => 'https://www.facebook.com/miargem',
            'social_x' => 'https://x.com/miargem',
            'social_instagram' => 'https://www.instagram.com/miargem.tr',
        ]);
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn(['social_facebook', 'social_x', 'social_instagram']);
        });
    }
};
