<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pilihan EIC saat memutuskan: komentar untuk author dari review ini diteruskan ke author.
        Schema::table('reviews', function (Blueprint $table) {
            $table->boolean('forward_to_author')->default(false)->after('comments_to_editor');
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropColumn('forward_to_author');
        });
    }
};
