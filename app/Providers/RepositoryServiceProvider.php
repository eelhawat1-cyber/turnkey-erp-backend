<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    /** @var array<string, string> interface => implementation */
    private array $bindings = [
        // Add interface => concrete class pairs here as the project grows.
        // Example:
        // \App\Repositories\Contracts\PurchaseOrderRepositoryInterface::class =>
        //     \App\Repositories\Eloquent\PurchaseOrderRepository::class,
    ];

    public function register(): void
    {
        foreach ($this->bindings as $abstract => $concrete) {
            $this->app->bind($abstract, $concrete);
        }
    }
}
