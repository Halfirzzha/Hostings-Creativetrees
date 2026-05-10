<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Cegah lazy loading (N+1 queries) di luar production
        Model::preventLazyLoading(! app()->isProduction());

        // Cegah silent discard attribute yang tidak ada di $fillable
        Model::preventSilentlyDiscardingAttributes(! app()->isProduction());

        // Hilangkan wrapping default pada JSON API resource
        JsonResource::withoutWrapping();

        // Paksa HTTPS di production
        if (app()->isProduction()) {
            URL::forceScheme('https');
        }
    }
}
