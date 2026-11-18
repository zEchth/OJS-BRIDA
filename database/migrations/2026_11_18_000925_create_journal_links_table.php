<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Logo bertautan di sidebar publik jurnal, dikelompokkan "Diindeks oleh" (indexing) dan "Tools" (tools). */
    public function up(): void
    {
        Schema::create('journal_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_id')->constrained('journals')->cascadeOnDelete();
            $table->string('group', 20);
            $table->string('name', 100);
            $table->string('url', 500);
            $table->string('image_path', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['journal_id', 'group', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_links');
    }
};
