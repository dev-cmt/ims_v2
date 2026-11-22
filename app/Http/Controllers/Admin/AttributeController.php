<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AttributeItem;
use App\Models\Attribute;
use App\Models\Store;
use Validator;

class AttributeController extends Controller
{
    public function __construct()
    {
        $this->paginate_value = 50;
    }

    public function index()
    {
        $attributes = Attribute::with('get_items')->orderBy('id', 'desc')->get();

        return view('backEnd.product.attribute.index', compact('attributes'));
    }

    public function Store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'   => 'required',
            'status' => 'required',
        ]);

        if (!$validator->passes()) {
            return response()->json(['res_status' => 0, 'error' => $validator->errors()->toArray()]);
        } else {
            $attribute = Attribute::create([
                'name'      => $request->name,
                'has_image' => $request->boolean('has_image'),
                'status'    => $request->status,
            ]);
            return $attribute;
        }
    }


    public function addAttributeItem(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required',
        ]);

        if (!$validator->passes()) {
            return response()->json(['res_status' => 0, 'error' => $validator->errors()->toArray()]);
        } else {
            $attribute = AttributeItem::create($request->all());
            return $attribute;
        }
    }


    public function updateAttributeItem(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required',
        ]);

        if (!$validator->passes()) {
            return response()->json(['res_status' => 0, 'error' => $validator->errors()->toArray()]);
        } else {
            $input = [
                'name' => $request->name,
            ];

            $attributeItem = AttributeItem::find($request->attribute_id)->update($input);
            return $attributeItem;
        }
    }

    public function deleteAttributeItem($id)
    {
        $attributeItem = AttributeItem::find($id)->delete();
        return redirect()->route('attribute.index');
    }


    public function update(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'   => 'required',
            'status' => 'required',
        ]);

        if (!$validator->passes()) {
            return response()->json(['res_status' => 0, 'error' => $validator->errors()->toArray()]);
        } else {
            $attribute = Attribute::find($request->id)->update([
                'name'      => $request->name,
                'has_image' => $request->boolean('has_image'),
                'status'    => $request->status,
            ]);
            return $attribute;
        }
    }

    public function delete(Request $request)
    {
        $attribute = Attribute::find($request->id)->delete();
        return $attribute;
    }





    public function sync()
    {
        $stores = Store::where('status', 1)->get();

        // dd($stores);

        if (count($stores) > 0) {
            foreach ($stores as $store) {
                $url = $store->base_url . $store->ep_attributes;
                $curl = curl_init();

                curl_setopt_array($curl, [
                    CURLOPT_URL => $url,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 0,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => 'GET',
                ]);

                $response = curl_exec($curl);


                curl_close($curl);

                $attributes = json_decode($response);

                // dd($attributes);

                $allAttributes = Attribute::where('store_id', $store->id)->pluck('p_id')->toArray();

                // dd($allAttributes);

                $arr = [];
                $deleteArr = [];
                if($attributes){
                    if (count($attributes) > 0) {
                        foreach ($attributes as $attribute) {

                          

                            array_push($arr, $attribute->id);

                            if (!in_array($attribute->id, $allAttributes)) {


                                $data = [
                                    'p_id' => $attribute->id,
                                    'store_id' => $store->id,
                                    'name' => $attribute->title,
                                    'status' => $attribute->status,
                                ];


                                $at = Attribute::create($data);

                                 

                                if(count($attribute->get_items) > 0){



                                    foreach($attribute->get_items as $item){

                                        $attributeItem = [
                                            "attribute_id" => $item->attribute_id,
                                            "name" => $item->item_title,
                                        ];

                                       // dd($attributeItem   );

                                        AttributeItem::create($attributeItem);
                                    }

                                }


                            }else{
                                $att = Attribute::where('p_id', $attribute->id)->first();

                                $data = [
                                    'p_id' => $attribute->id,
                                    'store_id' => $store->id,
                                    'name' => $attribute->title,
                                    'status' => $attribute->status,
                                ];

                                $att->update($data);
                            }
                        }

                        //check if not in array and delete hospital area
                        foreach ($allAttributes as $item) {
                            // dd($item);
                            if (!in_array($item, $arr)) {
                                // dd($item);
                                $attribute = Attribute::where('p_id', $item)->first();

                                $attribute->delete();

                                AttributeItem::where('attribute_id', $attribute->id)->delete();
                            }
                        }
                    }
                }

            }

            return redirect()->back()->with('success','Category Sync Successfully');
        }
    }

}
