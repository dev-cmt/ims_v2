<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\ReviewRating;
use Illuminate\Support\Facades\File;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $query = ReviewRating::with('get_product')->latest();

        // Search Filter (Customer Name, Email, or Comment)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('review', 'like', "%{$search}%");
            });
        }

        // Rating Filter
        if ($request->filled('rating')) {
            $query->where('rating', $request->rating);
        }

        // Status Filter (0 or 1)
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Media Filter (With Photos / Without Photos)
        if ($request->filled('has_photo')) {
            if ($request->has_photo == '1') {
                $query->whereNotNull('image')->where('image', '!=', '')->where('image', '!=', '[]');
            } elseif ($request->has_photo == '0') {
                $query->where(function ($q) {
                    $q->whereNull('image')->orWhere('image', '')->orWhere('image', '[]');
                });
            }
        }

        $review_ratings = $query->paginate(25)->withQueryString();

        return view('backEnd.review.index', compact('review_ratings'));
    }

    public function delete($id)
    {
        $review = ReviewRating::findOrFail($id);
        $images = is_string($review->image) ? json_decode($review->image, true) : $review->image;
        if (is_array($images)) {
            foreach ($images as $path) {
                File::delete(public_path($path));
            }
        }
        $review->delete();
        return back()->with('success', 'Review Deleted Successfully');
    }

    public function status($id, $status)
    {
        ReviewRating::find($id)->update([
            'status' => $status
        ]);
        return back()->with('success', 'Status Updated Successfully');
    }
}
