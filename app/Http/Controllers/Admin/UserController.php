<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Intervention\Image\Facades\Image;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;
use App\Models\Store;
use App\Models\User;
use Validator;

class UserController extends Controller
{
    public function index()
    {
        $users = User::all();
        $stores = Store::where('status', true)->get();

        return view('backEnd.user.index', compact('users', 'stores'));
    }

    public function store(Request $request)
    {
        // dd($request->all());
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'phone'    => 'required|unique:users,phone',
            'email' => 'required',
            'password' => 'required|min:6',
        ]);

        if (!$validator->passes()) {
            return response()->json(['res_status' => 0, 'error' => $validator->errors()->toArray()]);
        } else {
            //feature image upload
            if ($request->hasFile('avatar')) {
                $uniq_id = uniqid();
                $destinationPath = public_path('uploads/');
                $file1 = $request->file('avatar');

                $org_file_name1 = $file1->getClientOriginalName();
                $file_name = $uniq_id . '_100x100' . '.' . $file1->getClientOriginalExtension();

                $img = Image::make($file1->getRealPath());
                $img->resize(100, 100, function (/*$constraint*/) {
                    /*$constraint->aspectRatio();*/
                })->save($destinationPath . '/' . $file_name);

                $url = 'uploads/' . $file_name;
                // $url = $file_id->id;
            } else {
                $url = null;
            }

            $input = array_merge($request->all(), [
                'avatar' => $url,
                'password' => Hash::make($request['password']),
            ]);

            $user = User::create($input);
            return $user;
        }
    }


    public function update(Request $request)
    {
        // dd($request->all());
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'email' => 'required',
            'phone' => 'required|unique:users,phone,' . $request->id,
        ]);

        if (!$validator->passes()) {
            return response()->json(['res_status' => 0, 'error' => $validator->errors()->toArray()]);
        } else {

            //feature image upload
            if ($request->hasFile('avatar')) {
                $uniq_id = uniqid();
                $destinationPath = public_path('uploads');
                $file1 = $request->file('avatar');

                $org_file_name1 = $file1->getClientOriginalName();
                $file_name = $uniq_id . '_100x100' . '.' . $file1->getClientOriginalExtension();

                $img = Image::make($file1->getRealPath());
                $img->resize(100, 100, function (/*$constraint*/) {
                    /*$constraint->aspectRatio();*/
                })->save($destinationPath . '/' . $file_name);

                $url = 'uploads/' . $file_name;
            } else {
                $url = $request->avatar_old;
            }

            $input = array_merge($request->all(), [
                'avatar' => $url,
            ]);

            $user = User::find($request->id)->update($input);
            return $user;
        }
    }


    public function delete(Request $request)
    {
        $customer = User::find($request->id)->delete();
        return $customer;
    }
}
