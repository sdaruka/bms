<?php

namespace App\Providers;

use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\ServiceProvider;

class BroadcastServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // 1. Enable broadcasting routes. This registers the default /broadcasting/auth route.
        // It's not necessary to manually add the prefix here; the APP_URL handles it.
        Broadcast::routes();

        // 2. Load the broadcasting channel definitions.
        require base_path('routes/channels.php');
    }
}
