<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Situs web jurnal tidak dipakai fitur mana pun. Rollback mengembalikan kolom, bukan isinya.
        Schema::table('journals', function (Blueprint $table) {
            $table->dropColumn('website');
        });
    }

    public function down(): void
    {
        Schema::table('journals', function (Blueprint $table) {
            $table->string('website')->nullable()->after('contact_email');
        });
    }
};
