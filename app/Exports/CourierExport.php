<?php

namespace App\Exports;

use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class CourierExport implements FromView, ShouldAutoSize
{
    public $data;
    public $status;

    public function __construct($data, $status)
    {
        $this->data = $data;
        $this->status = $status;
    }

    public function view(): View
    {
        $data = Sale::with('sale_items', 'get_courier')->find($this->data);

        if ($this->status == 1) {
            $view = 'backEnd.sale.export.pathao_csv';
        }
        //dd($data);
        return view($view, [
            'data' => $data,
        ]);
    }
}
