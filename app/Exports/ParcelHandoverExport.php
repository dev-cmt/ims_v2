<?php

namespace App\Exports;

use App\Models\Sale;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class ParcelHandoverExport implements FromView, ShouldAutoSize
{
    public $courier;

    public function __construct($courier = null)
    {
        $this->courier = $courier;
    }

    public function view(): View
    {
        $sales = Sale::query()
            ->join('parcel_handovers', 'parcel_handovers.sale_id', '=', 'sales.id')
            ->where('parcel_handovers.is_temp', 1)
            ->when($this->courier, fn($q) => $q->where('sales.courier_id', $this->courier))
            ->with(['sale_items.get_product', 'get_courier', 'get_store'])
            ->select('sales.*', 'sales.created_at as sales_created_at', 'parcel_handovers.created_at as handover_created_at', 'parcel_handovers.is_temp')
            ->orderBy('parcel_handovers.created_at', 'desc')
            ->get();

        return view('backEnd.parcel_handover.excel_export', [
            'sales' => $sales,
        ]);
    }
}
