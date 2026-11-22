<?php

namespace App\Exports;

use App\Models\Sale;
use App\Models\SaleItem;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class ReportProductWiseSalesExport implements FromView, ShouldAutoSize
{
    public $date_range;

    public function __construct($date_range)
    {
        $this->date_range = $date_range;
    }

    public function view(): View
    {
        $data = SaleItem::query()->with('get_product');

        if ($this->date_range) {
            if (count(explode(' to ', $this->date_range)) > 1) {
                $start_date = date('Y-m-d 00:00:00', strtotime(explode(' to ', $this->date_range)[0]));
                $end_date = date('Y-m-d 23:59:59', strtotime(explode(' to ', $this->date_range)[1]));
            } else {
                $start_date = date('Y-m-d 00:00:00', strtotime(explode(' to ', $this->date_range)[0]));
                $end_date = date('Y-m-d 23:59:59', strtotime(explode(' to ', $this->date_range)[0]));
            }
        } else {
            $start_date = Carbon::today()->startOfDay()->toDateTimeString();
            $end_date = Carbon::today()->endOfDay()->toDateTimeString();
        }


        $data = $data->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->whereBetween('sales.created_at', [$start_date, $end_date])
            ->where('sales.status',9)
            ->select(
                'sale_items.product_id',
                DB::raw("COUNT(IF(sales.courier_id = '1', 1, NULL)) as pathao"),
                DB::raw("COUNT(IF(sales.courier_id = '2', 1, NULL)) as steadfast"),
                DB::raw("COUNT(IF(sales.courier_id = '3', 1, NULL)) as redx"),
                DB::raw("COUNT(IF(sales.courier_id = '4', 1, NULL)) as rx"),
                DB::raw("COUNT(IF(sales.courier_id = '5', 1, NULL)) as carrybee"),
                DB::raw('SUM(sale_items.quantity) as total_quantity'),
                DB::raw('SUM(sale_items.quantity * sale_items.unit_price) as total_price'),
                DB::raw('SUM(sales.discount) as total_discount'),
                DB::raw('SUM(sales.shipping_cost) as total_shipping_cost'),
                DB::raw('SUM(sales.total_delivery_fee) as total_delivery_fee'),
                )
            ->groupBy('sale_items.product_id')
            ->orderBy('sale_items.product_id', 'asc')
            ->get();

        $view = 'backEnd.report.exports.product_wise_sales_csv_export';

        return view($view, [
            'data' => $data
        ]);
    }
}
