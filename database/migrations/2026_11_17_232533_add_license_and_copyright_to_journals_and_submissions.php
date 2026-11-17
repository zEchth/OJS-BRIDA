<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * journals: lisensi artikel dan pemegang hak cipta yang ditetapkan jurnal.
     * submissions: lisensi dan pemegang hak cipta yang disetujui author di langkah Persyaratan, dipakai saat
     * production dan di halaman artikel (tidak ikut berubah bila pengaturan jurnal diganti).
     */
    public function up(): void
    {
        Schema::table('journals', function (Blueprint $table) {
            $table->string('license_url', 255)->nullable()->after('accepting_submissions');
            $table->string('copyright_holder', 20)->default('author')->after('license_url');
        });

        Schema::table('submissions', function (Blueprint $table) {
            $table->string('license_url', 255)->nullable()->after('requirements_snapshot');
            $table->string('copyright_holder', 20)->nullable()->after('license_url');
        });
    }

    public function down(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->dropColumn(['license_url', 'copyright_holder']);
        });

        Schema::table('journals', function (Blueprint $table) {
            $table->dropColumn(['license_url', 'copyright_holder']);
        });
    }
};
