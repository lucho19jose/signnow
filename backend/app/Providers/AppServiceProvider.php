<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * Application Service Provider.
 *
 * This service provider is used to register application-wide bindings
 * and perform common setup tasks when the application boots.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * This method is used to bind classes into the service container.
     * These bindings are registered before the application boots.
     *
     * @return void
     */
    public function register(): void
    {
        // Register application bindings here
        // Example:
        // $this->app->singleton(ServiceInterface::class, ServiceImplementation::class);
    }

    /**
     * Bootstrap any application services.
     *
     * This method is called after all service providers have been registered,
     * meaning you have access to all other services that have been registered.
     *
     * @return void
     */
    public function boot(): void
    {
        // Perform common setup tasks here
        // Examples:
        // - Configure model observers
        // - Set up custom validators
        // - Register custom Blade directives
        // - Configure URL generator settings
    }
}
