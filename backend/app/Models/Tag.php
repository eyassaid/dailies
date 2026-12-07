<?php

namespace App\Models;

use App\Enums\TagType;
use Database\Factories\TagFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Tag extends Model
{
    /** @use HasFactory<TagFactory> */
    use HasFactory;

    protected $fillable = ['name', 'type'];

    protected function casts(): array
    {
        return [
            'type' => TagType::class,
        ];
    }

    /**
     * Tags are stored lower-case with single spaces, so "Work " and "work" are the same tag.
     */
    public static function normalizeName(string $name): string
    {
        return Str::lower(Str::squish($name));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function diaryEntries(): BelongsToMany
    {
        return $this->belongsToMany(DiaryEntry::class);
    }

    public function learnings(): BelongsToMany
    {
        return $this->belongsToMany(Learning::class);
    }
}
