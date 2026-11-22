<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\HomeSlide;
use App\Models\Page;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\Store;
use App\Models\Sale;
use App\Observers\ClearCacheObserver;
use App\Observers\SaleObserver;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event listener mappings for the application.
     *
     * @var array
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
    ];

    /**
     * Register any events for your application.
     *
     * @return void
     */
    public function boot()
    {
        parent::boot();

        Page::observe(ClearCacheObserver::class);
        Store::observe(ClearCacheObserver::class);
        HomeSlide::observe(ClearCacheObserver::class);
        Category::observe(ClearCacheObserver::class);
        Product::observe(ClearCacheObserver::class);
        ShippingMethod::observe(ClearCacheObserver::class);
        Sale::observe(SaleObserver::class);
    }
}
