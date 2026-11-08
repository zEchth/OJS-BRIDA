<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Template manuskrip bisa berupa berkas unggahan atau tautan (mis. Google Docs). Tautan tidak punya berkas. */
    public function up(): void
    {
        Schema::table('journal_templates', function (Blueprint $table) {
            $table->string('url', 500)->nullable()->after('language');
            $table->string('file_name', 255)->nullable()->change();
            $table->string('storage_path', 255)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('journal_templates', function (Blueprint $table) {
            $table->dropColumn('url');
        });
    }
};
