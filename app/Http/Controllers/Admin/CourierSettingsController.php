<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CarrybeeCity;
use App\Models\CarrybeeZone;
use App\Models\PathaoCity;
use App\Models\PathaoZone;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CourierSettingsController extends Controller
{
    public function __construct()
    {
        $this->paginate_value = 50;
    }

    public function generateTokens(Request $request)
    {
        $credential = DB::table('stores')->select('pathao_client_id', 'pathao_client_secret', 'pathao_username', 'pathao_password')->where('id', $request->id)->first();
        //dd($credential);
        $url = 'https://api-hermes.pathao.com/aladdin/api/v1/issue-token';
        $curl = curl_init();
        $vars = [
            'client_id' => $credential->pathao_client_id,
            'client_secret' => $credential->pathao_client_secret,
            'username' => $credential->pathao_username,
            'password' => $credential->pathao_password,
            'grant_type' => 'password',
        ];
        $headers = [
            'accept: application/json',
            'content-type: application/json',
        ];
        $json_string = json_encode($vars);
        //dd($json_string);
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $json_string);
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        $data = curl_exec($curl);
        $data = json_decode($data, true);
        curl_close($curl);
        //dd($data);

        Store::find($request->id)->update([
            'pathao_access_token' => $data['access_token'],
            'pathao_refresh_token' => $data['refresh_token'],
        ]);

        return back()->with('success', 'Token Generated Successfully');
    }

    public function pathaoGetCities(Request $request)
    {
        /*//for fetch latest cities and save into pathaoCity table
        $credential = DB::table('courier_settings')->select('pathao_access_token')->latest()->first();
        $url = 'https://api-hermes.pathao.com/aladdin/api/v1/countries/1/city-list';
        $curl = curl_init();
        $headers = [
            'accept: application/json',
            'content-type: application/json',
            'Authorization: Bearer ' . $credential->pathao_access_token,
        ];
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_POST, false);
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        $d = curl_exec($curl);
        $d = json_decode($d, true);
        curl_close($curl);

        $data = [];
        foreach ($d['data']['data'] as $key => $item) {
            $data[$item['city_id']] = $item['city_name'];
        }
        foreach ($data as $k => $item) {
            PathaoCity::create([
                'parent_id' => $k,
                'name' => $item,
            ]);
        }*/
    }

    public function pathaoGetZones(Request $request)
    {
        //for fetch latest cities and save into pathaoCity table
        $credential = DB::table('courier_settings')->select('pathao_access_token')->latest()->first();
        $cities = PathaoCity::all();
        foreach ($cities as $city) {
            $url = 'https://api-hermes.pathao.com/aladdin/api/v1/cities/' . $city->parent_id . '/zone-list';
            $curl = curl_init();
            $headers = [
                'accept: application/json',
                'content-type: application/json',
                'Authorization: Bearer ' . $credential->pathao_access_token,
            ];
            curl_setopt($curl, CURLOPT_URL, $url);
            curl_setopt($curl, CURLOPT_POST, false);
            curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
            $d = curl_exec($curl);
            $d = json_decode($d, true);
            curl_close($curl);

            $data = [];
            foreach ($d['data']['data'] as $key => $item) {
                $data[$item['zone_id']] = $item['zone_name'];
            }

            foreach ($data as $zone_id => $zone_name) {
                PathaoZone::create([
                    'parent_id' => $zone_id,
                    'city_id' => $city->parent_id,
                    'name' => $zone_name,
                ]);
            }
        }
    }

    public function getCourierCities(Request $request)
    {
        if ($request->courier_id == 1) {
            $data = DB::table('pathao_cities')->pluck('name', 'parent_id')->toArray();
            //dd($data);
            return response()->json($data);
        }elseif ($request->courier_id == 5) {
            $data = DB::table('carrybee_cities')->pluck('name', 'parent_id')->toArray();
            //dd($data);
            return response()->json($data);
        } else {
            $data = null;
            return response()->json($data);
        }
    }

    public function getCourierZone(Request $request)
    {
        if ($request->courier_id == 1) {
            $data = DB::table('pathao_zones')->where('city_id', $request->city_id)->pluck('name', 'parent_id')->toArray();
            //dd($data);
            return response()->json($data);
        }else if ($request->courier_id == 5) {
            $data = DB::table('carrybee_zones')->where('city_id', $request->city_id)->pluck('name', 'parent_id')->toArray();
            //dd($data);
            return response()->json($data);
        } else {
            $data = null;
            return response()->json($data);
        }
    }

    public function getCourierCitiesZonesBlock(Request $request)
    {
        if ($request->courier_id && $request->city_id && $request->zone_id) {
            if ($request->courier_id == 1) {//1=pathao
                $cities = DB::table('pathao_cities')->pluck('name', 'parent_id');
                $zones = DB::table('pathao_zones')->pluck('name', 'parent_id');

                $city_id = $request->city_id;
                $zone_id = $request->zone_id;

                return view('backEnd.sale.partial.pathao_city_zones', compact('cities', 'zones', 'city_id', 'zone_id'));
            }elseif ($request->courier_id == 5) {//5=carrybee
                $cities = DB::table('carrybee_cities')->pluck('name', 'parent_id');
                $zones = DB::table('carrybee_zones')->pluck('name', 'parent_id');

                $city_id = $request->city_id;
                $zone_id = $request->zone_id;

                return view('backEnd.sale.partial.pathao_city_zones', compact('cities', 'zones', 'city_id', 'zone_id'));
            }
        } else {
            // return "hi";
        }
    }

    public function carrybeeGetCities()
    {
        $credential = DB::table('stores')->where('id', 1)->first();
        //dd($credential);
        $url = 'https://developers.carrybee.com/api/city-list';
        $curl = curl_init();
        $headers = [
            'accept: application/json',
            'content-type: application/json',
            'Authorization: Bearer ' . $credential->carrybee_access_token,
        ];
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_POST, false);
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        $d = curl_exec($curl);
        $d = json_decode($d, true);
        //dd($d['data']['data']);
        curl_close($curl);

        $data = [];
        foreach ($d['data']['data'] as $key => $item) {
            $data[$item['city_id']] = $item['city_name'];
        }
        /*foreach ($data as $k => $item) {
            CarrybeeCity::create([
                'parent_id' => $k,
                'name' => $item,
            ]);
        }*/
    }

    public function carrybeeGetZones()
    {
        $credential = DB::table('stores')->where('id', 1)->first();
        $cities = CarrybeeCity::all();
        foreach ($cities as $city) {
            //dd($credential);
            $url = 'https://developers.carrybee.com/api/cities/' . $city->parent_id . '/zones';
            $curl = curl_init();
            $headers = [
                'accept: application/json',
                'content-type: application/json',
                'Authorization: Bearer ' . $credential->carrybee_access_token,
            ];
            curl_setopt($curl, CURLOPT_URL, $url);
            curl_setopt($curl, CURLOPT_POST, false);
            curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
            $d = curl_exec($curl);
            $d = json_decode($d, true);
            curl_close($curl);

            $data = [];
            foreach ($d['data']['data'] as $key => $item) {
                $data[$item['zone_id']] = $item['zone_name'];
            }

            /*foreach ($data as $zone_id => $zone_name) {
                CarrybeeZone::create([
                    'parent_id' => $zone_id,
                    'city_id' => $city->parent_id,
                    'name' => $zone_name,
                ]);
            }*/
        }
    }


    public function carryBeeGenerateToken(Request $request)
    {
//        dd($request->all());
        $credential = Store::select('id', 'carrybee_email', 'carrybee_password', 'carrybee_access_token')->where('id', $request->id)->first();
        //dd($credential);
        $url = 'https://developers.carrybee.com/api/login';
        $curl = curl_init();
        $vars = [
            'email' => $credential->carrybee_email,
            'password' => $credential->carrybee_password,
            'grant_type' => 'password',
        ];
        $headers = [
            'accept: application/json',
            'content-type: application/json',
        ];
        $json_string = json_encode($vars);
        //dd($json_string);
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $json_string);
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        $data = curl_exec($curl);
        $data = json_decode($data, true);
        curl_close($curl);

        //dd($data['data']['token']);
        $credential->update([
            'carrybee_access_token' => $data['data']['token']
        ]);

        return back()->with('success', 'New Access Token Generated Successfully');
    }
}
