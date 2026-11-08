<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publication_flow_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_id')->constrained('journals')->cascadeOnDelete();
            $table->string('title', 80);
            $table->string('description', 300)->nullable();
            $table->string('icon', 30)->default('file-text');
            $table->string('color', 20)->default('gold');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['journal_id', 'sort_order']);
        });

        Schema::table('journals', function (Blueprint $table) {
            $table->boolean('show_publication_flow')->default(true)->after('is_featured');
        });
    }

    public function down(): void
    {
        Schema::table('journals', function (Blueprint $table) {
            $table->dropColumn('show_publication_flow');
        });

        Schema::dropIfExists('publication_flow_steps');
    }
};
