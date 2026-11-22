<header class="app-header">

    <!-- Start::main-header-container -->
    <div class="main-header-container container-fluid">

        <!-- Start::header-content-left -->
        <div class="header-content-left">

            <!-- Start::header-element -->
            <div class="header-element">
                <div class="horizontal-logo">
                    <a href="{{route('home')}}" class="header-logo">
                        <img src="{{asset('backEnd/assets/images/brand-logos/toggle-dark.png')}}" alt="logo" class="toggle-logo">
                        <img src="{{asset('backEnd/assets/images/brand-logos/desktop-dark.png')}}" alt="logo" class="desktop-dark">
                    </a>
                </div>
            </div>
            <!-- End::header-element -->

            <!-- Start::header-element -->
            <div class="header-element">
                <!-- Start::header-link -->
                <a aria-label="Hide Sidebar" class="sidemenu-toggle header-link animated-arrow hor-toggle horizontal-navtoggle" data-bs-toggle="sidebar"
                   href="javascript:void(0);"><span></span></a>
                <!-- End::header-link -->
            </div>
            <!-- End::header-element -->

        </div>
        <!-- End::header-content-left -->

        <!-- Start::header-content-right -->
        <div class="header-content-right">
            <!-- Start::header-element -->
            {{--<div class="header-element header-theme-mode">
                <!-- Start::header-link|layout-setting -->
                <a href="javascript:void(0);" class="header-link layout-setting">
                            <span class="light-layout">
                                <!-- Start::header-link-icon -->
                            <i class="bx bx-moon header-link-icon"></i>
                                <!-- End::header-link-icon -->
                            </span>
                    <span class="dark-layout">
                                <!-- Start::header-link-icon -->
                            <i class="bx bx-sun header-link-icon"></i>
                        <!-- End::header-link-icon -->
                            </span>
                </a>
                <!-- End::header-link|layout-setting -->
            </div>--}}
            <!-- End::header-element -->
            <div class="header-element d-flex align-items-center">
                <form action="{{route('scan.barcode')}}" method="get">
                    <input type="text" class="form-control-sm form-control" name="invoice_id" placeholder="Enter Invoice ID or Barcode" required>
                </form>
            </div>
            <!-- Start::header-element -->
            <div class="header-element">
                <!-- Start::header-link|dropdown-toggle -->
                <a href="#" class="header-link dropdown-toggle" id="mainHeaderProfile" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                    <div class="d-flex align-items-center">
                        <div class="me-sm-2 me-0">
                            <img src="{{asset('backEnd/assets/images/faces/1.jpg')}}" alt="img" width="32" height="32" class="rounded-circle">
                        </div>
                        <div class="d-sm-block d-none">
                            <p class="fw-semibold mb-0 lh-1">{{Auth::user()->name}}</p>
                            @if(Auth::user()->role_id == 1)
                                Super Admin
                            @elseif(Auth::user()->role_id == 2)
                                Admin
                            @elseif(Auth::user()->role_id == 3)
                                Manager
                            @elseif(Auth::user()->role_id == 4)
                                Employee
                            @else
                                User
                            @endif
                        </div>
                    </div>
                </a>
                <!-- End::header-link|dropdown-toggle -->
                <ul class="main-header-dropdown dropdown-menu pt-0 overflow-hidden header-profile-dropdown dropdown-menu-end" aria-labelledby="mainHeaderProfile">
                    <li><a class="dropdown-item d-flex" href="{{ route('profile.edit') }}"><i class="ti ti-user-circle fs-18 me-2 op-7"></i>Profile</a></li>
                    <li><a class="dropdown-item d-flex" href="{{ route('password.change') }}"><i class="bx bx-lock fs-18 me-2 op-7"></i>Change Password</a></li>
                    <li>
                        <a class="dropdown-item d-flex" href="javascript:void(0);" onclick="event.preventDefault(); document.getElementById('logout-form').submit();"><i
                                class="ti ti-logout fs-18 me-2 op-7"></i>Log Out</a>
                        <form id="logout-form" action="{{route('logout')}}" method="POST" style="display: none;">
                            @csrf
                        </form>
                    </li>
                </ul>
            </div>
            <!-- End::header-element -->
        </div>
        <!-- End::header-content-right -->

    </div>
    <!-- End::main-header-container -->

</header>
