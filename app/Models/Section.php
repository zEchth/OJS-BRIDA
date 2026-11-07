<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Section extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class);
    }

    /** Section Editor yang menangani seksi ini (tabel section_editors). */
    public function editors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'section_editors', 'section_id', 'user_id');
    }

    /**
     * Section Editor yang boleh ditugaskan pada naskah seksi ini: terdaftar di seksi, akunnya aktif,
     * dan perannya sebagai Section Editor aktif di jurnal seksi.
     *
     * @return BelongsToMany<User, $this>
     */
    public function assignableEditors(): BelongsToMany
    {
        return $this->editors()
            ->where('users.is_active', true)
            ->whereHas('journalRoles', fn ($query) => $query
                ->where('journal_id', $this->journal_id)
                ->where('status', 'active')
                ->whereHas('role', fn ($role) => $role->where('slug', 'section_editor')))
            ->orderBy('users.name');
    }
}
