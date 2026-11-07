<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Fase 8B: pengaturan Crossref per jurnal. Password disimpan terenkripsi (cast encrypted), jadi kolom text.
        Schema::table('journals', function (Blueprint $table) {
            $table->string('crossref_username', 100)->nullable()->after('doi_prefix');
            $table->text('crossref_password')->nullable()->after('crossref_username');
            $table->string('crossref_mode', 20)->default('test')->after('crossref_password'); // test | production
            $table->unsignedInteger('doi_sequence')->default(0)->after('crossref_mode'); // nomor urut terakhir untuk sufiks DOI
        });

        // Status pendaftaran DOI ke Crossref per artikel.
        Schema::table('article_metadata', function (Blueprint $table) {
            $table->string('doi_status', 20)->default('none')->after('doi'); // none | pending | registered | failed
            $table->timestamp('doi_deposited_at')->nullable()->after('doi_status');
            $table->text('doi_last_error')->nullable()->after('doi_deposited_at');
        });
    }

    public function down(): void
    {
        Schema::table('article_metadata', function (Blueprint $table) {
            $table->dropColumn(['doi_status', 'doi_deposited_at', 'doi_last_error']);
        });

        Schema::table('journals', function (Blueprint $table) {
            $table->dropColumn(['crossref_username', 'crossref_password', 'crossref_mode', 'doi_sequence']);
        });
    }
};
