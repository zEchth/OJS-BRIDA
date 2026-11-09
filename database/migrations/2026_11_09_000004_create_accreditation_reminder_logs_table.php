<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accreditation_reminder_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_accreditation_id')->constrained('journal_accreditations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('threshold', 10);   // sisa hari (mis. 30) atau "expired"
            $table->date('valid_until');       // masa berlaku saat dikirim; berubah = ambang dihitung ulang
            $table->timestamp('sent_at')->useCurrent();

            $table->unique(['journal_accreditation_id', 'user_id', 'threshold', 'valid_until'], 'accreditation_reminder_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accreditation_reminder_logs');
    }
};
