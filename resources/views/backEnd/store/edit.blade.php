@extends('backEnd.layouts.master')
@section('title') Edit Store - {{ $data->name }} @endsection

@section('css')
    <link rel="stylesheet" href="{{asset('backEnd/assets/libs/sweetalert2/sweetalert2.min.css')}}">
    <style>
        .section-card {
            border-left: 4px solid var(--primary-color, #6259ca);
            margin-bottom: 1.5rem;
            transition: box-shadow 0.2s ease;
        }
        .section-card .card-header {
            background: rgba(98,89,202,.05);
            font-weight: 600;
            font-size: .95rem;
            letter-spacing: .01em;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            padding: 0.85rem 1.25rem;
        }
        .logo-preview-box {
            width: 100%;
            min-height: 140px;
            border: 2px dashed #cbd5e1;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8fafc;
            overflow: hidden;
            position: relative;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .logo-preview-box:hover {
            border-color: #6259ca;
            background: #f1f5f9;
        }
        .logo-preview-box img {
            max-height: 120px;
            max-width: 100%;
            object-fit: contain;
        }
    </style>
@endsection

@section('body')
    <div class="p-3 card custom-card mt-3 mb-3">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div>
                <div class="text-primary fs-11 fw-semibold text-uppercase">Store Management</div>
                <h1 class="mb-0 fs-5 fw-bold d-flex align-items-center gap-2">
                    <i class="ri-edit-2-line text-primary"></i>
                    <span>Edit Store:</span>
                    <span class="badge {{ $data->color ?? 'bg-primary' }} fs-13">{{ $data->name }}</span>
                </h1>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('store.couriers', $data->id) }}" class="btn btn-sm btn-outline-primary"><i class="ri-truck-line me-1"></i> Couriers</a>
                <a href="{{ route('store.marketplace', $data->id) }}" class="btn btn-sm btn-outline-success"><i class="ri-shopping-bag-3-line me-1"></i> Marketplace</a>
                <a href="{{ route('store.index') }}" class="btn btn-sm btn-light border"><i class="ti ti-chevron-left me-1"></i> Back to List</a>
                <button type="submit" form="store_form" class="btn btn-sm btn-success"><i class="ri-save-line me-1"></i> Update Store</button>
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <div class="fw-semibold mb-1"><i class="ri-error-warning-line me-1"></i> Please correct the following errors:</div>
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <form method="POST" action="{{ route('store.update', $data->id) }}" id="store_form" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="id" value="{{ $data->id }}">
        <input type="hidden" name="old_logo" value="{{ $data->logo }}">
        <input type="hidden" name="old_favicon" value="{{ $data->favicon }}">

        <div class="row g-3">
            {{-- Left Column --}}
            <div class="col-xl-7 col-lg-7">
                {{-- Basic Store Information Card --}}
                <div class="card custom-card section-card">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <span class="d-flex align-items-center"><i class="ri-information-line me-2 text-primary"></i>Basic Store Information</span>
                        <span class="badge bg-primary-transparent fs-11">Store ID: #{{ $data->id }}</span>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-7">
                                <label for="name" class="form-label fw-semibold">Store Name <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ri-store-line"></i></span>
                                    <input type="text" class="form-control @error('name') is-invalid @enderror" name="name" id="name" placeholder="Store Name" value="{{ old('name', $data->name) }}" required>
                                </div>
                                @error('name')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-5">
                                <label for="type" class="form-label fw-semibold">Store Type <span class="text-danger">*</span></label>
                                <select class="form-select @error('type') is-invalid @enderror" name="type" id="type" required>
                                    <option value="">-- Select Type --</option>
                                    @foreach ($storeTypes as $storeType)
                                        <option value="{{ $storeType->id }}" {{ old('type', $data->type) == $storeType->id ? 'selected' : '' }}>{{ $storeType->name }}</option>
                                    @endforeach
                                </select>
                                @error('type')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="base_url" class="form-label fw-semibold">Base URL <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ri-global-line"></i></span>
                                    <input type="text" class="form-control @error('base_url') is-invalid @enderror" name="base_url" id="base_url" placeholder="https://example.com" value="{{ old('base_url', $data->base_url) }}" required>
                                </div>
                                <small class="text-muted">Website domain or storefront base URL</small>
                            </div>

                            <div class="col-md-6">
                                <label for="invoice_prefix" class="form-label fw-semibold">Invoice Prefix <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ri-file-text-line"></i></span>
                                    <input type="text" class="form-control @error('invoice_prefix') is-invalid @enderror" name="invoice_prefix" id="invoice_prefix" placeholder="e.g. INV-, ORD-" value="{{ old('invoice_prefix', $data->invoice_prefix) }}" required>
                                </div>
                                <small class="text-muted">Prefix used for order/invoice serials</small>
                            </div>

                            <div class="col-md-4">
                                <label for="currency_sign" class="form-label fw-semibold">Currency Sign</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ri-money-dollar-circle-line"></i></span>
                                    <input type="text" class="form-control" name="currency_sign" id="currency_sign" placeholder="৳" value="{{ old('currency_sign', $data->currency_sign ?? '৳') }}">
                                </div>
                                <small class="text-muted">e.g. ৳, $, €, ₨</small>
                            </div>

                            <div class="col-md-4">
                                <label for="color" class="form-label fw-semibold">Badge Color <span class="text-danger">*</span></label>
                                <select class="form-select @error('color') is-invalid @enderror" name="color" id="color" required>
                                    <option value="">-- Select Color --</option>
                                    <option value="bg-primary" {{ old('color', $data->color) == 'bg-primary' ? 'selected' : '' }}>Purple (Primary)</option>
                                    <option value="bg-info" {{ old('color', $data->color) == 'bg-info' ? 'selected' : '' }}>Blue (Info)</option>
                                    <option value="bg-success" {{ old('color', $data->color) == 'bg-success' ? 'selected' : '' }}>Green (Success)</option>
                                    <option value="bg-warning" {{ old('color', $data->color) == 'bg-warning' ? 'selected' : '' }}>Yellow (Warning)</option>
                                    <option value="bg-danger" {{ old('color', $data->color) == 'bg-danger' ? 'selected' : '' }}>Red (Danger)</option>
                                    <option value="bg-dark" {{ old('color', $data->color) == 'bg-dark' ? 'selected' : '' }}>Black (Dark)</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label for="status" class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                                <select class="form-select" name="status" id="status" required>
                                    <option value="1" {{ old('status', $data->status) == 1 ? 'selected' : '' }}>Active</option>
                                    <option value="0" {{ old('status', $data->status) == 0 ? 'selected' : '' }}>Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Announcements & Content Card --}}
                <div class="card custom-card section-card">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <span class="d-flex align-items-center"><i class="ri-notification-3-line me-2 text-primary"></i>Storefront Notice & Announcements</span>
                        <span class="badge bg-info-transparent fs-11">Display Content</span>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="marquee_text" class="form-label fw-semibold">Marquee Notice Text</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ri-broadcast-line"></i></span>
                                    <textarea class="form-control" name="marquee_text" id="marquee_text" rows="2" placeholder="e.g. Welcome to our store! Enjoy nationwide express shipping & special discounts on all orders.">{{ old('marquee_text', $data->marquee_text) }}</textarea>
                                </div>
                                <small class="text-muted">Scrolling announcement banner shown at top of website</small>
                            </div>

                            <div class="col-12">
                                <label for="copyright_text" class="form-label fw-semibold">Copyright / Footer Text</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ri-copyright-line"></i></span>
                                    <textarea class="form-control" name="copyright_text" id="copyright_text" rows="2" placeholder="e.g. © 2026 All Rights Reserved. Designed & Developed for our brand.">{{ old('copyright_text', $data->copyright_text) }}</textarea>
                                </div>
                                <small class="text-muted">Displayed in website footer bottom area</small>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Social Media Links Card --}}
                <div class="card custom-card section-card">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <span class="d-flex align-items-center"><i class="ri-share-line me-2 text-primary"></i>Social Media Links</span>
                        <span class="badge bg-warning-transparent fs-11">Platforms</span>
                    </div>
                    <div class="card-body">
                        @php
                            $socialLinks = old('social_links', is_array($data->social_links) ? $data->social_links : []);
                        @endphp
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="social_facebook" class="form-label fw-semibold">
                                    <i class="ri-facebook-circle-fill text-primary me-1"></i>Facebook
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text text-primary"><i class="ri-facebook-line"></i></span>
                                    <input type="url" class="form-control" name="social_links[facebook]" id="social_facebook"
                                        placeholder="https://facebook.com/yourpage"
                                        value="{{ $socialLinks['facebook'] ?? '' }}">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="social_instagram" class="form-label fw-semibold">
                                    <i class="ri-instagram-line me-1" style="color:#e1306c"></i>Instagram
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text" style="color:#e1306c"><i class="ri-instagram-line"></i></span>
                                    <input type="url" class="form-control" name="social_links[instagram]" id="social_instagram"
                                        placeholder="https://instagram.com/yourprofile"
                                        value="{{ $socialLinks['instagram'] ?? '' }}">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="social_youtube" class="form-label fw-semibold">
                                    <i class="ri-youtube-line me-1 text-danger"></i>YouTube
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text text-danger"><i class="ri-youtube-line"></i></span>
                                    <input type="url" class="form-control" name="social_links[youtube]" id="social_youtube"
                                        placeholder="https://youtube.com/@yourchannel"
                                        value="{{ $socialLinks['youtube'] ?? '' }}">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="social_tiktok" class="form-label fw-semibold">
                                    <i class="ri-tiktok-line me-1"></i>TikTok
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ri-tiktok-line"></i></span>
                                    <input type="url" class="form-control" name="social_links[tiktok]" id="social_tiktok"
                                        placeholder="https://tiktok.com/@yourprofile"
                                        value="{{ $socialLinks['tiktok'] ?? '' }}">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="social_twitter" class="form-label fw-semibold">
                                    <i class="ri-twitter-x-line me-1"></i>Twitter / X
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ri-twitter-x-line"></i></span>
                                    <input type="url" class="form-control" name="social_links[twitter]" id="social_twitter"
                                        placeholder="https://x.com/yourhandle"
                                        value="{{ $socialLinks['twitter'] ?? '' }}">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="social_linkedin" class="form-label fw-semibold">
                                    <i class="ri-linkedin-box-line me-1" style="color:#0077b5"></i>LinkedIn
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text" style="color:#0077b5"><i class="ri-linkedin-box-line"></i></span>
                                    <input type="url" class="form-control" name="social_links[linkedin]" id="social_linkedin"
                                        placeholder="https://linkedin.com/in/yourprofile"
                                        value="{{ $socialLinks['linkedin'] ?? '' }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column --}}
            <div class="col-xl-5 col-lg-5">
                {{-- Store Branding & Logo Card --}}
                <div class="card custom-card section-card">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <span class="d-flex align-items-center"><i class="ri-image-line me-2 text-primary"></i>Store Branding</span>
                        <span class="badge bg-secondary-transparent fs-11">Branding</span>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Store Logo</label>
                            <div class="logo-preview-box mb-2" onclick="document.getElementById('logo_input').click()">
                                @if(!empty($data->logo))
                                    <img id="logo_preview" src="{{ asset($data->logo) }}" alt="Logo Preview">
                                    <div id="preview_placeholder" class="text-center p-3 d-none">
                                        <i class="ri-upload-cloud-2-line fs-32 text-muted"></i>
                                        <div class="fs-12 text-muted mt-1">Click or drag image here to change logo</div>
                                    </div>
                                @else
                                    <div id="preview_placeholder" class="text-center p-3">
                                        <i class="ri-upload-cloud-2-line fs-32 text-muted"></i>
                                        <div class="fs-12 text-muted mt-1">Click or drag image here to upload logo</div>
                                    </div>
                                    <img id="logo_preview" src="#" alt="Logo Preview" class="d-none">
                                @endif
                            </div>
                            <input type="file" class="form-control" name="logo" id="logo_input" accept="image/*">
                            <small class="text-muted">Leave empty to keep existing logo. Recommended format: PNG/SVG</small>
                        </div>

                        <div class="mb-0">
                            <label class="form-label fw-semibold">Store Favicon</label>
                            <div class="logo-preview-box mb-2" style="min-height: 90px;" onclick="document.getElementById('favicon_input').click()">
                                @if(!empty($data->favicon))
                                    <img id="favicon_preview" src="{{ asset($data->favicon) }}" alt="Favicon Preview" style="max-height: 60px;">
                                    <div id="favicon_placeholder" class="text-center p-2 d-none">
                                        <i class="ri-image-circle-line fs-28 text-muted"></i>
                                        <div class="fs-12 text-muted mt-1">Click or drag image here to change favicon</div>
                                    </div>
                                @else
                                    <div id="favicon_placeholder" class="text-center p-2">
                                        <i class="ri-image-circle-line fs-28 text-muted"></i>
                                        <div class="fs-12 text-muted mt-1">Click or drag image here to upload favicon</div>
                                    </div>
                                    <img id="favicon_preview" src="#" alt="Favicon Preview" class="d-none" style="max-height: 60px;">
                                @endif
                            </div>
                            <input type="file" class="form-control" name="favicon" id="favicon_input" accept="image/*,.ico">
                            <small class="text-muted">Leave empty to keep existing favicon. Recommended: PNG/ICO</small>
                        </div>
                    </div>
                </div>

                {{-- Contact & Social Channels Card --}}
                <div class="card custom-card section-card">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <span class="d-flex align-items-center"><i class="ri-contacts-book-line me-2 text-primary"></i>Contact & Social Details</span>
                        <span class="badge bg-success-transparent fs-11">Communication</span>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="contact_person" class="form-label fw-semibold">Contact Person</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ri-user-line"></i></span>
                                    <input type="text" class="form-control" name="contact_person" id="contact_person" placeholder="Manager / Store Owner name" value="{{ old('contact_person', $data->contact_person) }}">
                                </div>
                            </div>

                            <div class="col-12">
                                <label for="phone" class="form-label fw-semibold">Primary Phone</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ri-phone-line"></i></span>
                                    <input type="text" class="form-control" name="phone" id="phone" placeholder="e.g. +880 1700 000000" value="{{ old('phone', $data->phone) }}">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="phone2" class="form-label fw-semibold">Phone 2 (Secondary)</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ri-phone-line"></i></span>
                                    <input type="text" class="form-control" name="phone2" id="phone2" placeholder="Secondary phone" value="{{ old('phone2', $data->phone2) }}">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="phone3" class="form-label fw-semibold">Phone 3 (Alternative)</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ri-phone-line"></i></span>
                                    <input type="text" class="form-control" name="phone3" id="phone3" placeholder="Alternative phone" value="{{ old('phone3', $data->phone3) }}">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="whatsapp" class="form-label fw-semibold">WhatsApp Number</label>
                                <div class="input-group">
                                    <span class="input-group-text text-success"><i class="ri-whatsapp-line"></i></span>
                                    <input type="text" class="form-control" name="whatsapp" id="whatsapp" placeholder="e.g. 01700000000" value="{{ old('whatsapp', $data->whatsapp) }}">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="messanger" class="form-label fw-semibold">Messenger Link / User</label>
                                <div class="input-group">
                                    <span class="input-group-text text-primary"><i class="ri-messenger-line"></i></span>
                                    <input type="text" class="form-control" name="messanger" id="messanger" placeholder="m.me/yourpage" value="{{ old('messanger', $data->messanger) }}">
                                </div>
                            </div>

                            <div class="col-12">
                                <label for="address" class="form-label fw-semibold">Store Address</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ri-map-pin-line"></i></span>
                                    <textarea class="form-control" name="address" id="address" rows="2" placeholder="Physical shop / warehouse address">{{ old('address', $data->address) }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        {{-- Sticky Form Action Footer --}}
        <div class="card custom-card mt-3">
            <div class="card-body d-flex align-items-center justify-content-between flex-wrap gap-2 py-3">
                <a href="{{ route('store.index') }}" class="btn btn-light border"><i class="ti ti-chevron-left me-1"></i> Cancel & Return</a>
                <div class="d-flex gap-2">
                    <button type="reset" class="btn btn-outline-secondary"><i class="ri-refresh-line me-1"></i> Reset</button>
                    <button type="submit" class="btn btn-success px-4"><i class="ri-save-line me-1"></i> Update Store</button>
                </div>
            </div>
        </div>
    </form>
@endsection

@section('js')
    <script src="{{asset('backEnd/assets/libs/sweetalert2/sweetalert2.min.js')}}"></script>
    <script>
        document.getElementById('logo_input').addEventListener('change', function (e) {
            const file = e.target.files[0];
            const preview = document.getElementById('logo_preview');
            const placeholder = document.getElementById('preview_placeholder');

            if (file) {
                const reader = new FileReader();
                reader.onload = function (event) {
                    preview.src = event.target.result;
                    preview.classList.remove('d-none');
                    if (placeholder) {
                        placeholder.classList.add('d-none');
                    }
                };
                reader.readAsDataURL(file);
            }
        });

        document.getElementById('favicon_input').addEventListener('change', function (e) {
            const file = e.target.files[0];
            const preview = document.getElementById('favicon_preview');
            const placeholder = document.getElementById('favicon_placeholder');

            if (file) {
                const reader = new FileReader();
                reader.onload = function (event) {
                    preview.src = event.target.result;
                    preview.classList.remove('d-none');
                    if (placeholder) {
                        placeholder.classList.add('d-none');
                    }
                };
                reader.readAsDataURL(file);
            }
        });
    </script>
@endsection
