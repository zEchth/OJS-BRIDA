<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Halaman tingkat portal (menu navbar portal). Tiga baris tetap; hanya isi dan statusnya yang berubah. */
    public function up(): void
    {
        Schema::create('site_pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 50)->unique();
            $table->string('title', 150);
            $table->longText('content')->nullable();
            $table->boolean('is_active')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        foreach ([['tentang', 'Tentang'], ['legalitas', 'Legalitas'], ['akreditasi', 'Akreditasi']] as $i => [$slug, $title]) {
            DB::table('site_pages')->insert([
                'slug'       => $slug, 'title' => $title, 'sort_order' => $i + 1, 'is_active' => false,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('site_pages');
    }
};
