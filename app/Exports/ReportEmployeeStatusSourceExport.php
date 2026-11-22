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

class ReportEmployeeStatusSourceExport implements FromView, ShouldAutoSize
{
    public $date_range;
    public $type;

    public function __construct($date_range,$type)
    {
        $this->date_range = $date_range;
        $this->type = $type;
    }

    public function view(): View
    {
        $data = Sale::query()->with('get_user')->join('users', 'users.id', '=', 'sales.assigned_to');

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

        if ($this->type == 'status') {
            $data->select(
                'sales.assigned_to',
                DB::raw('COUNT(*) as total'),
                DB::raw("COUNT(IF(sales.status = '0', 1, NULL)) as pending"),
                DB::raw("COUNT(IF(sales.status = '1', 1, NULL)) as processing"),
                DB::raw("COUNT(IF(sales.status = '2', 1, NULL)) as hold"),
                DB::raw("COUNT(IF(sales.status = '3', 1, NULL)) as canceled"),
                DB::raw("COUNT(IF(sales.status = '4', 1, NULL)) as print"),
                DB::raw("COUNT(IF(sales.status = '5', 1, NULL)) as stockout"),
                DB::raw("COUNT(IF(sales.status = '6', 1, NULL)) as packaged"),
                DB::raw("COUNT(IF(sales.status = '7', 1, NULL)) as courier_entry"),
                DB::raw("COUNT(IF(sales.status = '8', 1, NULL)) as on_delivery"),
                DB::raw("COUNT(IF(sales.status = '9', 1, NULL)) as delivered"),
                DB::raw("COUNT(IF(sales.status = '10', 1, NULL)) as partial_delivered"),
                DB::raw("COUNT(IF(sales.status = '11', 1, NULL)) as s_return"),
                DB::raw("COUNT(IF(sales.status = '12', 1, NULL)) as return_received"),
                DB::raw("COUNT(IF(sales.status = '13', 1, NULL)) as exchange"),
                );
        } elseif ($this->type == 'source') {
            $data->select(
                'sales.assigned_to',
                DB::raw('COUNT(*) as total_source'),
                DB::raw("COUNT(IF(sales.source = 'direct', 1, NULL)) as s_direct"),
                DB::raw("COUNT(IF(sales.source = 'incomplete', 1, NULL)) as s_incomplete"),
                DB::raw("COUNT(IF(sales.source = 'whatsapp', 1, NULL)) as s_whatsapp"),
                DB::raw("COUNT(IF(sales.source = 'page', 1, NULL)) as s_page"),
                DB::raw("COUNT(IF(sales.source = 'call', 1, NULL)) as s_call"),
                DB::raw("COUNT(IF(sales.source = 'instagram', 1, NULL)) as s_instagram"),
                DB::raw("COUNT(IF(sales.source = 'office sale', 1, NULL)) as s_office_sale"),
                );
        }

        $data = $data->whereBetween('sales.created_at', [$start_date, $end_date])
            ->groupBy('sales.assigned_to')
            ->orderBy('sales.assigned_to', 'asc')
            ->get();

        $view = 'backEnd.report.exports.employee_status_source_wise_csv_export';

        return view($view, [
            'data' => $data,
            'type' => $this->type,
        ]);
    }
}
