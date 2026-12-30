<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SyncCourierStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'courier:get-status';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch and update courier statuses for pending sales (max 10 per run)';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $results = [];

        $sales = Sale::with('get_store')
            ->select('id', 'store_id', 'consignment_id', 'courier_id', 'status', 'invoice_no')
            ->whereNotNull('consignment_id')
            ->where('status', 8)
            ->orderBy('id')
            ->limit(10)
            ->get();

        foreach ($sales as $sale) {
            $store = $sale->get_store;
            if (!$store) {
                continue;
            }

            if ($sale->courier_id == 1) { // Pathao
                $url = "https://api-hermes.pathao.com/aladdin/api/v1/orders/" . $sale->consignment_id . "/info";
                $access_token = $store->pathao_access_token;

                $ch = curl_init();
                curl_setopt_array($ch, [
                    CURLOPT_URL => $url,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_HTTPHEADER => [
                        "Authorization: Bearer " . $access_token
                    ],
                ]);
                $response = curl_exec($ch);

                if (curl_errno($ch)) {
                    $results[] = [
                        'consignment_id' => $sale->consignment_id,
                        'invoice_no' => $sale->invoice_no,
                        'status' => 'error',
                        'message' => curl_error($ch)
                    ];
                    curl_close($ch);
                    continue;
                }
                curl_close($ch);
                $data = json_decode($response, true);

                if (isset($data['code']) && $data['code'] == 200 && isset($data['data']['order_status'])) {
                    $status = strtolower($data['data']['order_status']);
                    if ($status == 'delivered') {
                        DB::table('sales')->where('id', $sale->id)->update(['status' => 9]);
                        $results[] = [
                            'consignment_id' => $sale->consignment_id,
                            'invoice_no' => $sale->invoice_no,
                            'status' => $status,
                            'message' => 'Order Delivered Updated'
                        ];
                    } elseif ($status == 'return') {
                        DB::table('sales')->where('id', $sale->id)->update(['status' => 11]);
                        $results[] = [
                            'consignment_id' => $sale->consignment_id,
                            'invoice_no' => $sale->invoice_no,
                            'status' => $status,
                            'message' => 'Order Cancelled Updated'
                        ];
                    } elseif ($status == 'paid return') {
                        DB::table('sales')->where('id', $sale->id)->update(['status' => 11]);
                        $results[] = [
                            'consignment_id' => $sale->consignment_id,
                            'invoice_no' => $sale->invoice_no,
                            'status' => $status,
                            'message' => 'Order Cancelled Updated'
                        ];
                    } elseif ($status == 'exchange') {
                        DB::table('sales')->where('id', $sale->id)->update(['status' => 13]);
                        $results[] = [
                            'consignment_id' => $sale->consignment_id,
                            'invoice_no' => $sale->invoice_no,
                            'status' => $status,
                            'message' => 'Order Exchange Updated'
                        ];
                    } else {
                        $results[] = [
                            'consignment_id' => $sale->consignment_id,
                            'invoice_no' => $sale->invoice_no,
                            'status' => $status,
                            'message' => 'No status change'
                        ];
                    }
                } else {
                    $results[] = [
                        'consignment_id' => $sale->consignment_id,
                        'invoice_no' => $sale->invoice_no,
                        'status' => 'error',
                        'message' => $data['message'] ?? 'Invalid API response'
                    ];
                }

            } elseif ($sale->courier_id == 2) { // Steadfast
                $curl = curl_init();
                curl_setopt_array($curl, [
                    CURLOPT_URL => 'https://portal.packzy.com/api/v1/status_by_invoice/' . $sale->invoice_no,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 0,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => 'GET',
                    CURLOPT_HTTPHEADER => [
                        'Api-Key: ' . $store->steadfast_api_key,
                        'Secret-Key: ' . $store->setadfast_secret_key,
                        'Content-Type: application/json'
                    ],
                ]);

                $response = curl_exec($curl);
                if (curl_errno($curl)) {
                    $results[] = [
                        'consignment_id' => $sale->consignment_id,
                        'invoice_no' => $sale->invoice_no,
                        'status' => 'error',
                        'message' => curl_error($curl)
                    ];
                    curl_close($curl);
                    continue;
                }
                curl_close($curl);

                $data = json_decode($response, true);

                if (isset($data['status']) && $data['status'] == 200 && isset($data['delivery_status'])) {
                    $status = strtolower($data['delivery_status']);
                    if ($status == 'delivered') {
                        DB::table('sales')->where('id', $sale->id)->update(['status' => 9]);
                        $results[] = [
                            'consignment_id' => $sale->consignment_id,
                            'invoice_no' => $sale->invoice_no,
                            'status' => $status,
                            'message' => 'Order Delivered Updated'
                        ];
                    } elseif ($status == 'cancelled') {
                        DB::table('sales')->where('id', $sale->id)->update(['status' => 11]);
                        $results[] = [
                            'consignment_id' => $sale->consignment_id,
                            'invoice_no' => $sale->invoice_no,
                            'status' => $status,
                            'message' => 'Order Cancelled Updated'
                        ];
                    } else {
                        $results[] = [
                            'consignment_id' => $sale->consignment_id,
                            'invoice_no' => $sale->invoice_no,
                            'status' => $status,
                            'message' => 'No status change'
                        ];
                    }
                } else {
                    $results[] = [
                        'consignment_id' => $sale->consignment_id,
                        'invoice_no' => $sale->invoice_no,
                        'status' => 'error',
                        'message' => $data['message'] ?? 'Invalid API response'
                    ];
                }

            } elseif ($sale->courier_id == 5) { // Carrybee
                $url = "https://developers.carrybee.com/api/v2/orders/" . $sale->consignment_id . "/details";
                $client_id = $store->carrybee_client_id;
                $client_secret = $store->carrybee_client_secret;
                $client_context = $store->carrybee_client_context;

                $ch = curl_init();
                curl_setopt_array($ch, [
                    CURLOPT_URL => $url,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_CUSTOMREQUEST => "GET",
                    CURLOPT_HTTPHEADER => [
                        "Client-ID: $client_id",
                        "Client-Secret: $client_secret",
                        "Client-Context: $client_context"
                    ],
                ]);

                $response = curl_exec($ch);
                if (curl_errno($ch)) {
                    $results[] = [
                        'consignment_id' => $sale->consignment_id,
                        'invoice_no' => $sale->invoice_no,
                        'status' => 'error',
                        'message' => curl_error($ch)
                    ];
                    curl_close($ch);
                    continue;
                }
                curl_close($ch);
                $data = json_decode($response, true);

                if (isset($data['error']) && $data['error'] === false && isset($data['data']['transfer_status'])) {
                    $status = strtolower($data['data']['transfer_status']);

                    if ($status == 'delivered') {
                        DB::table('sales')->where('id', $sale->id)->update(['status' => 9]);
                        $results[] = [
                            'consignment_id' => $sale->consignment_id,
                            'invoice_no' => $sale->invoice_no,
                            'status' => $status,
                            'message' => 'Order Delivered Updated'
                        ];
                    } elseif ($status == 'return') {
                        DB::table('sales')->where('id', $sale->id)->update(['status' => 11]);
                        $results[] = [
                            'consignment_id' => $sale->consignment_id,
                            'invoice_no' => $sale->invoice_no,
                            'status' => $status,
                            'message' => 'Order Return Updated'
                        ];
                    } elseif ($status == 'paid return') {
                        DB::table('sales')->where('id', $sale->id)->update(['status' => 11]);
                        $results[] = [
                            'consignment_id' => $sale->consignment_id,
                            'invoice_no' => $sale->invoice_no,
                            'status' => $status,
                            'message' => 'Order Paid Return Updated'
                        ];
                    } elseif ($status == 'exchange') {
                        DB::table('sales')->where('id', $sale->id)->update(['status' => 13]);
                        $results[] = [
                            'consignment_id' => $sale->consignment_id,
                            'invoice_no' => $sale->invoice_no,
                            'status' => $status,
                            'message' => 'Order Exchange Updated'
                        ];
                    } else {
                        $results[] = [
                            'consignment_id' => $sale->consignment_id,
                            'invoice_no' => $sale->invoice_no,
                            'status' => $status,
                            'message' => 'No status change'
                        ];
                    }
                } else {
                    $results[] = [
                        'consignment_id' => $sale->consignment_id,
                        'invoice_no' => $sale->invoice_no,
                        'status' => 'error',
                        'message' => $data['message'] ?? 'Invalid API response'
                    ];
                }
            }
        }
        // Log::info("Courier Status Sync Results: ", $results);

        $this->info("Processed " . count($results) . " courier status records.");
        return 0;
    }
}
