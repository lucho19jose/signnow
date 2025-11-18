<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

/**
 * Authorization Service Provider.
 *
 * This service provider is responsible for registering authorization policies.
 * Currently empty as authorization is handled by Spatie Laravel Permission package.
 *
 * @see https://spatie.be/docs/laravel-permission
 */
class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * Policies are not defined here as we use Spatie's permission system
     * which handles authorization through roles and permissions.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        // 'App\Models\Model' => 'App\Policies\ModelPolicy',
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot(): void
    {
        // Register policies if needed
        // $this->registerPolicies();

        // Define gates if needed
        // Gate::define('ability-name', function (User $user) {
        //     return $user->hasPermissionTo('permission-name');
        // });
    }
}
