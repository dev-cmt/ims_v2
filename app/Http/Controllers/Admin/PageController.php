<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PageController extends Controller
{
    /**
     * Display a listing of pages with filters.
     */
    public function index(Request $request)
    {
        $query = Page::with('store')->latest('id');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        if ($request->filled('store_id')) {
            if ($request->store_id === 'global') {
                $query->whereNull('store_id');
            } else {
                $query->where('store_id', (int) $request->store_id);
            }
        }

        if ($request->filled('status')) {
            $query->where('status', (int) $request->status);
        }

        $pages  = $query->paginate(15)->withQueryString();
        $stores = Store::where('status', 1)->orderBy('name')->get();

        return view('backEnd.pages.index', compact('pages', 'stores'));
    }

    /**
     * Store a newly created page in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'title'    => 'required|string|max:255',
            'slug'     => 'nullable|string|max:255',
            'store_id' => 'nullable',
            'content'  => 'nullable|string',
            'status'   => 'nullable',
        ]);

        $storeId = $request->filled('store_id') && $request->store_id !== '' ? (int) $request->store_id : null;
        $slug    = $request->filled('slug') ? Str::slug($request->slug) : Str::slug($request->title);

        if (empty($slug)) {
            $slug = 'page-' . Str::random(6);
        }

        // Ensure unique slug per store
        $uniqueSlug = $this->generateUniqueSlug($slug, $storeId);

        Page::create([
            'store_id' => $storeId,
            'title'    => $request->title,
            'slug'     => $uniqueSlug,
            'content'  => $request->input('content'),
            'status'   => $request->has('status') ? (int) $request->status : 1,
        ]);

        return redirect()->route('pages.index')->with('success', 'Page created successfully.');
    }

    /**
     * Update the specified page in storage.
     */
    public function update(Request $request, $page)
    {
        $pageModel = $page instanceof Page ? $page : Page::findOrFail($page);

        $request->validate([
            'title'    => 'required|string|max:255',
            'slug'     => 'nullable|string|max:255',
            'store_id' => 'nullable',
            'content'  => 'nullable|string',
            'status'   => 'nullable',
        ]);

        $storeId = $request->filled('store_id') && $request->store_id !== '' ? (int) $request->store_id : null;
        $slug    = $request->filled('slug') ? Str::slug($request->slug) : Str::slug($request->title);

        if (empty($slug)) {
            $slug = 'page-' . Str::random(6);
        }

        // Ensure unique slug per store (excluding current page)
        $uniqueSlug = $this->generateUniqueSlug($slug, $storeId, $pageModel->id);

        $pageModel->update([
            'store_id' => $storeId,
            'title'    => $request->title,
            'slug'     => $uniqueSlug,
            'content'  => $request->input('content'),
            'status'   => $request->has('status') ? (int) $request->status : 0,
        ]);

        return redirect()->route('pages.index')->with('success', 'Page updated successfully.');
    }

    /**
     * Remove the specified page from storage.
     */
    public function destroy($page)
    {
        $pageModel = $page instanceof Page ? $page : Page::findOrFail($page);
        $pageModel->delete();
        return redirect()->route('pages.index')->with('success', 'Page deleted successfully.');
    }

    /**
     * Toggle active/inactive status via AJAX or POST.
     */
    public function statusToggle(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:pages,id',
        ]);

        $page = Page::findOrFail($request->id);
        $page->status = $page->status == 1 ? 0 : 1;
        $page->save();

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'status'  => $page->status,
                'message' => 'Status updated successfully.',
            ]);
        }

        return redirect()->back()->with('success', 'Status updated successfully.');
    }

    /**
     * Helper to generate unique slug for a given store.
     */
    private function generateUniqueSlug(string $slug, ?int $storeId = null, ?int $excludeId = null): string
    {
        $baseSlug = $slug;
        $counter  = 1;

        while (true) {
            $query = Page::where('slug', $slug);
            if ($storeId !== null) {
                $query->where('store_id', $storeId);
            } else {
                $query->whereNull('store_id');
            }

            if ($excludeId !== null) {
                $query->where('id', '!=', $excludeId);
            }

            if (!$query->exists()) {
                break;
            }

            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}
