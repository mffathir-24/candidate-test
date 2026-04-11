<?php

namespace App\Providers;

use App\Repositories\Interfaces\LayerRepositoryInterface;
use App\Repositories\Interfaces\LayupRepositoryInterface;
use App\Repositories\Interfaces\SupplierRepositoryInterface;
use App\Repositories\LayerRepository;
use App\Repositories\LayupRepository;
use App\Repositories\SupplierRepository;
use App\Services\ExportService;
use App\Services\ImportService;
use App\Services\Interfaces\ExportServiceInterface;
use App\Services\Interfaces\ImportServiceInterface;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SupplierRepositoryInterface::class, SupplierRepository::class);
        $this->app->bind(LayupRepositoryInterface::class, LayupRepository::class);
        $this->app->bind(LayerRepositoryInterface::class, LayerRepository::class);
        $this->app->bind(ImportServiceInterface::class, ImportService::class);
        $this->app->bind(ExportServiceInterface::class, ExportService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
