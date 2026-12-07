<?php

namespace App\Providers;

use App\Repositories\Cache\CachedGoalRepository;
use App\Repositories\Contracts\BillRepositoryInterface;
use App\Repositories\Contracts\DiaryEntryRepositoryInterface;
use App\Repositories\Contracts\ExpenseRepositoryInterface;
use App\Repositories\Contracts\GoalRepositoryInterface;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use App\Repositories\Contracts\PushSubscriptionRepositoryInterface;
use App\Repositories\Contracts\TagRepositoryInterface;
use App\Repositories\Contracts\TaskRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\Eloquent\BillRepository;
use App\Repositories\Eloquent\DiaryEntryRepository;
use App\Repositories\Eloquent\ExpenseRepository;
use App\Repositories\Eloquent\GoalRepository;
use App\Repositories\Eloquent\NotificationRepository;
use App\Repositories\Eloquent\PushSubscriptionRepository;
use App\Repositories\Eloquent\TagRepository;
use App\Repositories\Eloquent\TaskRepository;
use App\Repositories\Eloquent\UserRepository;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public array $bindings = [
        UserRepositoryInterface::class => UserRepository::class,
        TagRepositoryInterface::class => TagRepository::class,
        DiaryEntryRepositoryInterface::class => DiaryEntryRepository::class,
        BillRepositoryInterface::class => BillRepository::class,
        ExpenseRepositoryInterface::class => ExpenseRepository::class,
        TaskRepositoryInterface::class => TaskRepository::class,
        PushSubscriptionRepositoryInterface::class => PushSubscriptionRepository::class,
        NotificationRepositoryInterface::class => NotificationRepository::class,
    ];

    public function register(): void
    {
        // Goals are read on every visit to the goals page and dashboard: serve them through the cache
        $this->app->bind(GoalRepositoryInterface::class, fn ($app) => new CachedGoalRepository(
            $app->make(GoalRepository::class),
            $app->make(Cache::class),
        ));
    }
}
