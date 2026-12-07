<?php

namespace App\Models;

use Database\Factories\LearningFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Learning extends Model
{
    /** @use HasFactory<LearningFactory> */
    use HasFactory;

    protected $fillable = ['title', 'body', 'learned_on', 'learning_category_id'];

    protected function casts(): array
    {
        return [
            'learned_on' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(LearningCategory::class, 'learning_category_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->orderBy('name');
    }
}
