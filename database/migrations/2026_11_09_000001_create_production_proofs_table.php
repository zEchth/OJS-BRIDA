<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Fase 8B: pemeriksaan galley final oleh author (proof), satu per naskah, satu putaran.
        Schema::create('production_proofs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('sent_by')->constrained('users')->restrictOnDelete();
            $table->text('sent_notes')->nullable(); // catatan editor untuk author
            $table->timestamp('sent_at');
            $table->string('response', 20)->nullable(); // approved | changes_requested
            $table->text('response_notes')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamp('revised_at')->nullable(); // galley diperbarui setelah author meminta perbaikan
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_proofs');
    }
};
