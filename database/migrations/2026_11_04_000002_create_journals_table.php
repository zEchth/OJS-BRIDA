<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journals', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('abbreviation', 30)->nullable();
            $table->string('slug', 100)->unique();
            $table->string('issn', 50)->nullable();
            $table->string('eissn', 50)->nullable();
            $table->string('accreditation', 30)->nullable(); // mis. SINTA 2
            $table->string('publisher', 150)->nullable();
            $table->text('description')->nullable();
            $table->text('focus_scope')->nullable();
            $table->string('contact_email', 100);
            $table->string('website')->nullable();
            $table->string('doi_prefix', 30)->nullable();
            $table->string('cover_image')->nullable();
            $table->string('access_policy', 50)->default('open_access');
            $table->string('review_type', 20)->default('double_blind');
            $table->boolean('allow_author_self_register')->default(true);
            $table->string('status', 20)->default('pending_config'); // pending_config | active | archived
            $table->boolean('is_featured')->default(false);          // tampil di Jurnal Unggulan (beranda)
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journals');
    }
};
