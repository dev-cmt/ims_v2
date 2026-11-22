<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Employee Report</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #333;
            margin: 30px;
        }
        h2 {
            text-align: center;
            margin-bottom: 10px;
            text-transform: uppercase;
        }
        p {
            margin: 3px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th, td {
            border: 1px solid #ccc;
            padding: 6px 4px;
            text-align: center;
        }
        th {
            background-color: #f5f5f5;
            font-weight: bold;
        }
        tfoot td {
            font-weight: bold;
            background-color: #f9f9f9;
        }
        .summary {
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <h2>Employee Report</h2>

    <div class="summary">
        <p><strong>Employee Name:</strong> {{ $employeeName }}</p>
        <p><strong>Date Range:</strong> {{ date('d M Y', strtotime($start_date)) }} - {{ date('d M Y', strtotime($end_date)) }}</p>
        <p><strong>Total Orders:</strong> {{ $data->total }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Status</th>
                <th>Count</th>
                <th>Percentage</th>
            </tr>
        </thead>
        <tbody>
            @php
                $statuses = [
                    'Pending' => $data->pending,
                    'Confirmed' => $data->processing,
                    'Hold' => $data->hold,
                    'Canceled' => $data->canceled,
                    'Print' => $data->print,
                    'Stockout' => $data->stockout,
                    'Packaged' => $data->packaged,
                    'Courier Entry' => $data->courier_entry,
                    'On Delivery' => $data->on_delivery,
                    'Delivered' => $data->delivered,
                    'Partial Delivered' => $data->partial_delivered,
                    'Return' => $data->s_return,
                    'Return Received' => $data->return_received,
                    'Exchange' => $data->exchange,
                ];
            @endphp

            @foreach ($statuses as $status => $count)
                <tr>
                    <td>{{ $status }}</td>
                    <td>{{ $count }}</td>
                    <td>
                        {{ $data->total > 0 ? number_format(($count / $data->total) * 100, 2) . '%' : '0%' }}
                    </td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td><strong>Total</strong></td>
                <td>{{ $data->total }}</td>
                <td>100%</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
