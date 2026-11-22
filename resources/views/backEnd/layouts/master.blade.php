<!DOCTYPE html>
<html lang="en" dir="ltr" data-nav-layout="vertical" data-theme-mode="light" data-header-styles="light" data-menu-styles="dark" data-toggled="{{request()->is('sales')?"icon-overlay-close":(request()->is('sale/*')?"icon-overlay-close":"close")}}">

<head>
    <!-- Meta Data -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta charset="UTF-8">
    <meta name='viewport' content='width=device-width, initial-scale=1.0, user-scalable=no'>
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title> @yield('title') - {{env('APP_NAME')}} </title>
    <meta name="Description" content="">
    <meta name="Author" content="Pro Devs">
    <meta name="keywords" content="">

    <!-- Favicon -->
    <link rel="icon" href="{{asset('backEnd/assets/images/brand-logos/favicon.ico')}}" type="image/x-icon">

    <!-- Main Theme Js -->
    <script src="{{asset('backEnd/assets/js/main.js')}}"></script>

    <!-- Bootstrap Css -->
    <link id="style" href="{{asset('backEnd/assets/libs/bootstrap/css/bootstrap.min.css')}}" rel="stylesheet">

    <!-- Style Css -->
    <link href="{{asset('backEnd/assets/css/styles.min.css')}}" rel="stylesheet">

    <!-- Icons Css -->
    <link href="{{asset('backEnd/assets/css/icons.css')}}" rel="stylesheet">

    <!-- Sweetalerts CSS -->
    <link rel="stylesheet" href="{{asset('backEnd/assets/libs/sweetalert2/sweetalert2.min.css')}}">
    <link rel="stylesheet" href="{{asset('backEnd/assets/libs/toastr/toastr.min.css')}}">

    {{--custom css--}}
    <link href="{{asset('backEnd/assets/css/custom.css')}}" rel="stylesheet">
    @yield('css')

</head>

<body>
<div class="page">

    <!-- app-header -->
@include('backEnd.includes.header')
<!-- /app-header -->

    <!-- Start::app-sidebar -->
@include('backEnd.includes.sidebar')
<!-- End::app-sidebar -->

    <!-- Start::app-content -->
    <div class="main-content app-content">
        <div class="container-fluid">
            @yield('body')
        </div>
    </div>
    <!-- End::app-content -->
    <!-- Footer Start -->
@include('backEnd.includes.footer')
<!-- Footer End -->

</div>


<!-- Scroll To Top -->
<div class="scrollToTop">
    <span class="arrow"><i class="ri-arrow-up-s-fill fs-20"></i></span>
</div>
<div id="responsive-overlay"></div>
<!-- Scroll To Top -->
<script src="{{asset('backEnd/assets/js/jquery-3.6.1.min.js')}}"></script>

<!-- Popper JS -->
<script src="{{asset('backEnd/assets/libs/@popperjs/core/umd/popper.min.js')}}"></script>

<!-- Bootstrap JS -->
<script src="{{asset('backEnd/assets/libs/bootstrap/js/bootstrap.bundle.min.js')}}"></script>

<!-- Defaultmenu JS -->
<script src="{{asset('backEnd/assets/js/defaultmenu.min.js')}}"></script>

<!-- Date & Time Picker JS -->
<script src="{{asset('backEnd/assets/libs/flatpickr/flatpickr.min.js')}}"></script>
<!-- Sweetalerts JS -->
<script src="{{asset('backEnd/assets/libs/sweetalert2/sweetalert2.min.js')}}"></script>
<script src="{{asset('backEnd/assets/libs/toastr/toastr.min.js')}}"></script>

<script>
    @if(session()->has('success'))
    Swal.fire({
        icon: 'success',
        title: "{{ session('success') }}",
        showConfirmButton: false,
        timer: 1500
    });
    @endif

    @if(session()->has('error'))
    Swal.fire({
        icon: 'error',
        title: "{{ session('error') }}",
        showConfirmButton: false,
        timer: 1500
    });
    @endif

    $(function () {
        $('[data-toggle="tooltip"]').tooltip()
    })
</script>

@yield('js')

<script>
   $('.select2').on('select2:open', function() {
    setTimeout(() => {
        document.querySelector('.select2-container--open .select2-search__field').focus();
    }, 0);
});
</script>
</body>
</html>
