<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('write-accounting', fn (User $user): bool => in_array($user->role, ['owner', 'accountant'], true));
        Gate::define('manage-workspace', fn (User $user): bool => $user->role === 'owner');
    }
}
