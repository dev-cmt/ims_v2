<?php

namespace App\Observers;

use App\Models\Category;
use App\Models\HomeSlide;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\Store;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ClearCacheObserver
{
    /**
     * Handle the Model "created" event.
     */
    public function created(Model $model): void
    {
        $this->clearCache($model);
    }

    /**
     * Handle the Model "updated" event.
     */
    public function updated(Model $model): void
    {
        $this->clearCache($model);
    }

    /**
     * Handle the Model "deleted" event.
     */
    public function deleted(Model $model): void
    {
        $this->clearCache($model);
    }

    /**
     * Clear cache for stores associated with the model.
     */
    protected function clearCache(Model $model): void
    {
        $stores = collect();

        if ($model instanceof Store) {
            if (!empty($model->base_url)) {
                $stores = collect([$model]);
            }
        } elseif ($model instanceof HomeSlide) {
            $stores = $this->resolveStores($model->store_ids);
        } elseif ($model instanceof Category || $model instanceof Product) {
            $stores = $this->resolveStores($model->store_ids);
        } elseif ($model instanceof ShippingMethod) {
            if (!empty($model->store_id)) {
                $store = Store::find($model->store_id);
                $stores = $store && !empty($store->base_url) ? collect([$store]) : collect();
            } else {
                // Global shipping method – notify all active stores
                $stores = Store::where('status', 1)
                    ->whereNotNull('base_url')
                    ->where('base_url', '!=', '')
                    ->get();
            }
        }

        foreach ($stores as $store) {
            $baseUrl = rtrim(trim((string) $store->base_url), '/');
            if (!empty($baseUrl)) {
                $this->hitClearCacheUrl($baseUrl . '/api/clear-cache');
            }
        }
    }

    /**
     * Resolve stores from store_ids array or json.
     */
    protected function resolveStores($storeIds)
    {
        if (is_string($storeIds)) {
            $storeIds = json_decode($storeIds, true);
        }

        $storeIds = is_array($storeIds) ? array_filter(array_map('intval', $storeIds)) : [];

        if (empty($storeIds)) {
            return collect();
        }

        return Store::whereIn('id', $storeIds)
            ->whereNotNull('base_url')
            ->where('base_url', '!=', '')
            ->get();
    }

    /**
     * Send GET request to api/clear-cache endpoint.
     */
    protected function hitClearCacheUrl(string $url): void
    {
        try {
            $response = Http::timeout(5)->get($url);
            // Log::info("Clear Cache [GET {$url}] - Status: " . $response->status());
        } catch (\Throwable $e) {
            Log::error("Clear Cache [GET {$url}] - Error: " . $e->getMessage());
        }
    }
}
