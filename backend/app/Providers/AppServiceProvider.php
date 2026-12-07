<?php

namespace App\Providers;

use App\Models\Bill;
use App\Models\DiaryEntry;
use App\Models\Expense;
use App\Models\Goal;
use App\Models\PushSubscription;
use App\Models\Tag;
use App\Models\Task;
use App\Models\User;
use App\Policies\Bill\BillPolicy;
use App\Policies\Diary\DiaryEntryPolicy;
use App\Policies\Expense\ExpensePolicy;
use App\Policies\Goal\GoalPolicy;
use App\Policies\Notification\NotificationPolicy;
use App\Policies\Notification\PushSubscriptionPolicy;
use App\Policies\Tag\TagPolicy;
use App\Policies\Task\TaskPolicy;
use App\Policies\User\UserPolicy;
use Illuminate\Notifications\DatabaseNotification;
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
        Gate::policy(DiaryEntry::class, DiaryEntryPolicy::class);
        Gate::policy(Goal::class, GoalPolicy::class);
        Gate::policy(Bill::class, BillPolicy::class);
        Gate::policy(Expense::class, ExpensePolicy::class);
        Gate::policy(Task::class, TaskPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(PushSubscription::class, PushSubscriptionPolicy::class);
        Gate::policy(DatabaseNotification::class, NotificationPolicy::class);
    }
}
