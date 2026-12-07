<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;

// is_admin is deliberately not fillable: it is only granted by the users:make-admin command
#[Fillable([
    'name', 'email', 'password', 'bills_approved_at', 'storage_quota',
    'goal_reminders_enabled', 'goal_reminder_time', 'timezone', 'locale', 'goal_reminder_last_on',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements HasLocalePreference, OAuthenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /** Default storage for bill pictures: 50 MB. */
    public const DEFAULT_STORAGE_QUOTA = 50 * 1024 * 1024;

    /** Mirrors the column defaults, so a freshly created user has them without a reload. */
    protected $attributes = [
        'is_admin' => false,
        'storage_quota' => self::DEFAULT_STORAGE_QUOTA,
        'goal_reminders_enabled' => false,
        'goal_reminder_time' => '20:00',
        'timezone' => 'UTC',
        'locale' => 'en',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'bills_approved_at' => 'datetime',
            'storage_quota' => 'integer',
            'goal_reminders_enabled' => 'boolean',
        ];
    }

    /** Notifications (goal reminders) are written in the language the user last saved. */
    public function preferredLocale(): string
    {
        return $this->locale ?? 'en';
    }

    /** Browsers/devices that accepted push notifications. */
    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    /** Admins always can; everyone else needs an admin's approval. */
    public function hasBillAccess(): bool
    {
        return $this->is_admin || $this->bills_approved_at !== null;
    }

    public function diaryEntries(): HasMany
    {
        return $this->hasMany(DiaryEntry::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class);
    }

    public function goals(): HasMany
    {
        return $this->hasMany(Goal::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class);
    }
}
