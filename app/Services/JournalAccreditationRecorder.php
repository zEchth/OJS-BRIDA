<?php

namespace App\Services;

use App\Models\Journal;

/**
 * Menyimpan isian akreditasi dari form jurnal. Peringkat kosong = jurnal tidak terakreditasi (catatan terbaru dihapus).
 * Peringkat atau nomor SK yang berubah menambah baris baru agar riwayat terjaga; selain itu catatan terbaru diperbarui.
 */
class JournalAccreditationRecorder
{
    /**
     * @param  array{accreditation_rank?: int|string|null, accreditation_sk?: ?string, accreditation_valid_from?: ?string, accreditation_valid_until?: ?string, accreditation_sinta_url?: ?string}  $input
     */
    public function record(Journal $journal, array $input): void
    {
        if (! array_key_exists('accreditation_rank', $input)) {
            return;
        }

        $latest = $journal->accreditations()->first();
        $rank   = $input['accreditation_rank'];

        if (blank($rank)) {
            $latest?->delete();

            return;
        }

        $attributes = [
            'rank'        => (int) $rank,
            'sk_number'   => $input['accreditation_sk'] ?? null,
            'valid_from'  => $input['accreditation_valid_from'] ?? null,
            'valid_until' => $input['accreditation_valid_until'] ?? null,
            'sinta_url'   => $input['accreditation_sinta_url'] ?? null,
        ];

        if ($latest && $latest->rank === $attributes['rank'] && $latest->sk_number === $attributes['sk_number']) {
            $latest->update($attributes);

            return;
        }

        $journal->accreditations()->create($attributes);
    }
}
