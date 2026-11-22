@extends('backEnd.layouts.master')
@section('title') Courier Settings @endsection

@section('css')
    <!-- Sweetalerts CSS -->
    <link rel="stylesheet" href="{{asset('backEnd/assets/libs/sweetalert2/sweetalert2.min.css')}}">
@endsection

@section('body')
    <div class="card custom-card">
        <div class="card-header justify-content-between">
            <div class="card-title">
                Courier Settings
            </div>
        </div>
        <div class="card-header justify-content-between">
            <div class="card-title">
                Pathao
            </div>
        </div>
        <div class="card-body">

            <div class="row">
                <div class="col-md-7">
                    <form action="{{route('settings.courier.update')}}" method="POST">
                        @csrf
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" value="" id="pathao_is_active" {{$data->pathao_is_active == 1?"checked":""}}>
                            <label class="form-check-label" for="pathao_is_active">
                                Active?
                            </label>
                        </div>

                        {{--<div class="mb-3">
                            <label for="pathao_store_id" class="form-label">Store ID <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="pathao_store_id" id="pathao_store_id" value="{{$data->pathao_store_id}}">
                        </div>--}}

                        <div class="mb-3">
                            <label for="pathao_client_id" class="form-label">Client ID <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="pathao_client_id" id="pathao_client_id" value="{{$data->pathao_client_id}}">
                        </div>

                        <div class="mb-3">
                            <label for="pathao_client_secret" class="form-label">Client Secret <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="pathao_client_secret" id="pathao_client_secret" value="{{$data->pathao_client_secret}}">
                        </div>

                        <div class="mb-3">
                            <label for="pathao_username" class="form-label">Username <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="pathao_username" id="pathao_username" value="{{$data->pathao_username}}">
                        </div>

                        <div class="mb-3">
                            <label for="pathao_password" class="form-label">Password <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="pathao_password" id="pathao_password" value="{{$data->pathao_password}}">
                        </div>

                        <div class="mb-3">
                            <button type="submit" class="btn btn-success m-1">Update</button>
                        </div>
                    </form>
                </div>

                <div class="col-md-5">
                    <form action="{{route('settings.courier.pathao.generate.tokens')}}" method="post">
                        @csrf
                        <div class="mb-3">
                            <label for="pathao_access_token" class="form-label">Access Token <span class="text-danger">*</span></label>
                            <textarea readonly class="form-control bg-dark-transparent" name="pathao_access_token" id="pathao_access_token" rows="4">{{$data->pathao_access_token}}</textarea>
                        </div>
                        <div class="mb-3">
                            <label for="pathao_refresh_token" class="form-label">Refresh Token <span class="text-danger">*</span></label>
                            <textarea readonly class="form-control bg-dark-transparent" name="pathao_refresh_token" id="pathao_refresh_token" rows="4">{{$data->pathao_refresh_token}}</textarea>
                        </div>

                        <div class="mb-3">
                            <button type="submit" class="btn btn-info m-1">Generate Tokens</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <!-- Sweetalerts JS -->
    <script src="{{asset('backEnd/assets/libs/sweetalert2/sweetalert2.min.js')}}"></script>

@endsection

