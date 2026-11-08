<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EditorialRole extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(EditorialMember::class)->orderBy('sort_order')->orderBy('id');
    }
}
