<?php

namespace App\Services;

use App\Models\MetaConversionEvent;
use App\Models\Sale;
use App\Models\Store;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MetaConversionService
{
    /**
     * @var bool
     */
    protected $testMode = false;

    /**
     * @var string|null
     */
    protected $testEventCode = null;

    /**
     * Set test event code for Meta Events Manager testing.
     *
     * @param string|null $testEventCode
     * @return $this
     */
    public function setTestEventCode($testEventCode)
    {
        $this->testEventCode = $testEventCode;
        $this->testMode = !empty($testEventCode);
        return $this;
    }

    /**
     * Send server-side Purchase event to Meta Conversions API.
     *
     * @param Sale $sale
     * @return bool
     */
    public function sendPurchaseEvent(Sale $sale): bool
    {
        // 1. Avoid duplicate Purchase event sending
        $existingEvent = MetaConversionEvent::where('sale_id', $sale->id)
            ->where('event_name', 'Purchase')
            ->first();

        if ($existingEvent && $existingEvent->status === 'sent') {
            return true;
        }

        // 2. Fetch Store & FB Pixels
        $store = $sale->store ?? $sale->get_store ?? Store::find($sale->store_id);

        if (!$store) {
            Log::warning("Meta CAPI: No store found for Sale ID: {$sale->id}");
            return false;
        }

        $pixels = $store->fb_pixels ?? [];
        if (is_string($pixels)) {
            $pixels = json_decode($pixels, true) ?: [];
        }

        // Filter active pixels
        $activePixels = array_filter((array) $pixels, function ($pixel) {
            return !empty($pixel['pixel_id'])
                && !empty($pixel['access_token'])
                && (string) ($pixel['status'] ?? '1') === '1';
        });

        if (empty($activePixels)) {
            return false;
        }

        // 3. Generate deterministic event_id for deduplication with browser Pixel
        $eventId = ($existingEvent && !empty($existingEvent->event_id))
            ? $existingEvent->event_id
            : ('purchase_sale_' . $sale->id);

        // 4. Build single event payload
        $eventPayload = $this->buildPayload($sale, $eventId, $store);

        $payloadData = [
            'data' => [
                $eventPayload,
            ],
        ];

        // Test event code support (via method or .env)
        $testCode = $this->testEventCode ?? env('META_TEST_EVENT_CODE');
        if (!empty($testCode)) {
            $payloadData['test_event_code'] = $testCode;
        }

        // 5. Track pending state in MetaConversionEvent
        $metaEvent = $existingEvent ?: new MetaConversionEvent([
            'sale_id'    => $sale->id,
            'event_name' => 'Purchase',
        ]);
        $metaEvent->event_id = $eventId;
        $metaEvent->status = 'pending';
        $metaEvent->payload = $payloadData;
        $metaEvent->attempts = ($metaEvent->attempts ?? 0) + 1;
        $metaEvent->save();

        $successCount = 0;
        $allResponses = [];

        // 6. Send event to each active FB Pixel
        foreach ($activePixels as $pixel) {
            $pixelId = trim($pixel['pixel_id']);
            $accessToken = trim($pixel['access_token']);

            $url = "https://graph.facebook.com/v21.0/{$pixelId}/events";

            try {
                $postData = array_merge([
                    'access_token' => $accessToken,
                ], $payloadData);

                if (!empty($pixel['test_event_code']) && !isset($postData['test_event_code'])) {
                    $postData['test_event_code'] = $pixel['test_event_code'];
                }

                $response = Http::timeout(10)->post($url, $postData);
                $responseBody = $response->json();

                $allResponses[$pixelId] = $responseBody ?? [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ];

                if ($response->successful() && isset($responseBody['events_received']) && $responseBody['events_received'] > 0) {
                    $successCount++;
                } else {
                    Log::error("Meta CAPI Purchase Failed for Pixel ID: {$pixelId}, Sale ID: {$sale->id}", [
                        'status'   => $response->status(),
                        'response' => $responseBody ?? $response->body(),
                    ]);
                }
            } catch (\Throwable $e) {
                $allResponses[$pixelId] = ['error' => $e->getMessage()];
                Log::error("Meta CAPI Exception for Pixel ID: {$pixelId}, Sale ID: {$sale->id}: " . $e->getMessage());
            }
        }

        // 7. Update MetaConversionEvent record
        if ($successCount > 0) {
            $metaEvent->status = 'sent';
            $metaEvent->response = $allResponses;
            $metaEvent->sent_at = now();
            $metaEvent->error_message = null;
            $metaEvent->save();

            return true;
        } else {
            $metaEvent->status = 'failed';
            $metaEvent->response = $allResponses;
            $metaEvent->error_message = json_encode($allResponses);
            $metaEvent->save();

            return false;
        }
    }

    /**
     * Build event payload for Meta CAPI.
     *
     * @param Sale $sale
     * @param string $eventId
     * @param Store|null $store
     * @return array
     */
    public function buildPayload(Sale $sale, string $eventId, $store = null): array
    {
        // 1. Format Phone (normalize to BD country code 8801... and SHA256 hash)
        $rawPhone = $sale->customer_phone ? preg_replace('/[^0-9]/', '', (string) $sale->customer_phone) : null;
        if ($rawPhone && strlen($rawPhone) === 11 && substr($rawPhone, 0, 2) === '01') {
            $rawPhone = '88' . $rawPhone;
        }
        $phoneHash = $rawPhone ? hash('sha256', $rawPhone) : null;

        // 2. Format Name (First & Last Name hashed)
        $fullName = trim((string) ($sale->customer_name ?? ''));
        $nameParts = preg_split('/\s+/', $fullName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $firstName = $nameParts[0] ?? null;
        $lastName = count($nameParts) > 1 ? implode(' ', array_slice($nameParts, 1)) : null;

        // 3. Customer Email
        $customerEmail = $sale->customer_email ?? (optional($sale->customer)->email ?? null);
        $emailHash = !empty($customerEmail) ? hash('sha256', strtolower(trim($customerEmail))) : null;

        // 4. City / State / Courier City
        $cityName = null;
        if (method_exists($sale, 'get_courier_city')) {
            $cityName = $sale->get_courier_city();
        }
        if (empty($cityName) && !empty($sale->customer_address)) {
            if (stripos($sale->customer_address, 'dhaka') !== false) {
                $cityName = 'Dhaka';
            } elseif (stripos($sale->customer_address, 'chittagong') !== false || stripos($sale->customer_address, 'chattogram') !== false) {
                $cityName = 'Chittagong';
            }
        }
        $cityHash = hash('sha256', strtolower(trim($cityName ?: 'Dhaka')));

        // 5. Client IP & User Agent (Do NOT hash)
        $clientIp = null;
        $clientUserAgent = null;
        $fbp = null;
        $fbc = null;

        if (function_exists('request') && request()) {
            $clientIp = request()->ip();
            $clientUserAgent = request()->userAgent();
            $fbp = request()->cookie('_fbp');
            $fbc = request()->cookie('_fbc');
        }

        $userData = array_filter([
            'em'                => $emailHash,
            'ph'                => $phoneHash,
            'fn'                => $firstName ? hash('sha256', strtolower(trim($firstName))) : null,
            'ln'                => $lastName ? hash('sha256', strtolower(trim($lastName))) : null,
            'ct'                => $cityHash,
            'st'                => $cityHash,
            'country'           => hash('sha256', 'bd'),
            'external_id'       => !empty($sale->customer_id) ? hash('sha256', (string) $sale->customer_id) : hash('sha256', (string) $sale->id),
            'fbp'               => $fbp,
            'fbc'               => $fbc,
            'client_ip_address' => $clientIp,
            'client_user_agent' => $clientUserAgent,
        ], function ($value) {
            return $value !== null && $value !== '';
        });

        // 6. Source URL
        $baseUrl = ($store && !empty($store->base_url)) ? $store->base_url : null;
        $sourceUrl = !empty($baseUrl)
            ? rtrim($baseUrl, '/') . '/confirm-order'
            : (function_exists('request') && request() ? request()->url() : url('/confirm-order'));

        return [
            'event_name'       => 'Purchase',
            'event_time'       => $sale->created_at ? $sale->created_at->timestamp : time(),
            'event_id'         => $eventId,
            'action_source'    => 'website',
            'event_source_url' => $sourceUrl,
            'user_data'        => $userData,
            'custom_data'      => $this->buildCustomData($sale),
        ];
    }

    /**
     * Build custom_data contents and value for Purchase event.
     *
     * @param Sale $sale
     * @return array
     */
    private function buildCustomData(Sale $sale): array
    {
        $items = $sale->sale_items ?? collect();
        if ($items->isEmpty() && method_exists($sale, 'sale_items')) {
            $items = $sale->sale_items()->with('get_product')->get();
        }

        $contents = $items->map(function ($item) {
            $product = $item->get_product;
            return [
                'id'         => (string) ($item->product_id ?? $item->sku ?? $item->id),
                'name'       => $product->name ?? ('Product ' . ($item->product_id ?? $item->id)),
                'quantity'   => (int) ($item->quantity ?? 1),
                'item_price' => (float) ($item->unit_price ?? 0),
            ];
        })->values()->all();

        $contentIds = !empty($contents) ? array_column($contents, 'id') : [(string) $sale->id];
        $numItems = !empty($contents) ? (int) $items->sum('quantity') : 1;

        return [
            'currency'     => 'BDT',
            'value'        => (float) ($sale->total ?? $sale->sub_total ?? 0),
            'content_ids'  => $contentIds,
            'content_type' => 'product',
            'contents'     => $contents,
            'num_items'    => $numItems,
            'order_id'     => (string) ($sale->invoice_no ?: $sale->id),
        ];
    }
}
