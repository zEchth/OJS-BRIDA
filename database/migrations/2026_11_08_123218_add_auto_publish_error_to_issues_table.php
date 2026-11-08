<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Alasan terakhir penerbitan otomatis gagal; dipakai agar EIC diberi tahu sekali per alasan dan untuk peringatan di halaman edisi. */
    public function up(): void
    {
        Schema::table('issues', function (Blueprint $table) {
            $table->string('auto_publish_error', 500)->nullable()->after('published_at');
        });
    }

    public function down(): void
    {
        Schema::table('issues', function (Blueprint $table) {
            $table->dropColumn('auto_publish_error');
        });
    }
};
