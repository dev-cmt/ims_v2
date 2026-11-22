<table>
    <thead>
    <tr>
        <th style="text-align:center;font-weight:bold">Product</th>
        <th style="text-align:center;font-weight:bold">Pathao</th>
        <th style="text-align:center;font-weight:bold">Steadfast</th>
        <th style="text-align:center;font-weight:bold">RedX</th>
        <th style="text-align:center;font-weight:bold">RX</th>
        <th style="text-align:center;font-weight:bold">CarryBee</th>
        <th style="text-align:center;font-weight:bold">Total Quantity</th>
        <th style="text-align:center;font-weight:bold">Total Price</th>
        <th style="text-align:center;font-weight:bold">Total Discount</th>
        <th style="text-align:center;font-weight:bold">Total Delivery Charge</th>
        <th style="text-align:center;font-weight:bold">Total Courier Charge</th>
        <th style="text-align:center;font-weight:bold">Profit/Loss</th>
    </tr>
    </thead>
    <tbody>
    <?php
    $i = 1;
    $t_pathao = 0;
    $t_steadfast = 0;
    $t_redx = 0;
    $t_rx = 0;
    $t_carrybee = 0;
    $t_quantity = 0;
    $t_price = 0;
    $t_discount = 0;
    $t_d_charge = 0;
    $t_c_charge = 0;
    $profit_loss = 0;
    $t_profit_loss = 0;
    ?>
    @foreach($data as $key => $item)
        <?php
        $t_pathao += $item->pathao;
        $t_steadfast += $item->steadfast;
        $t_redx += $item->redx;
        $t_rx += $item->rx;
        $t_carrybee += $item->carrybee;
        $t_quantity += $item->total_quantity;
        $t_price += $item->total_price;
        $t_discount += $item->total_discount;
        $t_d_charge += $item->total_shipping_cost;
        $t_c_charge += $item->total_delivery_fee;

        $profit_loss = (($item->total_price + $item->total_shipping_cost) - $item->total_discount) - $item->total_delivery_fee;
        $t_profit_loss += $profit_loss;
        ?>
        <tr style="vertical-align: top">
            <td>{{$item->get_product->name}}</td>
            <td style="text-align:center">{{$item->pathao}}</td>
            <td style="text-align:center">{{$item->steadfast}}</td>
            <td style="text-align:center">{{$item->redx}}</td>
            <td style="text-align:center">{{$item->rx}}</td>
            <td style="text-align:center">{{$item->carrybee}}</td>
            <td style="text-align:center">{{$item->total_quantity}}</td>
            <td style="text-align:center">{{number_format($item->total_price,2,'.','')}}</td>
            <td style="text-align:center">{{number_format($item->total_discount,2,'.','')}}</td>
            <td style="text-align:center">{{number_format($item->total_shipping_cost,2,'.','')}}</td>
            <td style="text-align:center">{{number_format($item->total_delivery_fee,2,'.','')}}</td>
            <td style="text-align:center">{{number_format($profit_loss,2,'.','')}}</td>
        </tr>
    @endforeach
    <tr class="bg-gray-300">
        <td></td>
        <th style="text-align:center;font-weight:bold">{{$t_pathao}}</th>
        <th style="text-align:center;font-weight:bold">{{$t_steadfast}}</th>
        <th style="text-align:center;font-weight:bold">{{$t_redx}}</th>
        <th style="text-align:center;font-weight:bold">{{$t_rx}}</th>
        <th style="text-align:center;font-weight:bold">{{$t_carrybee}}</th>
        <th style="text-align:center;font-weight:bold">{{$t_quantity}}</th>
        <th style="text-align:center;font-weight:bold">{{number_format($t_price,2,'.','')}}</th>
        <th style="text-align:center;font-weight:bold">{{number_format($t_discount,2,'.','')}}</th>
        <th style="text-align:center;font-weight:bold">{{number_format($t_d_charge,2,'.','')}}</th>
        <th style="text-align:center;font-weight:bold">{{number_format($t_c_charge,2,'.','')}}</th>
        <th style="text-align:center;font-weight:bold">{{number_format($t_profit_loss,2,'.','')}}</th>
    </tr>
    </tbody>
</table>
