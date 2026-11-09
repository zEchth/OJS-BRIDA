<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_accreditations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rank');           // 1-6 (SINTA 1 = tertinggi)
            $table->string('sk_number', 100)->nullable();  // nomor SK akreditasi (ARJUNA)
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();       // NULL = tanpa batas (data lama)
            $table->string('sinta_url', 255)->nullable();  // profil jurnal di SINTA, untuk verifikasi pengunjung
            $table->timestamps();

            $table->index(['journal_id', 'id']);
        });

        // Data lama berbentuk teks "SINTA n": pindah sebagai peringkat tanpa SK dan tanpa masa berlaku
        DB::table('journals')->whereNotNull('accreditation')->orderBy('id')->each(function ($journal) {
            if (preg_match('/^SINTA\s*([1-6])$/i', (string) $journal->accreditation, $match)) {
                DB::table('journal_accreditations')->insert([
                    'journal_id' => $journal->id,
                    'rank'       => (int) $match[1],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        Schema::table('journals', function (Blueprint $table) {
            $table->dropColumn('accreditation');
        });
    }

    public function down(): void
    {
        Schema::table('journals', function (Blueprint $table) {
            $table->string('accreditation', 30)->nullable()->after('eissn');
        });

        DB::table('journal_accreditations')->orderBy('id')->each(function ($row) {
            DB::table('journals')->where('id', $row->journal_id)->update(['accreditation' => 'SINTA '.$row->rank]);
        });

        Schema::dropIfExists('journal_accreditations');
    }
};
