<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\Document;
use App\Policies\DocumentPolicy;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Bind services
        $this->app->singleton(\App\Services\DocumentService::class);
        $this->app->singleton(\App\Services\SignerService::class);
        $this->app->singleton(\App\Services\SignatureService::class);
        $this->app->singleton(\App\Services\TemplateService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register policies
        Gate::policy(Document::class, DocumentPolicy::class);
    }
}
