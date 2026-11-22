<?php

namespace App\Observers;

use App\Models\Sale;
use App\Services\MetaConversionService;
use Illuminate\Support\Facades\Log;

class SaleObserver
{
    protected MetaConversionService $metaService;

    public function __construct(MetaConversionService $metaService)
    {
        $this->metaService = $metaService;
    }

    /**
     * Handle the Sale "created" event.
     */
    public function created(Sale $sale): void
    {
        try {
            $this->metaService->sendPurchaseEvent($sale);
        } catch (\Throwable $e) {
            Log::error("Meta CAPI Exception on Sale created (Sale ID: {$sale->id}): " . $e->getMessage());
        }
    }

    /**
     * Handle the Sale "updated" event.
     */
    public function updated(Sale $sale): void
    {
        try {
            // Trigger on status change to Confirmed (1), Hold (2), On Delivery (8), or Delivered (9)
            // (MetaConversionService automatically deduplicates and will not resend if already sent)
            if (in_array((int) $sale->status, [1, 2, 8, 9])) {
                $this->metaService->sendPurchaseEvent($sale);
            }
        } catch (\Throwable $e) {
            Log::error("Meta CAPI Exception on Sale updated (Sale ID: {$sale->id}): " . $e->getMessage());
        }
    }
}
