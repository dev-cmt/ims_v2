<table>
    <thead>
    <tr>
        <th style="text-align: center;font-weight: bold">Employee</th>
        @if($type == 'status')
            <th style="text-align: center;font-weight: bold">Total</th>
            <th style="text-align: center;font-weight: bold">Pending</th>
            <th style="text-align: center;font-weight: bold">Confirmed</th>
            <th style="text-align: center;font-weight: bold">Hold</th>
            <th style="text-align: center;font-weight: bold">Canceled</th>
            <th style="text-align: center;font-weight: bold">Print</th>
            <th style="text-align: center;font-weight: bold">Stockout</th>
            <th style="text-align: center;font-weight: bold">Packaged</th>
            <th style="text-align: center;font-weight: bold">Courier Entry</th>
            <th style="text-align: center;font-weight: bold">On Delivery</th>
            <th style="text-align: center;font-weight: bold">Delivered</th>
            <th style="text-align: center;font-weight: bold">Partial Delivered</th>
            <th style="text-align: center;font-weight: bold">Return</th>
            <th style="text-align: center;font-weight: bold">Return Received</th>
            <th style="text-align: center;font-weight: bold">Exchange</th>
        @elseif($type == 'source')
            <th style="text-align: center;font-weight: bold">Total</th>
            <th style="text-align: center;font-weight: bold">Direct</th>
            <th style="text-align: center;font-weight: bold">Incomplete</th>
            <th style="text-align: center;font-weight: bold">Whatsapp</th>
            <th style="text-align: center;font-weight: bold">Page</th>
            <th style="text-align: center;font-weight: bold">Call</th>
            <th style="text-align: center;font-weight: bold">Instagram</th>
            <th style="text-align: center;font-weight: bold">Office Sale</th>
        @endif
    </tr>
    </thead>
    <tbody>
    <?php
    $i = 1;
    $total = 0;
    $pending = 0;
    $processing = 0;
    $hold = 0;
    $canceled = 0;
    $print = 0;
    $stockout = 0;
    $packaged = 0;
    $courier_entry = 0;
    $on_delivery = 0;
    $delivered = 0;
    $partial_delivered = 0;
    $s_return = 0;
    $return_received = 0;
    $exchange = 0;

    $total_source = 0;
    $s_direct = 0;
    $s_incomplete = 0;
    $s_whatsapp = 0;
    $s_page = 0;
    $s_call = 0;
    $s_instagram = 0;
    $s_office_sale = 0;
    ?>
    @foreach($data as $key => $item)
        <?php
        $total += $item->total;
        $pending += $item->pending;
        $processing += $item->processing;
        $hold += $item->hold;
        $canceled += $item->canceled;
        $print += $item->print;
        $stockout += $item->stockout;
        $packaged += $item->packaged;
        $courier_entry += $item->courier_entry;
        $on_delivery += $item->on_delivery;
        $delivered += $item->delivered;
        $partial_delivered += $item->partial_delivered;
        $s_return += $item->s_return;
        $return_received += $item->return_received;
        $exchange += $item->exchange;

        $total_source += $item->total_source;
        $s_direct += $item->s_direct;
        $s_incomplete += $item->s_incomplete;
        $s_whatsapp += $item->s_whatsapp;
        $s_page += $item->s_page;
        $s_call += $item->s_call;
        $s_instagram += $item->s_instagram;
        $s_office_sale += $item->s_office_sale;
        ?>
        <tr>
            <td style="text-align: center">{{$item->get_user->name}}</td>
            @if($type == 'status')
                <td style="text-align: center">{{$item->total}}<br>
                    <span class="text-success">100%</span>
                </td>
                <td style="text-align: center">{{$item->pending}} <br>
                    <span class="text-info">{{$item->pending>0?number_format($item->pending/$item->total*100,2):0}}%</span>
                </td>
                <td style="text-align: center">{{$item->processing}} <br>
                    <span class="text-info">{{$item->processing>0?number_format($item->processing/$item->total*100,2):0}}%</span>
                </td>
                <td style="text-align: center">{{$item->hold}} <br>
                    <span class="text-info">{{$item->hold>0?number_format($item->hold/$item->total*100,2):0}}%</span>
                </td>
                <td style="text-align: center">{{$item->canceled}} <br>
                    <span class="text-info">{{$item->canceled>0?number_format($item->canceled/$item->total*100,2):0}}%</span>
                </td>
                <td style="text-align: center">{{$item->print}} <br>
                    <span class="text-info">{{$item->print>0?number_format($item->print/$item->total*100,2):0}}%</span>
                </td>
                <td style="text-align: center">{{$item->stockout}} <br>
                    <span class="text-info">{{$item->stockout>0?number_format($item->stockout/$item->total*100,2):0}}%</span>
                </td>
                <td style="text-align: center">{{$item->packaged}} <br>
                    <span class="text-info">{{$item->packaged>0?number_format($item->packaged/$item->total*100,2):0}}%</span>
                </td>
                <td style="text-align: center">{{$item->courier_entry}} <br>
                    <span class="text-info">{{$item->courier_entry>0?number_format($item->courier_entry/$item->total*100,2):0}}%</span>
                </td>
                <td style="text-align: center">{{$item->on_delivery}} <br>
                    <span class="text-info">{{$item->on_delivery>0?number_format($item->on_delivery/$item->total*100,2):0}}%</span>
                </td>
                <td style="text-align: center">{{$item->delivered}} <br>
                    <span class="text-info">{{$item->delivered>0?number_format($item->delivered/$item->total*100,2):0}}%</span>
                </td>
                <td style="text-align: center">{{$item->partial_delivered}} <br>
                    <span class="text-info">{{$item->partial_delivered>0?number_format($item->partial_delivered/$item->total*100,2):0}}%</span>
                </td>
                <td style="text-align: center">{{$item->s_return}} <br>
                    <span class="text-info">{{$item->s_return>0?number_format($item->s_return/$item->total*100,2):0}}%</span>
                </td>
                <td style="text-align: center">{{$item->return_received}} <br>
                    <span class="text-info">{{$item->return_received>0?number_format($item->return_received/$item->total*100,2):0}}%</span>
                </td>
                <td style="text-align: center">{{$item->exchange}} <br>
                    <span class="text-info">{{$item->exchange>0?number_format($item->exchange/$item->total*100,2):0}}%</span>
                </td>
            @elseif($type == 'source')
                <td style="text-align: center">{{$item->total_source}}<br>
                    <span class="text-success">100%</span>
                </td>
                <td style="text-align: center">{{$item->s_direct}} <br>
                    <span class="text-info">{{$item->s_direct>0?number_format($item->s_direct/$item->total_source*100,2):0}}%</span>
                </td>
                <td style="text-align: center">{{$item->s_incomplete}} <br>
                    <span class="text-info">{{$item->s_incomplete>0?number_format($item->s_incomplete/$item->total_source*100,2):0}}%</span>
                </td>
                <td style="text-align: center">{{$item->s_whatsapp}} <br>
                    <span class="text-info">{{$item->s_whatsapp>0?number_format($item->s_whatsapp/$item->total_source*100,2):0}}%</span>
                </td>
                <td style="text-align: center">{{$item->s_page}} <br>
                    <span class="text-info">{{$item->s_page>0?number_format($item->s_page/$item->total_source*100,2):0}}%</span>
                </td>
                <td style="text-align: center">{{$item->s_call}} <br>
                    <span class="text-info">{{$item->s_call>0?number_format($item->s_call/$item->total_source*100,2):0}}%</span>
                </td>
                <td style="text-align: center">{{$item->s_instagram}} <br>
                    <span class="text-info">{{$item->s_instagram>0?number_format($item->s_instagram/$item->total_source*100,2):0}}%</span>
                </td>
                <td style="text-align: center">{{$item->s_office_sale}} <br>
                    <span class="text-info">{{$item->s_office_sale>0?number_format($item->s_office_sale/$item->total_source*100,2):0}}%</span>
                </td>
            @endif
        </tr>
    @endforeach
    <tr class="bg-gray-300">
        <td></td>
        @if($type == 'status')
            <th style="text-align: center;font-weight: bold">{{$total}}<br>
                <span class="text-success">100%</span>
            </th>
            <th style="text-align: center;font-weight: bold">{{$pending}} <br>
                <span class="text-info">{{$pending>0?number_format($pending/$total*100,2):0}}%</span>
            </th>
            <th style="text-align: center;font-weight: bold">{{$processing}} <br>
                <span class="text-info">{{$processing>0?number_format($processing/$total*100,2):0}}%</span>
            </th>
            <th style="text-align: center;font-weight: bold">{{$hold}} <br>
                <span class="text-info">{{$hold>0?number_format($pending/$total*100,2):0}}%</span>
            </th>
            <th style="text-align: center;font-weight: bold">{{$canceled}} <br>
                <span class="text-info">{{$canceled>0?number_format($canceled/$total*100,2):0}}%</span>
            </th>
            <th style="text-align: center;font-weight: bold">{{$print}} <br>
                <span class="text-info">{{$print>0?number_format($print/$total*100,2):0}}%</span>
            </th>
            <th style="text-align: center;font-weight: bold">{{$stockout}} <br>
                <span class="text-info">{{$stockout>0?number_format($stockout/$total*100,2):0}}%</span>
            </th>
            <th style="text-align: center;font-weight: bold">{{$packaged}} <br>
                <span class="text-info">{{$packaged>0?number_format($packaged/$total*100,2):0}}%</span>
            </th>
            <th style="text-align: center;font-weight: bold">{{$courier_entry}} <br>
                <span class="text-info">{{$courier_entry>0?number_format($courier_entry/$total*100,2):0}}%</span>
            </th>
            <th style="text-align: center;font-weight: bold">{{$on_delivery}} <br>
                <span class="text-info">{{$on_delivery>0?number_format($on_delivery/$total*100,2):0}}%</span>
            </th>
            <th style="text-align: center;font-weight: bold">{{$delivered}} <br>
                <span class="text-info">{{$delivered>0?number_format($delivered/$total*100,2):0}}%</span>
            </th>
            <th style="text-align: center;font-weight: bold">{{$partial_delivered}} <br>
                <span class="text-info">{{$partial_delivered>0?number_format($partial_delivered/$total*100,2):0}}%</span>
            </th>
            <th style="text-align: center;font-weight: bold">{{$s_return}} <br>
                <span class="text-info">{{$s_return>0?number_format($s_return/$total*100,2):0}}%</span>
            </th>
            <th style="text-align: center;font-weight: bold">{{$return_received}} <br>
                <span class="text-info">{{$return_received>0?number_format($return_received/$total*100,2):0}}%</span>
            </th>
            <th style="text-align: center;font-weight: bold">{{$exchange}} <br>
                <span class="text-info">{{$exchange>0?number_format($exchange/$total*100,2):0}}%</span>
            </th>
        @elseif($type == 'source')
            <th style="text-align: center;font-weight: bold">{{$total_source}}<br>
                <span class="text-success">100%</span>
            </th>
            <th style="text-align: center;font-weight: bold">{{$s_direct}} <br>
                <span class="text-info">{{$s_direct>0?number_format($s_direct/$total_source*100,2):0}}%</span>
            </th>
            <th style="text-align: center;font-weight: bold">{{$s_incomplete}} <br>
                <span class="text-info">{{$s_incomplete>0?number_format($s_incomplete/$total_source*100,2):0}}%</span>
            </th>
            <th style="text-align: center;font-weight: bold">{{$s_whatsapp}} <br>
                <span class="text-info">{{$s_whatsapp>0?number_format($s_whatsapp/$total_source*100,2):0}}%</span>
            </th>
            <th style="text-align: center;font-weight: bold">{{$s_page}} <br>
                <span class="text-info">{{$s_page>0?number_format($s_page/$total_source*100,2):0}}%</span>
            </th>
            <th style="text-align: center;font-weight: bold">{{$s_call}} <br>
                <span class="text-info">{{$s_call>0?number_format($s_call/$total_source*100,2):0}}%</span>
            </th>
            <th style="text-align: center;font-weight: bold">{{$s_instagram}} <br>
                <span class="text-info">{{$s_instagram>0?number_format($s_instagram/$total_source*100,2):0}}%</span>
            </th>
            <th style="text-align: center;font-weight: bold">{{$s_office_sale}} <br>
                <span class="text-info">{{$s_office_sale>0?number_format($s_office_sale/$total_source*100,2):0}}%</span>
            </th>
        @endif
    </tr>
    </tbody>
</table>
