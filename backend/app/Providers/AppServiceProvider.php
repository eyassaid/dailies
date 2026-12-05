<?php

namespace App\Providers;

use App\Models\Bill;
use App\Models\Goal;
use App\Models\Note;
use App\Models\Tag;
use App\Models\Task;
use App\Models\User;
use App\Policies\Bill\BillPolicy;
use App\Policies\Goal\GoalPolicy;
use App\Policies\Note\NotePolicy;
use App\Policies\Tag\TagPolicy;
use App\Policies\Task\TaskPolicy;
use App\Policies\User\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Tag::class, TagPolicy::class);
        Gate::policy(Note::class, NotePolicy::class);
        Gate::policy(Goal::class, GoalPolicy::class);
        Gate::policy(Bill::class, BillPolicy::class);
        Gate::policy(Task::class, TaskPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
    }
}
