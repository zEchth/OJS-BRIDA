<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Fase 8A: satu putaran persetujuan author, lalu satu kiriman perbaikan ke Section Editor.
        Schema::table('copyediting', function (Blueprint $table) {
            $table->text('copyeditor_notes')->nullable()->after('notes'); // catatan Copy Editor untuk author
            $table->timestamp('sent_to_author_at')->nullable()->after('copyeditor_notes');
            $table->string('author_response', 20)->nullable()->after('sent_to_author_at'); // approved | changes_requested
            $table->text('author_response_notes')->nullable()->after('author_response');
            $table->timestamp('author_responded_at')->nullable()->after('author_response_notes');
            $table->timestamp('revision_sent_at')->nullable()->after('author_responded_at'); // perbaikan dikirim ke SE
        });
    }

    public function down(): void
    {
        Schema::table('copyediting', function (Blueprint $table) {
            $table->dropColumn([
                'copyeditor_notes',
                'sent_to_author_at',
                'author_response',
                'author_response_notes',
                'author_responded_at',
                'revision_sent_at',
            ]);
        });
    }
};
