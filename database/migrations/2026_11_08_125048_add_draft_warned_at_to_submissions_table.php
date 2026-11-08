<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Kapan author terakhir diperingatkan bahwa draft terbengkalai ini akan dihapus; NULL = belum pernah. */
    public function up(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->timestamp('draft_warned_at')->nullable()->after('stage_entered_at');
        });
    }

    public function down(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->dropColumn('draft_warned_at');
        });
    }
};
