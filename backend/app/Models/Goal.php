<?php

namespace App\Models;

use App\Enums\GoalFrequency;
use Database\Factories\GoalFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Goal extends Model
{
    /** @use HasFactory<GoalFactory> */
    use HasFactory;

    protected $fillable = ['title', 'description', 'frequency', 'unit', 'min_target', 'max_target'];

    protected function casts(): array
    {
        return [
            'frequency' => GoalFrequency::class,
            'min_target' => 'integer',
            'max_target' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * One row per period the goal was logged in.
     */
    public function entries(): HasMany
    {
        return $this->hasMany(GoalEntry::class);
    }
}
