<?php

namespace App\Console;

use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\Sale;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\DB;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        \App\Console\Commands\SyncCourierSettlement::class,
        \App\Console\Commands\SyncCourierStatus::class,
    ];

    /**
     * Define the application's command schedule.
     *
     * @param \Illuminate\Console\Scheduling\Schedule $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->call(function () {
            $sales = DB::table('sales')->select('id', 'status', 'customer_phone', 'customer_activity')
                ->whereNull('customer_activity')
                ->where('status', 0)
                ->limit(20) // Process in small batches to avoid DB timeout
                ->get();

            foreach ($sales as $order) {
                $phone = normalize_phone($order->customer_phone);
                if (!preg_match('/^01[3-9]\d{8}$/', $phone)) {
                    continue;
                }

                /* ================= API CALL ================= */
                $curl = curl_init();
                curl_setopt_array($curl, [
                    CURLOPT_URL => env('FROODLY_URL') . '/api/check-courier',
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => 10,
                    CURLOPT_CUSTOMREQUEST => 'POST',
                    CURLOPT_POSTFIELDS => json_encode([
                        'phone' => $phone,
                    ]),
                    CURLOPT_HTTPHEADER => [
                        'X-API-TOKEN: ' . env('FROODLY_TOKEN'),
                        'Content-Type: application/json'
                    ],
                ]);

                $response = curl_exec($curl);

                if (curl_errno($curl)) {
                    curl_close($curl);
                    continue;
                }

                curl_close($curl);

                $response = json_decode($response, true);
                $summaries = $response['data']['Summaries'] ?? [];

                // Prepare data
                $couriers = ['SteadFast', 'Redx', 'Pathao', 'Paperfly'];
                $data = [
                    'total' => 0,
                    'total_delivered' => 0,
                    'total_returned' => 0
                ];

                foreach ($couriers as $c) {
                    $total = $summaries[$c]['total'] ?? 0;
                    $delivered = $summaries[$c]['success'] ?? 0;
                    $returned = $summaries[$c]['cancel'] ?? 0;

                    $data['total'] += $total;
                    $data['total_delivered'] += $delivered;
                    $data['total_returned'] += $returned;

                    $data[$c] = [
                        'delivered' => $delivered,
                        'returned' => $returned
                    ];
                }

                // Update DB
                DB::table('sales')->where('id', $order->id)->update(['customer_activity' => json_encode($data)]);
            }
        })->everyMinute();

        $schedule->command('courier:get-status')->everyMinute();
        $schedule->command('courier:settlement --sync')->hourly();
    }


    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
