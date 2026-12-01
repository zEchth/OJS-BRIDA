<?php

namespace App\Models;

use App\Mail\NotificationMail;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Mail;

class UserNotification extends Model
{
    protected $table = 'user_notifications';

    /** created_at dan updated_at diisi default oleh database. */
    public $timestamps = false;

    protected $guarded = [];

    /**
     * Jenis notifikasi yang juga dikirim lewat email: yang meminta tindakan penerima. Jenis lain
     * (informatif) hanya tampil di dalam aplikasi.
     *
     * @var list<string>
     */
    public const EMAIL_TYPES = [
        'reviewer_invited',
        'invitation_expired',
        'editor_assigned',
        'editor_reassigned',
        'copyedit_assigned',
        'decision_made',
        'submission_returned',
        'submission_resubmitted',
        'revision_requested',
        'published',
        'role_requested',
        'deadline_reminder',
        'draft_expiring',
        'issue_publish_failed',
        'deadline_extended',
        'accreditation_expiring',
        'accreditation_expired',
    ];

    /**
     * Satu pintu untuk semua pembuat notifikasi: bila jenisnya diemailkan dan akun penerima aktif,
     * email diantrekan (setelah commit). Kegagalan mengantrekan tidak menggagalkan aksi pengguna.
     */
    protected static function booted(): void
    {
        static::created(function (self $notification): void {
            if (! in_array($notification->type, self::EMAIL_TYPES, true)) {
                return;
            }

            $user = $notification->user;

            if ($user === null || ! $user->is_active) {
                return;
            }

            try {
                Mail::to($user)->queue(new NotificationMail($notification));
            } catch (\Throwable $e) {
                report($e);
            }
        });
    }

    /**
     * Notifikasi terbaru milik pengguna untuk panel lonceng di header.
     *
     * @return Collection<int, self>
     */
    public static function latestFor(User $user, int $limit = 5): Collection
    {
        return self::query()
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    protected function casts(): array
    {
        return [
            'is_read'    => 'boolean',
            'read_at'    => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
