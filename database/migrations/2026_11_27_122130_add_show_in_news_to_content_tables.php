<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** "Haberlerde Yer Alsın": ana sayfadaki "MİARGEM’den" bölümünde gösterilir. */
    private array $tables = ['articles', 'reports', 'news', 'policy_contents', 'events', 'announcements'];

    public function up(): void
    {
        foreach ($this->tables as $name) {
            if (! Schema::hasColumn($name, 'show_in_news')) {
                Schema::table($name, fn (Blueprint $table) => $table->boolean('show_in_news')->default(false)->index());
            }
        }

        // Mevcut haber kayıtları ana sayfadan düşmesin.
        DB::table('news')->update(['show_in_news' => true]);
    }

    public function down(): void
    {
        foreach ($this->tables as $name) {
            if (Schema::hasColumn($name, 'show_in_news')) {
                Schema::table($name, fn (Blueprint $table) => $table->dropColumn('show_in_news'));
            }
        }
    }
};
