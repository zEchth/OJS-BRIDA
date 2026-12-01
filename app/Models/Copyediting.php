<?php

namespace App\Models;

use App\Enums\SubmissionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Penugasan copyediting satu naskah (satu baris per naskah) beserta satu putaran persetujuan author. */
class Copyediting extends Model
{
    use HasFactory;

    public const STATUS_ASSIGNED = 'assigned';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_COMPLETED = 'completed';

    /** Tugas dibatalkan karena naskah dihentikan sebelum copyediting selesai. */
    public const STATUS_CANCELLED = 'cancelled';

    public const RESPONSE_APPROVED = 'approved';

    public const RESPONSE_CHANGES_REQUESTED = 'changes_requested';

    public const RESPONSES = [self::RESPONSE_APPROVED, self::RESPONSE_CHANGES_REQUESTED];

    /** Fase tugas: menyusun hasil sunting, menunggu author, memperbaiki, menunggu ditutup, selesai. */
    public const PHASE_DRAFTING = 'drafting';

    public const PHASE_AWAITING_AUTHOR = 'awaiting_author';

    public const PHASE_CORRECTING = 'correcting';

    public const PHASE_AWAITING_CLOSE = 'awaiting_close';

    public const PHASE_COMPLETED = 'completed';

    public const PHASE_CANCELLED = 'cancelled';

    /**
     * Status naskah saat tugas copyediting masih bisa dibuka Copy Editor (termasuk sebagai riwayat setelah
     * selesai). Naskah yang dihentikan atau ditarik keluar dari daftar tugas.
     *
     * @return list<SubmissionStatus>
     */
    public static function taskVisibleStatuses(): array
    {
        return [SubmissionStatus::InCopyediting, SubmissionStatus::InProduction, SubmissionStatus::Scheduled, SubmissionStatus::Published];
    }

    /**
     * Tugas yang belum selesai di jurnal ini pada naskah yang masih terlihat Copy Editor (daftar Penugasan).
     *
     * @param  Builder<Copyediting>  $query
     * @return Builder<Copyediting>
     */
    public function scopeOpenIn(Builder $query, Journal $journal): Builder
    {
        return $query->where('status', '!=', self::STATUS_COMPLETED)
            ->whereHas('submission', fn (Builder $submission) => $submission
                ->where('journal_id', $journal->id)
                ->whereIn('status', array_map(fn (SubmissionStatus $status) => $status->value, self::taskVisibleStatuses())));
    }

    protected $table = 'copyediting';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_date'            => 'datetime',
            'assigned_at'         => 'datetime',
            'completed_at'        => 'datetime',
            'sent_to_author_at'   => 'datetime',
            'author_responded_at' => 'datetime',
            'revision_sent_at'    => 'datetime',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function copyeditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'copyeditor_id');
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    /** Fase tugas turunan dari kolom yang ada; satu putaran author lalu satu kiriman perbaikan. */
    public function phase(): string
    {
        return match (true) {
            $this->status === self::STATUS_CANCELLED                                                        => self::PHASE_CANCELLED,
            $this->status === self::STATUS_COMPLETED                                                        => self::PHASE_COMPLETED,
            $this->sent_to_author_at === null                                                               => self::PHASE_DRAFTING,
            $this->author_response === null                                                                 => self::PHASE_AWAITING_AUTHOR,
            $this->author_response === self::RESPONSE_CHANGES_REQUESTED && $this->revision_sent_at === null => self::PHASE_CORRECTING,
            default                                                                                         => self::PHASE_AWAITING_CLOSE,
        };
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function hasAuthorResponded(): bool
    {
        return $this->author_response !== null;
    }
}
