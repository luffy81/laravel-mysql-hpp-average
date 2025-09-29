<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Interfaces\InventoryRepositoryInterface;
use App\Interfaces\InventoryServiceInterface;
use App\Repositories\InventoryRepository;
use App\Services\InventoryService;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(InventoryRepositoryInterface::class, InventoryRepository::class);
        $this->app->bind(InventoryServiceInterface::class, InventoryService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
