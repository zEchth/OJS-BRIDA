<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Notifikasi tanpa naskah (mis. permintaan peran) tetap bisa menautkan ke halaman jurnalnya. */
    public function up(): void
    {
        Schema::table('user_notifications', function (Blueprint $table) {
            $table->foreignId('journal_id')->nullable()->after('submission_id')
                ->constrained('journals')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('user_notifications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('journal_id');
        });
    }
};
