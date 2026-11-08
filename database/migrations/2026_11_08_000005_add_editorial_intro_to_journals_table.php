<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Pengantar Editorial Team disimpan di jurnal sendiri, tidak lagi lewat halaman Quick Menu editorial-board. */
    public function up(): void
    {
        Schema::table('journals', function (Blueprint $table) {
            $table->longText('editorial_intro')->nullable()->after('focus_scope');
        });

        DB::table('journal_pages')->where('slug', 'editorial-board')->whereNotNull('content')->orderBy('id')->each(function ($page) {
            DB::table('journals')->where('id', $page->journal_id)->update(['editorial_intro' => $page->content]);
        });
    }

    public function down(): void
    {
        Schema::table('journals', function (Blueprint $table) {
            $table->dropColumn('editorial_intro');
        });
    }
};
