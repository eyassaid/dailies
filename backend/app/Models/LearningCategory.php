<?php

namespace App\Models;

use Database\Factories\LearningCategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class LearningCategory extends Model
{
    /** @use HasFactory<LearningCategoryFactory> */
    use HasFactory;

    protected $fillable = ['name'];

    /** Categories keep the user's casing but collapse extra spaces. */
    public static function normalizeName(string $name): string
    {
        return Str::squish($name);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function learnings(): HasMany
    {
        return $this->hasMany(Learning::class);
    }
}
