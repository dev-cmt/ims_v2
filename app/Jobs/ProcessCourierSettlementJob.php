<?php

namespace App\Jobs;

use App\Models\Sale;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ProcessCourierSettlementJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $saleId;

    public function __construct($saleId = null)
    {
        $this->saleId = $saleId;
    }

    public function handle()
    {
        $query = Sale::with('get_store')->whereNotNull('consignment_id')->whereIn('status', [9, 10, 11])->where('courier_settlement_done', 0);

        if ($this->saleId) $query->where('id', $this->saleId);

        foreach ($query->get() as $sale) {
            try {
                $store = $sale->get_store;
                $isDelivered = (int)$sale->status === 9;

                $target    = (float)($sale->c_target_amount ?? $sale->due ?? 0);
                $delivery  = (float)($sale->c_delivery_charge ?? 0);
                $cod       = (float)($sale->c_cod_charge ?? 0);
                $discount  = (float)($sale->c_discount ?? 0);
                $status    = (int)($sale->payment_status ?? ($isDelivered ? 1 : 0));
                $collected = (float)($sale->c_collected_amount ?? ($status === 1 ? ($sale->due ?? 0) : 0));

                if ((int)$sale->payment_status !== 1 && $store && $sale->consignment_id) {
                    if ($sale->courier_id == 1 && $store->pathao_access_token) {
                        $res = Http::withToken(trim($store->pathao_access_token))->timeout(15)->get("https://api-hermes.pathao.com/aladdin/api/v1/orders/{$sale->consignment_id}");
                        if ($res->successful()) {
                            $d = $res->json('data') ?? [];
                            $status    = (strtolower($d['billing_status'] ?? '') === 'paid' || strtolower($d['order_status'] ?? '') === 'delivered') ? 1 : 0;
                            $target    = (float)($d['order_amount'] ?? $sale->due ?? 0);
                            $delivery  = (float)($d['delivery_fee'] ?? 0);
                            $cod       = (float)($d['cod_fee'] ?? $d['cod_charge'] ?? 0);
                            $discount  = (float)($d['discount'] ?? 0);
                            $collected = (float)($status === 1 ? $target : 0);
                        }
                    } elseif ($sale->courier_id == 5 && $store->carrybee_client_id && $store->carrybee_client_secret) {
                        $res = Http::withHeaders([
                            'Client-Context' => $store->carrybee_client_context ?? '',
                            'Client-ID'      => $store->carrybee_client_id,
                            'Client-Secret'  => $store->carrybee_client_secret
                        ])->timeout(15)->get("https://developers.carrybee.com/api/v2/orders/{$sale->consignment_id}/details");

                        if ($res->successful()) {
                            $d = $res->json('data') ?? [];
                            $status    = (strtolower($d['payment_status'] ?? '') === 'paid' || strtolower($d['transfer_status'] ?? '') === 'delivered') ? 1 : 0;
                            $target    = (float)($d['collectable_amount'] ?? $sale->due ?? 0);
                            $delivery  = (float)($d['delivery_fee'] ?? 0);
                            $cod       = (float)($d['cod_fee'] ?? 0);
                            $discount  = (float) 0;
                            $collected = (float)($d['collected_amount'] ?? ($status === 1 ? $target : 0));
                        }
                    }
                }

                $fee = $delivery + $cod - $discount;
                $update = [
                    'c_target_amount'    => $target,
                    'c_delivery_charge'  => $delivery,
                    'c_cod_charge'       => $cod,
                    'c_discount'         => $discount,
                    'c_delivery_fee'     => $fee,
                    'c_collected_amount' => $collected,
                    'c_paid_amount'      => $collected - $fee,
                    'payment_status'     => $status,
                    'courier_settled_at' => now(),
                ];

                if ($status === 1) {
                    $update['courier_settlement_done'] = 1;
                    $update['paid'] = $sale->total ?? ($sale->paid + $sale->due);
                    $update['due']  = 0;
                }

                $this->updateSaleWithReconnect($sale, $update);
            } catch (\Throwable $e) {
                Log::error("Courier Settlement Error [Sale #{$sale->id}]: " . $e->getMessage());
            }
        }
    }

    private function updateSaleWithReconnect(Sale $sale, array $update)
    {
        try {
            $sale->update($update);
            return;
        } catch (QueryException $e) {
            $errorInfo = $e->errorInfo ?? [];
            $driverCode = (int)($errorInfo[1] ?? $e->getCode());
            $sqlState = $errorInfo[0] ?? null;

            if (!in_array($driverCode, [2006, 2013], true) && !in_array($sqlState, ['08S01', '08003', '08006'], true)) {
                throw $e;
            }
        }

        DB::reconnect($sale->getConnectionName());
        $sale->update($update);
    }
}
