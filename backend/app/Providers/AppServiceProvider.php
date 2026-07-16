<?php

namespace App\Providers;

use App\Events\OrderCreated;
use App\Events\OrderUpdated;
use App\Listeners\SendOrderNotifications;
use App\Models\User;
use App\Services\Notifications\NotificationManager;
use App\Services\Notifications\OrderMessageBuilder;
use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\PermissionRegistrar;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(NotificationManager::class);
        $this->app->singleton(OrderMessageBuilder::class);
        $this->app->singleton(PaymentGatewayManager::class);
    }

    public function boot(): void
    {
        // Super admin يتجاوز كل الصلاحيات
        Gate::before(function (User $user, string $ability) {
            return $user->isSuperAdmin() ? true : null;
        });

        // إعداد team_id (restaurant_id) للصلاحيات تلقائياً عند المصادقة
        $this->app['events']->listen(\Illuminate\Auth\Events\Authenticated::class, function ($event) {
            $user = $event->user;
            if ($user && isset($user->restaurant_id) && $user->restaurant_id) {
                setPermissionsTeamId($user->restaurant_id);
            }
        });

        Event::listen(OrderCreated::class, [SendOrderNotifications::class, 'handleCreated']);
        Event::listen(OrderUpdated::class, [SendOrderNotifications::class, 'handleUpdated']);
    }
}
