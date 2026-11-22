<?php

namespace App\Exports;

use App\Models\Sale;
use App\Models\ParcelHandover;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class ReportParcelHandoverExport implements FromView, ShouldAutoSize
{
    public $date_range;
    public $courier;

    public function __construct($date_range = null, $courier = null)
    {
        $this->date_range = $date_range;
        $this->courier = $courier;
    }

    public function view(): View
    {
        $sales = Sale::query()
            ->join('parcel_handovers', 'parcel_handovers.sale_id', '=', 'sales.id');

        if ($this->courier) {
            $sales->where('sales.courier_id', $this->courier);
        }

        if ($this->date_range) {
            $dates = explode(' to ', $this->date_range);
            if (count($dates) > 1) {
                $start_date = date('Y-m-d 00:00:00', strtotime($dates[0]));
                $end_date   = date('Y-m-d 23:59:59', strtotime($dates[1]));
            } else {
                $start_date = date('Y-m-d 00:00:00', strtotime($dates[0]));
                $end_date   = date('Y-m-d 23:59:59', strtotime($dates[0]));
            }

            $sales->whereBetween('parcel_handovers.created_at', [$start_date, $end_date]);
        } else {
            $sales->whereDate('parcel_handovers.created_at', Carbon::today());
        }

        $sales = $sales->with(['sale_items.get_product', 'get_courier', 'get_store'])
            ->select('sales.*', 'sales.created_at as sales_created_at', 'parcel_handovers.created_at as handover_created_at', 'parcel_handovers.is_temp')
            ->orderBy('parcel_handovers.created_at', 'desc')
            ->get();

        return view('backEnd.parcel_handover.excel_export', [
            'sales' => $sales,
        ]);
    }
}
