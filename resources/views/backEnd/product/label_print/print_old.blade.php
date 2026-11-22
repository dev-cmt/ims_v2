<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Invoice</title>
    <style>
        @media print {
            /*body {
                zoom: 75%;
            }*/
            .pagebreak {
                clear: both;
                page-break-after: always;
            }
        }

        body {
            font-family: sans-serif;
            font-size: 12px;
            margin: 0;
        }

        .pagebreak {
            clear: both;
            page-break-after: always;
        }
    </style>
</head>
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
<body style="display: flex;flex-direction: column;justify-content: center;align-items: center">
@for($i=0; $i<$data['number_of_labels'];$i++)
    @if($i != 0)
        <div class="pagebreak"></div>
    @endif
    <div style="border:1px dashed #b3b3b3;width: 31.75mm;height: 25.4mm;padding: 3px;text-align: center">
        <p style="margin: 0;margin-bottom: 2px;font-size: 10px;max-height: 34px;overflow: hidden">{{$data['product']->name}}</p>
        <p style="margin: 0;font-weight: bold;margin-bottom: 2px;">BDT{{number_format($price,2)}}</p>
        <img style="height: 25px;width: 95%" class="barcode" src="data:image/png;base64,{{DNS1D::getBarcodePNG($sku, 'C128')}}" alt="barcode"/>
        <p style="margin: 0;font-weight: bold;font-size: 14px">{{$sku}}</p>
    </div>
@endfor
<script>
    window.onload = function () {
        window.print();
        window.close();
    }
</script>
</body>
</html>
