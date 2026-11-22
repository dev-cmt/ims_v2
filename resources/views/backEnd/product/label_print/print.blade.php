<body style="margin: 0;">
<table align="center" style="border-spacing: 0in 0in; overflow: hidden !important;">
@php
    $price = 0;
    if ($data['product']->has_variant == 1){
        $price = $data['product']->get_product_attributes()->where('variant_sku',$sku)->first()->variant_price;
        //$sku = $data['product']->get_product_attributes->variant_sku;
    }else{
        if ($data['product']->sale_price>0){
            $price = $data['product']->sale_price;
        }else{
            $price = $data['product']->regular_price;
        }
        //$sku = $data['product']->sku;
    }
@endphp
@for($i=0; $i<$data['number_of_labels'];$i++)
    <!-- create a new row -->
        <tr>
            <!-- <columns column-count="1" column-gap="0"> -->
            <td align="center" valign="center">
                <div style="overflow: hidden !important;display: flex; flex-wrap: wrap;align-content: center;width: 1.50in; height: 0.98in;">
                    <div>
                        <span style="display: block !important; font-size: 10px;max-height: 23px;overflow: hidden">{{$data['product']->name}}</span>
                        <span style="font-weight: bold;margin-bottom: 2px;font-size: 12px"><b>BDT {{number_format($price,2)}}</b></span>
                        <br>
                        <img style="max-width:90% !important;height: 0.40in !important;"
                             src="data:image/png;base64,{{DNS1D::getBarcodePNG($sku, 'C128')}}">
                        {{--{!! DNS1D::getBarcodeHTML($sku, 'C128',.8,45) !!}--}}
                        <span style="font-size: 12px">{{$sku}}</span>
                    </div>
                </div>
            </td>
        </tr>
    @endfor
</table>

<style type="text/css">
    td {
        border: 1px dotted #ddd;
        font-family: Arial;
    }

    @media print {
        table {
            page-break-after: always;
        }

        @page {
            size: 1.5in 1in;
            /*width: 1.2500in !important;*/
            /*height:1.0000in !important ;*/
            margin-top: 0in !important;
            margin-bottom: 0in !important;
            margin-left: 0in !important;
            margin-right: 0in !important;
        }
    }
</style>
<script>
    window.onload = function () {
        window.print();
        window.close();
    }
</script>
</body>
