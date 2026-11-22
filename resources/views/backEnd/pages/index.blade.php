@extends('backEnd.layouts.master')
@section('title', 'Manage Pages')

@section('css')
    <link href="{{ asset('backEnd/assets/libs/summernote/summernote-lite.min.css') }}" rel="stylesheet"/>
    <link rel="stylesheet" href="{{ asset('backEnd/assets/libs/sweetalert2/sweetalert2.min.css') }}">
    <style>
        .note-editor.note-frame {
            border: 1px solid #e2e8f0;
            border-radius: 6px;
        }
        .note-toolbar {
            background-color: #f8fafc;
            border-bottom: 1px solid #e2e8f0 !important;
        }
        .page-slug-preview {
            font-size: 0.8rem;
            color: #64748b;
        }
        .note-modal {
            z-index: 1060 !important;
        }
    </style>
@endsection

@section('body')
    <!-- Page Header -->
    <div class="d-md-flex d-block align-items-center justify-content-between mt-4 page-header-breadcrumb">
        <div>
            <h1 class="page-title fw-semibold fs-18 mb-0">Manage Pages</h1>
            <span class="text-muted fs-12">Create, edit, and organize custom pages for your stores</span>
        </div>
        <div class="ms-md-1 ms-0 mt-md-0 mt-2">
            <button type="button" class="btn btn-primary btn-wave waves-effect waves-light" data-bs-toggle="modal" data-bs-target="#createPageModal">
                <i class="ri-add-line me-1 fw-semibold align-middle"></i> Create Page
            </button>
        </div>
    </div>

    <!-- Filter & Content Card -->
    <div class="row">
        <div class="col-xl-12">
            <div class="card custom-card">
                <div class="card-header justify-content-between">
                    <div class="card-title">All Pages</div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-primary-transparent fs-12">{{ $pages->total() }} Total</span>
                    </div>
                </div>

                {{-- Search & Filter Toolbar --}}
                <div class="card-body border-bottom p-3">
                    <form method="GET" action="{{ route('pages.index') }}" class="row g-2 align-items-center">
                        <div class="col-md-4 col-12">
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="ri-search-line"></i></span>
                                <input type="text" name="search" class="form-control form-control-sm"
                                       placeholder="Search by title or slug..." value="{{ request('search') }}">
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <select name="store_id" class="form-select form-select-sm">
                                <option value="">All Stores</option>
                                <option value="global" {{ request('store_id') === 'global' ? 'selected' : '' }}>Global / All Stores</option>
                                @foreach($stores as $store)
                                    <option value="{{ $store->id }}" {{ request('store_id') == $store->id ? 'selected' : '' }}>
                                        {{ $store->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2 col-6">
                            <select name="status" class="form-select form-select-sm">
                                <option value="">All Status</option>
                                <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Active</option>
                                <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Inactive</option>
                            </select>
                        </div>
                        <div class="col-md-3 col-12 d-flex gap-1">
                            <button type="submit" class="btn btn-sm btn-primary flex-fill">
                                <i class="ri-filter-line me-1"></i> Filter
                            </button>
                            @if(request()->hasAny(['search', 'store_id', 'status']))
                                <a href="{{ route('pages.index') }}" class="btn btn-sm btn-light border" title="Reset Filters">
                                    <i class="ri-refresh-line"></i>
                                </a>
                            @endif
                        </div>
                    </form>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 text-nowrap">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 50px;">#</th>
                                    <th>Title</th>
                                    <th>Slug</th>
                                    <th>Store</th>
                                    <th>Status</th>
                                    <th>Last Updated</th>
                                    <th class="text-center" style="width: 130px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($pages as $key => $page)
                                <tr>
                                    <td>{{ $pages->firstItem() + $key }}</td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $page->title }}</div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-muted border font-monospace">{{ $page->slug }}</span>
                                    </td>
                                    <td>
                                        @if($page->store)
                                            <span class="badge bg-info-transparent">{{ $page->store->name }}</span>
                                        @else
                                            <span class="badge bg-secondary-transparent"><i class="ri-global-line me-1"></i> Global (All Stores)</span>
                                        @endif
                                    </td>
                                    <td>
                                        <form action="{{ route('pages.status.toggle') }}" method="POST" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="id" value="{{ $page->id }}">
                                            <button type="submit" class="btn btn-sm border-0 p-0" title="Click to toggle status">
                                                @if($page->status == 1)
                                                    <span class="badge bg-success-transparent cursor-pointer">
                                                        <i class="ri-checkbox-circle-line me-1"></i> Active
                                                    </span>
                                                @else
                                                    <span class="badge bg-danger-transparent cursor-pointer">
                                                        <i class="ri-close-circle-line me-1"></i> Inactive
                                                    </span>
                                                @endif
                                            </button>
                                        </form>
                                    </td>
                                    <td>
                                        <small class="text-muted">{{ $page->updated_at ? $page->updated_at->format('d M, Y h:i A') : 'N/A' }}</small>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-list">
                                            {{-- Hidden storage for raw HTML page content --}}
                                            <div id="page-content-data-{{ $page->id }}" class="d-none">{!! $page->content !!}</div>

                                            <button type="button"
                                                    class="btn btn-icon btn-sm btn-info-transparent btn-wave editPageBtn"
                                                    data-id="{{ $page->id }}"
                                                    data-title="{{ $page->title }}"
                                                    data-slug="{{ $page->slug }}"
                                                    data-store_id="{{ $page->store_id ?? '' }}"
                                                    data-status="{{ $page->status }}"
                                                    data-update_url="{{ route('pages.update', $page->id) }}"
                                                    title="Edit Page">
                                                <i class="ri-edit-line"></i>
                                            </button>
                                            <form action="{{ route('pages.destroy', $page->id) }}" method="POST" class="d-inline deleteForm">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button" class="btn btn-icon btn-sm btn-danger-transparent btn-wave deleteBtn" title="Delete Page">
                                                    <i class="ri-delete-bin-line"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">
                                        <i class="ri-file-text-line fs-3 d-block mb-1"></i>
                                        No pages found. Click <strong>"Create Page"</strong> to add your first page.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if($pages->hasPages())
                <div class="card-footer d-flex justify-content-end">
                    {{ $pages->links() }}
                </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Create Page Modal -->
    <div class="modal fade" id="createPageModal" tabindex="-1" aria-labelledby="createPageModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <form action="{{ route('pages.store') }}" method="POST" id="createPageForm">
                    @csrf
                    <div class="modal-header">
                        <h6 class="modal-title fw-bold" id="createPageModalLabel">
                            <i class="ri-file-add-line text-primary me-1"></i> Create New Page
                        </h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label for="create_title" class="form-label fw-semibold">Page Title <span class="text-danger">*</span></label>
                                <input type="text" name="title" id="create_title" class="form-control" placeholder="e.g. Terms and Conditions, Privacy Policy" required>
                            </div>

                            <div class="col-md-4">
                                <label for="create_store_id" class="form-label fw-semibold">Target Store</label>
                                <select name="store_id" id="create_store_id" class="form-select">
                                    <option value="">Global (All Stores)</option>
                                    @foreach($stores as $store)
                                        <option value="{{ $store->id }}">{{ $store->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12">
                                <label for="create_slug" class="form-label fw-semibold">Slug / URL Key</label>
                                <input type="text" name="slug" id="create_slug" class="form-control" placeholder="e.g. privacy-policy (auto-generated if empty)">
                                <small class="text-muted page-slug-preview">API endpoint: <code>/api/v1/app/page/{store_id}/<span class="preview-slug">page-slug</span></code></small>
                            </div>

                            <div class="col-12">
                                <label for="create_content" class="form-label fw-semibold">Page Content (Rich Text)</label>
                                <textarea name="content" id="create_content" class="summernote form-control"></textarea>
                            </div>

                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="status" id="create_status" value="1" checked>
                                    <label class="form-check-label fw-semibold" for="create_status">Active / Publish</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary"><i class="ri-save-line me-1"></i> Save Page</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Page Modal -->
    <div class="modal fade" id="editPageModal" tabindex="-1" aria-labelledby="editPageModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <form action="" method="POST" id="editPageForm">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h6 class="modal-title fw-bold" id="editPageModalLabel">
                            <i class="ri-edit-line text-info me-1"></i> Edit Page
                        </h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label for="edit_title" class="form-label fw-semibold">Page Title <span class="text-danger">*</span></label>
                                <input type="text" name="title" id="edit_title" class="form-control" required>
                            </div>

                            <div class="col-md-4">
                                <label for="edit_store_id" class="form-label fw-semibold">Target Store</label>
                                <select name="store_id" id="edit_store_id" class="form-select">
                                    <option value="">Global (All Stores)</option>
                                    @foreach($stores as $store)
                                        <option value="{{ $store->id }}">{{ $store->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12">
                                <label for="edit_slug" class="form-label fw-semibold">Slug / URL Key <span class="text-danger">*</span></label>
                                <input type="text" name="slug" id="edit_slug" class="form-control" required>
                            </div>

                            <div class="col-12">
                                <label for="edit_content" class="form-label fw-semibold">Page Content (Rich Text)</label>
                                <textarea name="content" id="edit_content" class="summernote form-control"></textarea>
                            </div>

                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="status" id="edit_status" value="1">
                                    <label class="form-check-label fw-semibold" for="edit_status">Active / Publish</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-info text-white"><i class="ri-save-line me-1"></i> Update Page</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script src="{{ asset('backEnd/assets/libs/summernote/summernote-lite.min.js') }}"></script>
    <script src="{{ asset('backEnd/assets/libs/sweetalert2/sweetalert2.min.js') }}"></script>

    <script>
        $(document).ready(function () {
            // Helper to slugify string
            function stringToSlug(str) {
                return str
                    .toLowerCase()
                    .trim()
                    .replace(/[^\w\s-]/g, '')
                    .replace(/[\s_-]+/g, '-')
                    .replace(/^-+|-+$/g, '');
            }

            var summernoteConfig = {
                placeholder: 'Write page content here...',
                tabsize: 2,
                height: 250,
                toolbar: [
                    ['style', ['style']],
                    ['font', ['bold', 'underline', 'clear', 'italic']],
                    ['color', ['color']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ['table', ['table']],
                    ['insert', ['link', 'picture', 'video']],
                    ['view', ['fullscreen', 'codeview', 'help']]
                ]
            };

            // Initialize Summernote for Create Modal
            $('#create_content').summernote(summernoteConfig);

            // Initialize Summernote for Edit Modal
            $('#edit_content').summernote(summernoteConfig);

            // Auto slug generation on Create Title input
            $('#create_title').on('keyup input', function () {
                var title = $(this).val();
                var slug = stringToSlug(title);
                $('#create_slug').val(slug);
                $('.preview-slug').text(slug || 'page-slug');
            });

            $('#create_slug').on('keyup input', function () {
                var slug = $(this).val();
                $('.preview-slug').text(slug || 'page-slug');
            });

            // Handle Edit Modal trigger
            $(document).on('click', '.editPageBtn', function () {
                var button    = $(this);
                var id        = button.data('id');
                var title     = button.data('title');
                var slug      = button.data('slug');
                var storeId   = button.data('store_id');
                var status    = button.data('status');
                var updateUrl = button.data('update_url');

                // Read raw HTML from safe container
                var content   = $('#page-content-data-' + id).html() || '';

                $('#editPageForm').attr('action', updateUrl);
                $('#edit_title').val(title);
                $('#edit_slug').val(slug);
                $('#edit_store_id').val(storeId !== undefined && storeId !== null && storeId !== '' ? storeId : '');
                $('#edit_status').prop('checked', parseInt(status) === 1);

                // Load content safely into Summernote editor
                $('#edit_content').summernote('code', content);

                // Show modal
                $('#editPageModal').modal('show');
            });

            // Reset Create Modal on close
            $('#createPageModal').on('hidden.bs.modal', function () {
                $('#createPageForm')[0].reset();
                $('#create_content').summernote('reset');
                $('.preview-slug').text('page-slug');
            });

            // SweetAlert Delete Confirmation
            $(document).on('click', '.deleteBtn', function (e) {
                e.preventDefault();
                var form = $(this).closest('form');

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Are you sure?',
                        text: "This page will be deleted permanently!",
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        cancelButtonColor: '#3085d6',
                        confirmButtonText: 'Yes, delete it!'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                } else {
                    if (confirm('Are you sure you want to delete this page?')) {
                        form.submit();
                    }
                }
            });
        });
    </script>
@endsection
