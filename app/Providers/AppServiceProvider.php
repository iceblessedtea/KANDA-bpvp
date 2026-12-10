<?php

namespace App\Providers;

use App\Models\Agenda;
use App\Models\User;
use App\Policies\AgendaPolicy;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('id');

        Gate::policy(Agenda::class, AgendaPolicy::class);

        Gate::define('manage-users', fn (User $user): bool => $user->is_active && $user->isAdmin());
        Gate::define('manage-categories', fn (User $user): bool => $user->is_active && $user->isAdmin());
    }
}
