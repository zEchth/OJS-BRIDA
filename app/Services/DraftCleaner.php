<?php

namespace App\Services;

use App\Enums\SubmissionStatus;
use App\Models\Submission;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Pembersihan draft naskah yang terbengkalai. Aktivitas terakhir draft = perubahan datanya atau
 * unggahan berkas terakhir. Draft yang idle melewati (retention - warning) hari diperingatkan sekali
 * (notifikasi dan email ke author); draft yang idle melewati retention hari dan sudah diperingatkan
 * paling sedikit warning hari lalu dihapus beserta berkas S3-nya. Bila author menyentuh draft sesudah
 * diperingatkan, peringatan berlaku ulang pada idle berikutnya. Hanya status draft yang disentuh.
 */
class DraftCleaner
{
    public function __construct(private readonly SubmissionNotifier $notifier) {}

    /**
     * @return array{warned: int, deleted: int}
     */
    public function run(?Carbon $now = null): array
    {
        $now ??= now();

        $retention = max(1, (int) config('drafts.retention_days'));
        $warning   = min(max(1, (int) config('drafts.warning_days')), $retention - 1 > 0 ? $retention - 1 : 1);

        $warnCutoff   = $now->copy()->subDays($retention - $warning);
        $deleteCutoff = $now->copy()->subDays($retention);
        $noticeCutoff = $now->copy()->subDays($warning);

        $drafts = Submission::query()
            ->where('status', SubmissionStatus::Draft->value)
            ->where(fn ($query) => $query->where('updated_at', '<=', $warnCutoff)->orWhere(fn ($q) => $q->whereNull('updated_at')->where('created_at', '<=', $warnCutoff)))
            ->withMax('files', 'created_at')
            ->with('author')
            ->orderBy('id')
            ->get();

        $result = ['warned' => 0, 'deleted' => 0];

        foreach ($drafts as $draft) {
            $last = collect([$draft->updated_at, $draft->created_at, $draft->files_max_created_at ? Carbon::parse($draft->files_max_created_at) : null])
                ->filter()
                ->max();

            if ($last->gt($warnCutoff)) {
                continue;
            }

            if ($draft->draft_warned_at === null || $draft->draft_warned_at->lt($last)) {
                $this->warn($draft, $now, $warning);
                $result['warned']++;

                continue;
            }

            if ($last->lte($deleteCutoff) && $draft->draft_warned_at->lte($noticeCutoff)) {
                $this->discard($draft);
                $result['deleted']++;
            }
        }

        return $result;
    }

    /**
     * Menghapus draft beserta berkasnya (baris, lalu objek S3). Dipakai pembersihan terjadwal dan
     * penghapusan draft oleh author.
     */
    public function discard(Submission $draft): void
    {
        $files = $draft->files()->get(['disk', 'storage_path']);

        // Baris dihapus lebih dulu (penulis, berkas, dan log ikut terhapus lewat cascade); objek S3 sesudahnya
        $draft->delete();

        foreach ($files as $file) {
            Storage::disk($file->disk)->delete($file->storage_path);
        }
    }

    private function warn(Submission $draft, Carbon $now, int $warningDays): void
    {
        DB::transaction(function () use ($draft, $now, $warningDays): void {
            // Query builder, bukan Eloquent: updated_at draft adalah penanda aktivitas author dan tidak boleh ikut berubah
            Submission::whereKey($draft->id)->toBase()->update(['draft_warned_at' => $now]);

            $this->notifier->draftExpiring($draft, $warningDays);
        });
    }
}
