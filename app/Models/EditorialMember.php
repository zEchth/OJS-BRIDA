<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class EditorialMember extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['show_email' => 'boolean'];
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class);
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(EditorialRole::class, 'editorial_role_id');
    }

    /** URL foto publik, atau null bila belum ada (tampilan memakai avatar inisial). */
    public function photoUrl(): ?string
    {
        if (! $this->photo_path) {
            return null;
        }

        return route('journal.team.photo', [$this->journal, $this]).'?v='.($this->updated_at?->timestamp ?? 0);
    }

    public function initials(): string
    {
        return Str::upper(Str::substr(trim($this->name), 0, 1).Str::substr((string) Str::of($this->name)->trim()->explode(' ')->last(), 0, 1));
    }

    public function orcidUrl(): ?string
    {
        return $this->orcid ? 'https://orcid.org/'.$this->orcid : null;
    }
}
