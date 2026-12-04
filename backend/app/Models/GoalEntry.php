<?php

namespace App\Models;

use Database\Factories\GoalEntryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The count logged for one goal in one period.
 *
 * period_start is kept as a plain "Y-m-d" string (no date cast) so it is stored and
 * compared identically on MySQL and SQLite, and can be used directly as a lookup key.
 */
class GoalEntry extends Model
{
    /** @use HasFactory<GoalEntryFactory> */
    use HasFactory;

    protected $fillable = ['period_start', 'value'];

    protected function casts(): array
    {
        return [
            'value' => 'integer',
        ];
    }

    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class);
    }
}
