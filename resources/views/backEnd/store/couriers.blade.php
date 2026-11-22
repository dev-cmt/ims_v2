@extends('backEnd.layouts.master')
@section('title') Courier Settings - {{ $data->name }} @endsection

@section('css')
    <link rel="stylesheet" href="{{asset('backEnd/assets/libs/sweetalert2/sweetalert2.min.css')}}">
@endsection

@section('body')
    {{-- Page Header --}}
    <div class="p-3 card custom-card mt-3 mb-3">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div>
                <div class="text-primary fs-11 fw-semibold text-uppercase">Store Logistics</div>
                <h1 class="mb-0 fs-5 fw-bold d-flex align-items-center gap-2">
                    <i class="ri-truck-line text-primary"></i>
                    <span>Courier Settings:</span>
                    <span class="badge {{ $data->color ?? 'bg-primary' }} fs-13">{{ $data->name }}</span>
                </h1>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('store.marketplace', $data->id) }}" class="btn btn-sm btn-outline-success"><i class="ri-shopping-bag-3-line me-1"></i> Marketplace</a>
                <a href="{{ route('store.edit', $data->id) }}" class="btn btn-sm btn-outline-info"><i class="ri-edit-2-line me-1"></i> Edit Store</a>
                <a href="{{ route('store.index') }}" class="btn btn-sm btn-light border"><i class="ti ti-chevron-left me-1"></i> Back to Stores</a>
            </div>
        </div>
    </div>

    <div class="row g-3">
        {{-- PATHAO COURIER --}}
        <div class="col-12">
            <div class="card custom-card">
                <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <img src="{{ asset('backEnd/assets/images/pathao.png') }}" alt="Pathao" height="28" class="rounded">
                        <div>
                            <h2 class="mb-0 fs-6 fw-bold">Pathao Courier</h2>
                            <small class="text-muted">Direct merchant API integration for automated parcel dispatch & tracking</small>
                        </div>
                    </div>
                    <div>
                        @if($data->pathao_is_active == 1)
                            <span class="badge bg-success-transparent"><i class="ri-checkbox-circle-line me-1"></i> Active</span>
                        @else
                            <span class="badge bg-danger-transparent"><i class="ri-close-circle-line me-1"></i> Inactive</span>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                        {{-- Credentials Form --}}
                        <div class="col-lg-7">
                            <form action="{{ route('store.pathao.courier.update') }}" method="POST">
                                @csrf
                                <input type="hidden" name="id" value="{{ $data->id }}">

                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" role="switch" value="1"
                                           name="pathao_is_active" id="pathao_is_active" {{ $data->pathao_is_active == 1 ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="pathao_is_active">
                                        Enable Pathao Courier for this store
                                    </label>
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="pathao_store_id" class="form-label fw-semibold">Store ID <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="ri-store-line"></i></span>
                                            <input type="text" class="form-control" name="pathao_store_id" id="pathao_store_id" value="{{ $data->pathao_store_id }}" placeholder="Pathao Store ID" required>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="pathao_client_id" class="form-label fw-semibold">Client ID <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="ri-shield-keyhole-line"></i></span>
                                            <input type="text" class="form-control" name="pathao_client_id" id="pathao_client_id" value="{{ $data->pathao_client_id }}" placeholder="Pathao Client ID" required>
                                        </div>
                                    </div>

                                    <div class="col-12">
                                        <label for="pathao_client_secret" class="form-label fw-semibold">Client Secret <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="ri-key-line"></i></span>
                                            <input type="text" class="form-control" name="pathao_client_secret" id="pathao_client_secret" value="{{ $data->pathao_client_secret }}" placeholder="Pathao Client Secret" required>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="pathao_username" class="form-label fw-semibold">Username / Email <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="ri-user-line"></i></span>
                                            <input type="text" class="form-control" name="pathao_username" id="pathao_username" value="{{ $data->pathao_username }}" placeholder="Merchant username/email" required>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="pathao_password" class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="ri-lock-password-line"></i></span>
                                            <input type="password" class="form-control" name="pathao_password" id="pathao_password" value="{{ $data->pathao_password }}" placeholder="Merchant password" required>
                                        </div>
                                    </div>
                                </div>

                                <div class="mt-4">
                                    <button type="submit" class="btn btn-success"><i class="ri-save-line me-1"></i> Save Pathao Settings</button>
                                </div>
                            </form>
                        </div>

                        {{-- Token Generator Form --}}
                        <div class="col-lg-5">
                            <div class="p-3 bg-light rounded border">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <div class="fw-bold text-dark"><i class="ri-key-2-line me-1 text-primary"></i> OAuth API Tokens</div>
                                    <span class="badge bg-secondary-transparent fs-11">Pathao Auth</span>
                                </div>
                                <p class="text-muted fs-12 mb-3">Auto-generate access and refresh tokens using your Pathao merchant credentials.</p>

                                <form action="{{ route('settings.courier.pathao.generate.tokens') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="id" value="{{ $data->id }}">

                                    <div class="mb-3">
                                        <label for="pathao_access_token" class="form-label fw-semibold">Access Token</label>
                                        <textarea readonly class="form-control bg-white font-monospace fs-12" name="pathao_access_token" id="pathao_access_token" rows="3" placeholder="No access token generated yet">{{ $data->pathao_access_token }}</textarea>
                                    </div>

                                    <div class="mb-3">
                                        <label for="pathao_refresh_token" class="form-label fw-semibold">Refresh Token</label>
                                        <textarea readonly class="form-control bg-white font-monospace fs-12" name="pathao_refresh_token" id="pathao_refresh_token" rows="3" placeholder="No refresh token generated yet">{{ $data->pathao_refresh_token }}</textarea>
                                    </div>

                                    <button type="submit" class="btn btn-info w-100"><i class="ri-refresh-line me-1"></i> Generate / Refresh Tokens</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- STEADFAST COURIER --}}
        <div class="col-12 col-xl-6">
            <div class="card custom-card h-100">
                <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <img src="{{ asset('backEnd/assets/images/steadfast_new.png') }}" alt="SteadFast" height="28" class="rounded">
                        <div>
                            <h2 class="mb-0 fs-6 fw-bold">SteadFast Courier</h2>
                            <small class="text-muted">SteadFast merchant API integration</small>
                        </div>
                    </div>
                    <div>
                        @if($data->is_steadfast_active == 1)
                            <span class="badge bg-success-transparent"><i class="ri-checkbox-circle-line me-1"></i> Active</span>
                        @else
                            <span class="badge bg-danger-transparent"><i class="ri-close-circle-line me-1"></i> Inactive</span>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <form action="{{ route('store.steadfast.courier.update') }}" method="POST">
                        @csrf
                        <input type="hidden" name="id" value="{{ $data->id }}">

                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" role="switch" value="1"
                                   name="is_steadfast_active" id="is_steadfast_active" {{ $data->is_steadfast_active == 1 ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="is_steadfast_active">
                                Enable SteadFast Courier for this store
                            </label>
                        </div>

                        <div class="mb-3">
                            <label for="steadfast_api_key" class="form-label fw-semibold">API Key <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="ri-key-line"></i></span>
                                <input type="text" class="form-control" name="steadfast_api_key" id="steadfast_api_key" value="{{ $data->steadfast_api_key }}" placeholder="Enter Steadfast API Key" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="setadfast_secret_key" class="form-label fw-semibold">Secret Key <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="ri-shield-keyhole-line"></i></span>
                                <input type="text" class="form-control" name="setadfast_secret_key" id="setadfast_secret_key" value="{{ $data->setadfast_secret_key }}" placeholder="Enter Steadfast Secret Key" required>
                            </div>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn btn-success"><i class="ri-save-line me-1"></i> Save SteadFast Settings</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- 7TON EXPRESS --}}
        <div class="col-12 col-xl-6">
            <div class="card custom-card h-100">
                <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <img src="{{ asset('backEnd/assets/images/7tonexpress.png') }}" alt="7ton Express" height="28" class="rounded">
                        <div>
                            <h2 class="mb-0 fs-6 fw-bold">7ton Express</h2>
                            <small class="text-muted">7ton Express API & Merchant integration</small>
                        </div>
                    </div>
                    <div>
                        @if($data->seventon_is_active == 1)
                            <span class="badge bg-success-transparent"><i class="ri-checkbox-circle-line me-1"></i> Active</span>
                        @else
                            <span class="badge bg-danger-transparent"><i class="ri-close-circle-line me-1"></i> Inactive</span>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <form action="{{ route('store.seventon.courier.update') }}" method="POST">
                        @csrf
                        <input type="hidden" name="id" value="{{ $data->id }}">

                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" role="switch" value="1"
                                   name="seventon_is_active" id="seventon_is_active" {{ $data->seventon_is_active == 1 ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="seventon_is_active">
                                Enable 7ton Express for this store
                            </label>
                        </div>

                        <div class="mb-3">
                            <label for="seventon_api_token" class="form-label fw-semibold">API Token <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="ri-key-line"></i></span>
                                <input type="text" class="form-control" name="seventon_api_token" id="seventon_api_token" value="{{ $data->seventon_api_token }}" placeholder="7ton API Token" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="seventon_email" class="form-label fw-semibold">Username / Email <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="ri-user-line"></i></span>
                                <input type="text" class="form-control" name="seventon_email" id="seventon_email" value="{{ $data->seventon_email }}" placeholder="7ton Username/Email" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="seventon_password" class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="ri-lock-password-line"></i></span>
                                <input type="password" class="form-control" name="seventon_password" id="seventon_password" value="{{ $data->seventon_password }}" placeholder="7ton Password" required>
                            </div>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn btn-success"><i class="ri-save-line me-1"></i> Save 7ton Settings</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- CARRYBEE COURIER --}}
        <div class="col-12">
            <div class="card custom-card">
                <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <img src="{{ asset('backEnd/assets/images/carrybee.png') }}" alt="CarryBee" height="28" class="rounded">
                        <div>
                            <h2 class="mb-0 fs-6 fw-bold">CarryBee Courier</h2>
                            <small class="text-muted">CarryBee Logistics API integration credentials</small>
                        </div>
                    </div>
                    <div>
                        @if($data->carrybee_is_active == 1)
                            <span class="badge bg-success-transparent"><i class="ri-checkbox-circle-line me-1"></i> Active</span>
                        @else
                            <span class="badge bg-danger-transparent"><i class="ri-close-circle-line me-1"></i> Inactive</span>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <form action="{{ route('store.carrybee.courier.update') }}" method="POST">
                        @csrf
                        <input type="hidden" name="id" value="{{ $data->id }}">

                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" role="switch" value="1"
                                   name="carrybee_is_active" id="carrybee_is_active" {{ $data->carrybee_is_active == 1 ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="carrybee_is_active">
                                Enable CarryBee Courier for this store
                            </label>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="carrybee_store_id" class="form-label fw-semibold">Store ID <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ri-store-line"></i></span>
                                    <input type="text" class="form-control" name="carrybee_store_id" id="carrybee_store_id" value="{{ $data->carrybee_store_id }}" placeholder="Carrybee Store ID" required>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label for="carrybee_phone" class="form-label fw-semibold">Phone <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ri-phone-line"></i></span>
                                    <input type="tel" class="form-control" name="carrybee_phone" id="carrybee_phone" value="{{ $data->carrybee_phone }}" placeholder="Registered Phone" required>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label for="carrybee_password" class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ri-lock-password-line"></i></span>
                                    <input type="password" class="form-control" name="carrybee_password" id="carrybee_password" value="{{ $data->carrybee_password }}" placeholder="Carrybee Password" required>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label for="carrybee_client_id" class="form-label fw-semibold">Client ID <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ri-shield-keyhole-line"></i></span>
                                    <input type="text" class="form-control" name="carrybee_client_id" id="carrybee_client_id" value="{{ $data->carrybee_client_id }}" placeholder="Client ID" required>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label for="carrybee_client_secret" class="form-label fw-semibold">Client Secret <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ri-key-line"></i></span>
                                    <input type="text" class="form-control" name="carrybee_client_secret" id="carrybee_client_secret" value="{{ $data->carrybee_client_secret }}" placeholder="Client Secret" required>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label for="carrybee_client_context" class="form-label fw-semibold">Client Context <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ri-code-box-line"></i></span>
                                    <input type="text" class="form-control" name="carrybee_client_context" id="carrybee_client_context" value="{{ $data->carrybee_client_context }}" placeholder="Client Context" required>
                                </div>
                            </div>

                            <div class="col-12">
                                <label for="carrybee_access_token" class="form-label fw-semibold">Access Token <span class="text-danger">*</span></label>
                                <textarea class="form-control font-monospace fs-12" name="carrybee_access_token" id="carrybee_access_token" rows="2" placeholder="Carrybee Access Token" required>{{ $data->carrybee_access_token }}</textarea>
                            </div>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn btn-success"><i class="ri-save-line me-1"></i> Save CarryBee Settings</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script src="{{asset('backEnd/assets/libs/sweetalert2/sweetalert2.min.js')}}"></script>
@endsection
