<?php

namespace App\Exports;

use App\Models\Sale;
use App\Models\SaleReturn;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class ReturnReceivedExport implements FromView, ShouldAutoSize
{
    public $courier;

    public function __construct($courier = null)
    {
        $this->courier = $courier;
    }

    public function view(): View
    {
        $sales = Sale::query()
            ->join('sale_returns', 'sale_returns.sale_id', '=', 'sales.id')
            ->where('sale_returns.refund_status', SaleReturn::STATUS_COMPLETED)
            ->when($this->courier, fn($q) => $q->where('sales.courier_id', $this->courier))
            ->with(['sale_items.get_product', 'get_courier', 'get_store'])
            ->select('sales.*', 'sales.created_at as sales_created_at', 'sale_returns.created_at as return_created_at')
            ->orderBy('sale_returns.created_at', 'desc')
            ->get();

        return view('backEnd.sale_return.excel_export', [
            'sales' => $sales
        ]);
    }
}
