<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Başkanın Mesajı: özgeçmişten (content) ayrı saklanır; mevcut özgeçmiş verisine dokunulmaz. */
    public function up(): void
    {
        if (! Schema::hasColumn('resumes', 'message')) {
            Schema::table('resumes', function (Blueprint $table) {
                $table->longText('message')->nullable()->after('content');
            });
        }
    }

    public function down(): void
    {
        Schema::table('resumes', fn (Blueprint $table) => $table->dropColumn('message'));
    }
};
