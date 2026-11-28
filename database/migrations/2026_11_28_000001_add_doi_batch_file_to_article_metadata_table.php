<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nama berkas deposit yang sudah diterima Crossref, untuk menanyakan hasil prosesnya.
        Schema::table('article_metadata', function (Blueprint $table) {
            $table->string('doi_batch_file', 100)->nullable()->after('doi_status');
        });
    }

    public function down(): void
    {
        Schema::table('article_metadata', function (Blueprint $table) {
            $table->dropColumn('doi_batch_file');
        });
    }
};
