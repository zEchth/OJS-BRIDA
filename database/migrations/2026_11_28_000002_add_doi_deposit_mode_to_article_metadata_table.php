<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Server Crossref tujuan kiriman terakhir: hasil dari server uji tidak berarti DOI terdaftar.
        Schema::table('article_metadata', function (Blueprint $table) {
            $table->string('doi_deposit_mode', 20)->nullable()->after('doi_batch_file');
        });
    }

    public function down(): void
    {
        Schema::table('article_metadata', function (Blueprint $table) {
            $table->dropColumn('doi_deposit_mode');
        });
    }
};
