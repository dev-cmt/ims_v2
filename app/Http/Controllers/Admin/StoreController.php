<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Helpers\ImageHelper;
use Illuminate\Http\Request;
use App\Models\StoreType;
use App\Models\Store;
use Validator;

class StoreController extends Controller
{
    public function __construct()
    {
        $this->paginate_value = 50;
    }

    public function index()
    {
        $stores = Store::with('get_store_type')->orderBy('id', 'desc')->paginate($this->paginate_value);
        $storeTypes = StoreType::all();
        return view('backEnd.store.index', compact('stores', 'storeTypes'));
    }

    public function create()
    {
        $storeTypes = StoreType::all();
        return view('backEnd.store.create', compact('storeTypes'));
    }

    public function edit($id)
    {
        $data = Store::find($id);
        $storeTypes = StoreType::all();
        return view('backEnd.store.edit', compact('data', 'storeTypes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'   => 'required',
            'status' => 'required',
        ]);

        $url = ImageHelper::uploadImage($request->file('logo'), 'uploads/stores');
        $faviconUrl = ImageHelper::uploadImage($request->file('favicon'), 'uploads/stores');

        // Build clean social_links array (filter empty values)
        $socialLinks = array_filter(array_map('trim', (array) $request->input('social_links', [])));

        $input = array_merge($request->except('social_links'), [
            'logo'         => $url,
            'favicon'      => $faviconUrl,
            'social_links' => !empty($socialLinks) ? $socialLinks : null,
        ]);

        Store::create($input);

        return redirect()->route('store.index')->with('success', 'Store created successfully');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name'   => 'required',
            'status' => 'required',
        ]);

        $store = Store::findOrFail($id);
        $url = $request->old_logo;
        $faviconUrl = $request->old_favicon;

        if ($request->hasFile('logo')) {
            $url = ImageHelper::uploadImage($request->file('logo'), 'uploads/stores', $store->logo);
        }

        if ($request->hasFile('favicon')) {
            $faviconUrl = ImageHelper::uploadImage($request->file('favicon'), 'uploads/stores', $store->favicon);
        }

        // Build clean social_links array (filter empty values)
        $socialLinks = array_filter(array_map('trim', (array) $request->input('social_links', [])));

        $input = array_merge($request->except('social_links'), [
            'logo'         => $url,
            'favicon'      => $faviconUrl,
            'social_links' => !empty($socialLinks) ? $socialLinks : null,
        ]);

        $store->update($input);

        return redirect()->route('store.index')->with('success', 'Store updated successfully');
    }

    public function delete(Request $request)
    {
        $store = Store::find($request->id)->delete();
        return $store;
    }

    public function storeCouriers($id)
    {
        $data = Store::find($id);
        return view('backEnd.store.couriers', compact('data'));
    }

    public function marketplace($id)
    {
        $store = Store::findOrFail($id);

        return view('backEnd.store.marketplace', compact('store'));
    }

    public function marketplaceUpdate(Request $request, $id)
    {
        $request->validate([
            'fb_pixels' => 'nullable|array',
            'fb_pixels.*.pixel_id' => 'nullable|string|max:255',
            'fb_pixels.*.access_token' => 'nullable|string',
            'fb_pixels.*.status' => 'nullable|in:0,1',
            'google_trackings' => 'nullable|array',
            'google_trackings.*.tracking_id' => 'nullable|string|max:255',
            'google_trackings.*.status' => 'nullable|in:0,1',
        ]);

        $store = Store::findOrFail($id);
        $store->update([
            'fb_pixels' => $this->cleanMarketplaceRows($request->input('fb_pixels', []), ['pixel_id', 'access_token']),
            'google_trackings' => $this->cleanMarketplaceRows($request->input('google_trackings', []), ['tracking_id']),
        ]);

        return redirect()->route('store.marketplace', $store->id)
            ->with('success', 'Marketplace settings updated successfully.');
    }

    private function cleanMarketplaceRows(array $rows, array $valueKeys)
    {
        return array_values(array_filter(array_map(function ($row) use ($valueKeys) {
            $row = is_array($row) ? $row : [];
            $hasValue = false;

            foreach ($valueKeys as $key) {
                if (trim((string) ($row[$key] ?? '')) !== '') {
                    $hasValue = true;
                    break;
                }
            }

            if (!$hasValue) {
                return null;
            }

            $cleanRow = [];
            foreach ($valueKeys as $key) {
                $cleanRow[$key] = trim((string) ($row[$key] ?? ''));
            }
            $cleanRow['status'] = (string) ($row['status'] ?? '1') === '0' ? '0' : '1';

            return $cleanRow;
        }, $rows)));
    }

    public function storePathaoCourierUpdate(Request $request)
    {
        if ($request->pathao_is_active == 1) {
            $pathao_is_active = 1;
        } elseif ($request->pathao_is_active == 0) {
            $pathao_is_active = 0;
        } else {
            $pathao_is_active = 0;
        }
        $input = array_merge($request->all(), [
            'pathao_is_active' => $pathao_is_active
        ]);
        Store::find($request->id)->update($input);
        return redirect()->route('store.index')->with('success', 'Store Courier Info Updated Successfully');
    }

    public function storeSteadfastCourierUpdate(Request $request)
    {
        if ($request->is_steadfast_active == 1) {
            $is_steadfast_active = 1;
        } elseif ($request->is_steadfast_active == 0) {
            $is_steadfast_active = 0;
        } else {
            $is_steadfast_active = 0;
        }
        $input = array_merge($request->all(), [
            'is_steadfast_active' => $is_steadfast_active
        ]);
        Store::find($request->id)->update($input);
        return redirect()->route('store.index')->with('success', 'Store Courier Info Updated Successfully');
    }

    public function storeCarryBeeCourierUpdate(Request $request)
    {
        if ($request->carrybee_is_active == 1) {
            $carrybee_is_active = 1;
        } elseif ($request->carrybee_is_active == 0) {
            $carrybee_is_active = 0;
        } else {
            $carrybee_is_active = 0;
        }
        $input = array_merge($request->all(), [
            'carrybee_is_active' => $carrybee_is_active
        ]);
        Store::find($request->id)->update($input);
        return redirect()->route('store.index')->with('success', 'Store Courier Info Updated Successfully');
    }
    public function storeSeventonCourierUpdate(Request $request)
    {
        if ($request->seventon_is_active == 1) {
            $seventon_is_active = 1;
        } elseif ($request->seventon_is_active == 0) {
            $seventon_is_active = 0;
        } else {
            $seventon_is_active = 0;
        }
        $input = array_merge($request->all(), [
            'seventon_is_active' => $seventon_is_active
        ]);
        Store::find($request->id)->update($input);
        return redirect()->route('store.index')->with('success', 'Store Courier Info Updated Successfully');
    }
}
