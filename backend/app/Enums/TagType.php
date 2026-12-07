<?php

namespace App\Enums;

/**
 * Tags belong to one section: diary tags and learning tags are separate lists.
 */
enum TagType: string
{
    case Diary = 'diary';
    case Learning = 'learning';

    /** The relation on Tag that holds the items of this section. */
    public function countRelation(): string
    {
        return match ($this) {
            self::Diary => 'diaryEntries',
            self::Learning => 'learnings',
        };
    }

    /** The attribute withCount() fills for countRelation(). */
    public function countAttribute(): string
    {
        return match ($this) {
            self::Diary => 'diary_entries_count',
            self::Learning => 'learnings_count',
        };
    }
}
