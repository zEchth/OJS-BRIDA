<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kontak portal yang tampil di footer semua halaman publik; satu baris, diubah Admin Sistem di Halaman Portal.
     * Baris awal memakai isi footer sebelumnya supaya tampilan tidak berubah sebelum diedit.
     */
    public function up(): void
    {
        Schema::create('site_contacts', function (Blueprint $table) {
            $table->id();
            $table->string('address', 500);
            $table->string('email', 150);
            $table->string('phone', 50)->nullable();
            $table->string('service_hours', 150)->nullable();
            $table->timestamps();
        });

        DB::table('site_contacts')->insert([
            'address'    => 'Jl. Ahmad Yani No 2 Kecamatan Ujung Pandang, Kota Makassar, Sulawesi Selatan.',
            'email'      => 'balitbangdamks@gmail.com',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('site_contacts');
    }
};
