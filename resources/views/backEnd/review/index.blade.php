@extends('backEnd.layouts.master')
@section('title') Reviews & Ratings @endsection

@section('body')
@php
    $reviewCount = $review_ratings->total();
    $activeCount = $review_ratings->getCollection()->where('status', 1)->count();
    $photoCount = $review_ratings->getCollection()->filter(fn ($review) => !empty($review->image) && $review->image !== '[]')->count();
    $averageRating = $review_ratings->getCollection()->avg('rating');
@endphp

<div class="container-fluid py-3">
    
    {{-- Header Section --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-3">
        <div>
            <span class="text-primary text-uppercase fw-bold text-xs tracking-wider d-inline-flex align-items-center gap-1 small">
                <i class="ri-chat-3-line"></i> Customer Feedback
            </span>
            <h2 class="fw-bold text-dark mb-1 fs-3">Reviews & Ratings</h2>
            <p class="text-muted small mb-0">Manage and monitor customer feedback and ratings across your store.</p>
        </div>
        <div>
            <span class="badge bg-light text-secondary border px-3 py-2 rounded-pill fw-normal small d-inline-flex align-items-center">
                <span class="bg-success rounded-circle d-inline-block me-2" style="width: 8px; height: 8px;"></span>
                Live catalogue feedback
            </span>
        </div>
    </div>

    {{-- Stats Cards Grid --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border rounded-3 shadow-sm h-100 p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; font-size: 20px;">
                        <i class="ri-question-answer-line"></i>
                    </div>
                    <div>
                        <span class="text-muted small d-block">Total Reviews</span>
                        <h4 class="fw-bold mb-0">{{ number_format($reviewCount) }}</h4>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border rounded-3 shadow-sm h-100 p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; font-size: 20px;">
                        <i class="ri-checkbox-circle-line"></i>
                    </div>
                    <div>
                        <span class="text-muted small d-block">Published</span>
                        <h4 class="fw-bold mb-0">{{ number_format($activeCount) }}</h4>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border rounded-3 shadow-sm h-100 p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; font-size: 20px;">
                        <i class="ri-star-fill"></i>
                    </div>
                    <div>
                        <span class="text-muted small d-block">Average Rating</span>
                        <h4 class="fw-bold mb-0">
                            {{ $averageRating ? number_format($averageRating, 1) : '0.0' }} 
                            <small class="text-muted fs-6 fw-normal">/ 5</small>
                        </h4>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border rounded-3 shadow-sm h-100 p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-info bg-opacity-10 text-info d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; font-size: 20px;">
                        <i class="ri-image-line"></i>
                    </div>
                    <div>
                        <span class="text-muted small d-block">With Photos</span>
                        <h4 class="fw-bold mb-0">{{ number_format($photoCount) }}</h4>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Panel Main Container --}}
    <div class="card border rounded-3 shadow-sm overflow-hidden">
        
        {{-- Filter Bar --}}
        <div class="card-header bg-light border-bottom p-3">
            <form action="{{ route('review.ratings.index') }}" method="GET">
                <div class="row g-2 align-items-center">
                    <div class="col-12 col-lg-4">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0 text-muted"><i class="ri-search-line"></i></span>
                            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search customer, email, or comment..." class="form-control form-control-sm border-start-0 ps-0">
                        </div>
                    </div>

                    <div class="col-6 col-md-3 col-lg-2">
                        <select name="rating" class="form-select form-select-sm">
                            <option value="">All Ratings</option>
                            @for($r = 5; $r >= 1; $r--)
                                <option value="{{ $r }}" {{ request('rating') == $r ? 'selected' : '' }}>{{ $r }} Stars</option>
                            @endfor
                        </select>
                    </div>

                    <div class="col-6 col-md-3 col-lg-2">
                        <select name="status" class="form-select form-select-sm">
                            <option value="">All Status</option>
                            <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Published</option>
                            <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Hidden</option>
                        </select>
                    </div>

                    <div class="col-6 col-md-3 col-lg-2">
                        <select name="has_photo" class="form-select form-select-sm">
                            <option value="">All Media</option>
                            <option value="1" {{ request('has_photo') === '1' ? 'selected' : '' }}>With Photos</option>
                            <option value="0" {{ request('has_photo') === '0' ? 'selected' : '' }}>No Photos</option>
                        </select>
                    </div>

                    <div class="col-6 col-md-3 col-lg-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100 d-inline-flex align-items-center justify-content-center gap-1">
                            <i class="ri-filter-3-line"></i> Filter
                        </button>
                        @if(request()->hasAny(['search', 'rating', 'status', 'has_photo']))
                            <a href="{{ route('review.ratings.index') }}" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center justify-content-center" title="Reset Filters">
                                <i class="ri-refresh-line"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </form>
        </div>

        {{-- Table Section --}}
        <div class="table-responsive">
            <table class="table text-nowrap table-hover border table-bordered">
                <thead>
                    <tr>
                        <th class="ps-3" style="width: 220px;">Product</th>
                        <th style="width: 200px;">Customer</th>
                        <th style="width: 140px;">Rating</th>
                        <th>Comment</th>
                        <th style="width: 120px;">Photos</th>
                        <th style="width: 120px;">Status</th>
                        <th class="text-end pe-3" style="width: 100px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($review_ratings as $item)
                        <tr>
                            <td class="ps-3">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-2 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center flex-shrink-0" style="width: 32px; height: 32px;">
                                        <i class="bx bx-package"></i>
                                    </div>
                                    <span class="fw-semibold text-dark text-truncate small" style="max-width: 170px;" title="{{ $item->get_product->name ?? '' }}">
                                        {{ $item->get_product->name ?? 'Product Unavailable' }}
                                    </span>
                                </div>
                            </td>
                            <td>
                                <div class="lh-sm">
                                    <strong class="d-block text-dark small">{{ $item->name ?: 'Anonymous' }}</strong>
                                    @if($item->email)
                                        <small class="text-muted d-block text-truncate" style="max-width: 180px;">{{ $item->email }}</small>
                                    @endif
                                    <small class="text-secondary d-flex align-items-center gap-1 mt-1" style="font-size: 11px;">
                                        <i class="ri-time-line"></i> {{ date('d M Y, h:i A', strtotime($item->created_at)) }}
                                    </small>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-1">
                                    <div class="text-warning small">
                                        @for($s = 1; $s <= 5; $s++)
                                            <i class="{{ $item->rating >= $s ? 'ri-star-fill' : 'ri-star-line' }}"></i>
                                        @endfor
                                    </div>
                                    <small class="fw-bold text-secondary ms-1">{{ number_format($item->rating, 1) }}</small>
                                </div>
                            </td>
                            <td>
                                <p class="text-secondary small mb-0 lh-base text-break" style="max-width: 300px;">
                                    {{ $item->summary ?: 'No written comment' }}
                                </p>
                            </td>
                            <td>
                                @if($item->image)
                                    @php
                                        $decodedImages = json_decode($item->image, true);
                                        $images = is_array($decodedImages) ? $decodedImages : [$item->image];
                                    @endphp
                                    <div class="d-flex gap-1 flex-wrap">
                                        @foreach($images as $img)
                                            <img src="{{ asset($img) }}" class="review-img rounded border img-thumbnail p-0 cursor-pointer" alt="Review Photo" loading="lazy" style="width: 36px; height: 36px; object-fit: cover;">
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-muted small">None</span>
                                @endif
                            </td>
                            <td>
                                @if($item->status == 1)
                                    <a onclick="return confirm('Deactivate this review?')" href="{{ route('review.ratings.status', [$item->id, 0]) }}" class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-20 rounded-pill px-2 py-1 text-decoration-none d-inline-flex align-items-center gap-1 small">
                                        <span class="bg-success rounded-circle" style="width: 6px; height: 6px;"></span> Published
                                    </a>
                                @else
                                    <a onclick="return confirm('Activate this review?')" href="{{ route('review.ratings.status', [$item->id, 1]) }}" class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-20 rounded-pill px-2 py-1 text-decoration-none d-inline-flex align-items-center gap-1 small">
                                        <span class="bg-secondary rounded-circle" style="width: 6px; height: 6px;"></span> Hidden
                                    </a>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                <a href="{{ route('review.ratings.delete', $item->id) }}" onclick="return confirm('Permanently delete this review?')" class="btn btn-link text-danger p-0 text-decoration-none small d-inline-flex align-items-center gap-1" title="Delete Review">
                                    <i class="ri-delete-bin-line fs-6"></i> Delete
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="ri-chat-delete-line fs-1 text-secondary opacity-50 d-block mb-2"></i>
                                <h6 class="fw-bold mb-1">No reviews found</h6>
                                <small>Try adjusting your filters or search criteria.</small>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(method_exists($review_ratings, 'links'))
            <div class="card-footer bg-white border-top p-3">
                <div class="d-flex justify-content-end">{{ $review_ratings->links() }}</div>
            </div>
        @endif
    </div>
</div>
@endsection

@section('js')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    $(document).on('click', '.review-img', function () {
        Swal.fire({
            imageUrl: $(this).attr('src'),
            imageAlt: 'Review Photo Preview',
            showCloseButton: true,
            showConfirmButton: false,
            background: '#ffffff',
            backdrop: 'rgba(0,0,0,0.8)',
            width: 'auto',
            maxWidth: '90%'
        });
    });
</script>
@endsection