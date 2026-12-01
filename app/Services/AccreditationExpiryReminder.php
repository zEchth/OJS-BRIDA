<?php

namespace App\Services;

use App\Models\JournalAccreditation;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Pengingat akreditasi berakhir untuk Admin Jurnal. Sasaran: catatan akreditasi terbaru tiap jurnal aktif
 * yang punya tanggal berakhir. Pada tiap pemeriksaan hanya ambang terdekat yang sudah tercapai yang dikirim
 * (pemeriksaan yang terlewat tidak membanjiri), sekali per ambang per masa berlaku; setelah lewat tanggal
 * berakhir dikirim satu pemberitahuan "sudah berakhir". Mengubah tanggal berakhir menghitung ulang ambang.
 */
class AccreditationExpiryReminder
{
    /**
     * @return array{sent: int}
     */
    public function run(?Carbon $now = null): array
    {
        $today = ($now ?? now())->copy()->startOfDay();

        // Naik: ambang terkecil yang masih >= sisa hari adalah ambang yang sedang berlaku
        $thresholds = collect(config('accreditation.reminder_days'))->map(fn ($days) => (int) $days)->sort()->values();
        $sent       = 0;

        $accreditations = JournalAccreditation::query()
            ->whereNotNull('valid_until')
            ->whereIn('id', fn (QueryBuilder $query) => $query->from('journal_accreditations')->selectRaw('max(id)')->groupBy('journal_id'))
            ->whereHas('journal', fn ($journal) => $journal->active())
            ->with('journal')
            ->orderBy('id')
            ->get();

        foreach ($accreditations as $accreditation) {
            $daysLeft  = (int) $today->diffInDays($accreditation->valid_until->copy()->startOfDay(), false);
            $threshold = $daysLeft < 0 ? 'expired' : $thresholds->first(fn (int $days) => $daysLeft <= $days);

            if ($threshold === null) {
                continue;
            }

            foreach ($this->recipients($accreditation) as $admin) {
                if ($this->alreadySent($accreditation, $admin, (string) $threshold)) {
                    continue;
                }

                $this->send($accreditation, $admin, (string) $threshold, $daysLeft);
                $sent++;
            }
        }

        return ['sent' => $sent];
    }

    /**
     * @return Collection<int, User>
     */
    private function recipients(JournalAccreditation $accreditation)
    {
        return User::query()
            ->where('is_active', true)
            ->whereHas('journalRoles', fn ($query) => $query
                ->where('journal_id', $accreditation->journal_id)
                ->where('status', 'active')
                ->whereHas('role', fn ($role) => $role->where('slug', 'journal_admin')))
            ->get();
    }

    private function alreadySent(JournalAccreditation $accreditation, User $admin, string $threshold): bool
    {
        return DB::table('accreditation_reminder_logs')
            ->where('journal_accreditation_id', $accreditation->id)
            ->where('user_id', $admin->id)
            ->where('threshold', $threshold)
            ->whereDate('valid_until', $accreditation->valid_until)
            ->exists();
    }

    private function send(JournalAccreditation $accreditation, User $admin, string $threshold, int $daysLeft): void
    {
        $expired = $threshold === 'expired';
        $until   = $accreditation->valid_until->translatedFormat('j F Y');
        $name    = $accreditation->journal->name;

        DB::transaction(function () use ($accreditation, $admin, $threshold, $daysLeft, $expired, $until, $name): void {
            DB::table('accreditation_reminder_logs')->insert([
                'journal_accreditation_id' => $accreditation->id,
                'user_id'                  => $admin->id,
                'threshold'                => $threshold,
                'valid_until'              => $accreditation->valid_until->toDateString(),
                'sent_at'                  => now(),
            ]);

            UserNotification::create([
                'user_id'    => $admin->id,
                'journal_id' => $accreditation->journal_id,
                'type'       => $expired ? 'accreditation_expired' : 'accreditation_expiring',
                'title'      => $expired ? 'Akreditasi jurnal sudah berakhir' : 'Akreditasi jurnal segera berakhir',
                'message'    => $expired
                    ? "Masa berlaku {$accreditation->label} untuk {$name} habis pada {$until}, sehingga peringkat tidak lagi tampil di situs publik. Perbarui peringkat dan nomor SK yang baru di menu Profil Jurnal."
                    : "Masa berlaku {$accreditation->label} untuk {$name} habis dalam {$daysLeft} hari ({$until}). Setelah itu peringkat tidak lagi tampil di situs publik. Perbarui di menu Profil Jurnal setelah akreditasi diperpanjang.",
            ]);
        });
    }
}
