<aside class="app-sidebar sticky" id="sidebar">
    @php
        //roles [1=super admin, 2=admin, 3=manager, 4=employee]
        $role = \Illuminate\Support\Facades\Auth::guard('web')->user();
    @endphp
    <!-- Start::main-sidebar-header -->
    <div class="main-sidebar-header">
        <a href="{{ route('home') }}" class="header-logo">
            <img src="{{ asset('backEnd/assets/images/brand-logos/desktop-dark.png') }}" alt="logo"
                class="desktop-dark">
            <img src="{{ asset('backEnd/assets/images/brand-logos/toggle-dark.png') }}" alt="logo"
                class="toggle-dark">
        </a>
    </div>
    <!-- End::main-sidebar-header -->

    <!-- Start::main-sidebar -->
    <div class="main-sidebar" id="sidebar-scroll">

        <!-- Start::nav -->
        <nav class="main-menu-container nav nav-pills flex-column sub-open">
            <div class="slide-left" id="slide-left">
                <svg xmlns="http://www.w3.org/2000/svg" fill="#7b8191" width="24" height="24"
                    viewBox="0 0 24 24">
                    <path d="M13.293 6.293 7.586 12l5.707 5.707 1.414-1.414L10.414 12l4.293-4.293z"></path>
                </svg>
            </div>
            <ul class="main-menu">
                @if ($role->role_id == 1 || $role->role_id == 2)
                    <li class="slide">
                        <a href="{{ route('home') }}" class="side-menu__item {{ request()->is('/') ? 'active' : '' }}">
                            <i class="bx bx-home side-menu__icon"></i>
                            <span class="side-menu__label">Dashboard</span>
                        </a>
                    </li>
                @endif

                <!-- Store -->
                @if ($role->role_id == 1 || $role->role_id == 2)
                    <li class="slide">
                        <a href="{{ route('store.index') }}"
                            class="side-menu__item {{ request()->is('store*') ? 'active' : '' }}">
                            <i class="bx bx-store side-menu__icon"></i>
                            <span class="side-menu__label">Stores</span>
                        </a>
                    </li>
                @endif

                <li class="slide">
                    <a href="{{ route('home-slides.index') }}"
                        class="side-menu__item {{ Request::is('home-slides*') ? 'active' : '' }}">
                        <i class="bx bx-images side-menu__icon"></i>
                        <span class="side-menu__label">Slides</span>
                    </a>
                </li>

                <li class="slide">
                    <a href="{{ route('review.ratings.index') }}"
                        class="side-menu__item {{ Request::is('reviews*') ? 'active' : '' }}">
                        <i class="bx bx-star side-menu__icon"></i>
                        <span class="side-menu__label">Reviews</span>
                    </a>
                </li>

                <li class="slide">
                    <a href="{{ route('pages.index') }}"
                        class="side-menu__item {{ Request::is('pages*') ? 'active' : '' }}">
                        <i class="bx bx-file side-menu__icon"></i>
                        <span class="side-menu__label">Manage Pages</span>
                    </a>
                </li>

                <!-- Supplier -->
                @if ($role->role_id == 1 || $role->role_id == 2)
                    <li class="slide">
                        <a href="{{ route('supplier.index') }}"
                            class="side-menu__item {{ request()->is('suppliers') ? 'active' : '' }}">
                            <i class="bx bxs-truck side-menu__icon"></i>
                            <span class="side-menu__label">Suppliers</span>
                        </a>
                    </li>
                @endif

                {{-- <!-- Customer -->
                <li class="slide">
                    <a href="{{ route('customer.index') }}" class="side-menu__item {{request()->is('customers')?"active":""}}">
                        <i class="bx bxs-user side-menu__icon"></i>
                        <span class="side-menu__label">Customers</span>
                    </a>
                </li> --}}

                <!-- Product -->
                <!-- Unit -->
                @if ($role->role_id == 1 || $role->role_id == 2)
                    <li
                        class="slide has-sub {{ request()->is('product/edit/*') ? 'active open' : (request()->is('categories') ? 'active open' : (request()->is('attributes') ? 'active open' : (request()->is('product/create') ? 'active open' : (request()->is('products') ? 'active open' : (request()->is('label-print-index') ? 'active open' : ''))))) }}">
                        <a href="javascript:void(0);" class="side-menu__item">
                            <i class="bx bx-box side-menu__icon"></i>
                            <span class="side-menu__label">Product</span>
                            <i class="fe fe-chevron-right side-menu__angle"></i>
                        </a>
                        <ul class="slide-menu child1">
                            <li class="slide">
                                <a href="{{ route('product.index') }}"
                                    class="side-menu__item {{ request()->is('products') ? 'active' : (request()->is('product/edit/*') ? 'active' : (request()->is('product/create') ? 'active' : '')) }}">Product
                                    List</a>
                            </li>

                            {{-- <li class="slide {{request()->is('units')?"active":""}}">
                                <a href="{{ route('unit.index') }}" class="side-menu__item {{request()->is('units')?"active":""}}">Units</a>
                            </li> --}}
                            <li class="slide {{ request()->is('categories') ? 'active' : '' }}">
                                <a href="{{ route('categories.index') }}"
                                    class="side-menu__item {{ request()->is('categories') ? 'active' : '' }}">Categories</a>
                            </li>

                            <li class="slide {{ request()->is('attributes') ? 'active' : '' }}">
                                <a href="{{ route('attribute.index') }}"
                                    class="side-menu__item {{ request()->is('attributes') ? 'active' : '' }}">Attributes</a>
                            </li>

                            {{-- <li class="slide {{request()->is('brands')?"active":""}}">
                                <a href="{{ route('brand.index') }}" class="side-menu__item {{request()->is('brands')?"active":""}}">Brand List</a>
                            </li> --}}

                            <li class="slide {{ request()->is('label-print-index*') ? 'active' : '' }}">
                                <a href="{{ route('admin.product.label.print.index') }}"
                                    class="side-menu__item {{ request()->is('label-print-index*') ? 'active' : '' }}">Label
                                    Print</a>
                            </li>
                            <li class="slide {{ request()->is('stock-adjustments*') ? 'active' : '' }}">
                                <a href="{{ route('stock-adjustments.index') }}"
                                    class="side-menu__item {{ request()->is('stock-adjustments*') ? 'active' : '' }}">Stock
                                    Adjustments</a>
                            </li>
                        </ul>
                    </li>
                @endif

                <!-- Product Combo -->
                @if ($role->role_id == 1 || $role->role_id == 2)
                    <li class="slide">
                        <a href="{{ route('combo-product.index') }}"
                            class="side-menu__item {{ request()->is('combo-products*') ? 'active' : '' }}">
                            <i class="bx bxs-package side-menu__icon"></i>
                            <span class="side-menu__label">Product Combo</span>
                        </a>
                    </li>
                @endif

                <!-- Purchase -->
                @if ($role->role_id == 1 || $role->role_id == 2)
                    <li
                        class="slide has-sub {{ request()->is('purchase') || request()->is('purchase/*') || request()->is('purchase-receive*') ? 'active open' : '' }}">
                        <a href="javascript:void(0);" class="side-menu__item">
                            <i class="bx bx-cart side-menu__icon"></i>
                            <span class="side-menu__label">Purchases</span>
                            <i class="fe fe-chevron-right side-menu__angle"></i>
                        </a>
                        <ul class="slide-menu child1">
                            <li
                                class="slide {{ request()->is('purchase') || request()->is('purchase/*') ? 'active' : '' }}">
                                <a href="{{ route('purchase.index') }}"
                                    class="side-menu__item {{ request()->is('purchase') || request()->is('purchase/*') ? 'active' : '' }}">
                                    Purchases List
                                </a>
                            </li>
                            <li class="slide {{ request()->is('purchase-receive*') ? 'active' : '' }}">
                                <a href="{{ route('purchase.receive.index') }}"
                                    class="side-menu__item {{ request()->is('purchase-receive*') ? 'active' : '' }}">
                                    Purchases Receive
                                </a>
                            </li>
                            <li class="slide {{ request()->is('stock-control*') ? 'active' : '' }}">
                                <a href="{{ route('stock.control.index') }}"
                                    class="side-menu__item {{ request()->is('stock-control*') ? 'active' : '' }}">
                                    Stock Control
                                </a>
                            </li>
                        </ul>
                    </li>
                @endif


                @if ($role->role_id == 1 || $role->role_id == 2)
                    <li class="slide">
                        <a href="{{ route('damages.index') }}"
                            class="side-menu__item {{ request()->is('damages') ? 'active' : '' }}">
                            <i class="bx bx-box side-menu__icon"></i>
                            <span class="side-menu__label">Damages</span>
                        </a>
                    </li>
                @endif
                <!-- Sale -->
                @if ($role->role_id == 1 || $role->role_id == 2 || $role->role_id == 3 || $role->role_id == 4)
                    <li class="slide">
                        <a href="{{ route('sale.index', 'status=0') }}"
                            class="side-menu__item {{ request()->is('sales') ? 'active' : (request()->is('sale/*') ? 'active' : '') }}">
                            <i class="bx bx-cart-add side-menu__icon"></i>
                            <span class="side-menu__label">Sales</span>
                        </a>
                    </li>
                @endif

                <!-- Inc. Orders -->
                @if ($role->role_id == 1 || $role->role_id == 2 || $role->role_id == 3 || $role->role_id == 4)
                    <li class="slide">
                        <a href="{{ route('incomplete.orders') }}"
                            class="side-menu__item {{ request()->is('incomplete-orders') ? 'active' : (request()->is('incomplete-orders*') ? 'active' : '') }}">
                            <i class="bx bxs-shopping-bags side-menu__icon"></i>
                            <span class="side-menu__label">Inc. Orders</span>

                            @php
                                $incomplete_orders = \App\Models\AbandonedCart::count();
                            @endphp
                            @if ($incomplete_orders > 0)
                                <span class="badge bg-warning-transparent ms-2"
                                    style="position: absolute; right: 10px;">
                                    {{ $incomplete_orders }}
                                </span>
                            @endif
                        </a>
                    </li>
                @endif

                @if ($role->role_id == 1 || $role->role_id == 2 || $role->role_id == 3)
                    <li class="slide">
                        <a href="{{ route('parcel.handover') }}"
                            class="side-menu__item {{ request()->is('parcel_handover') ? 'active' : (request()->is('parcel_handover/*') ? 'active' : '') }}">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                                viewBox="0 0 24 24" fill="currentColor"
                                class="side-menu__icon icon icon-tabler icons-tabler-filled icon-tabler-square-rounded-letter-p">
                                <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                <path
                                    d="M11.676 2.001l.324 -.001c7.752 0 10 2.248 10 10l-.005 .642c-.126 7.235 -2.461 9.358 -9.995 9.358l-.642 -.005c-7.13 -.125 -9.295 -2.395 -9.358 -9.67v-.325c0 -7.643 2.185 -9.936 9.676 -9.999m.324 4.999h-2a1 1 0 0 0 -1 1v8a1 1 0 0 0 1 1l.117 -.007a1 1 0 0 0 .883 -.993v-3h1a3 3 0 0 0 0 -6m0 2a1 1 0 0 1 0 2h-1v-2z" />
                            </svg>
                            <span class="side-menu__label">Parcel Handover</span>
                        </a>
                    </li>
                @endif

                @if ($role->role_id == 1 || $role->role_id == 2 || $role->role_id == 3)
                    <li class="slide">
                        <a href="{{ route('return.receive') }}"
                            class="side-menu__item {{ request()->is('return_receive*') ? 'active' : '' }}">
                            <i class="bx bx-undo side-menu__icon"></i>
                            <span class="side-menu__label">Return Receive</span>
                        </a>
                    </li>
                @endif

                @if ($role->role_id == 1 || $role->role_id == 2)
                    <li class="slide">
                        <a href="{{ route('user.index') }}"
                            class="side-menu__item {{ request()->is('users') ? 'active' : '' }}">
                            <i class="bx bx-user-check side-menu__icon"></i>
                            <span class="side-menu__label">Users</span>
                        </a>
                    </li>
                @endif
                <!-- User -->
                @if ($role->role_id == 1 || $role->role_id == 2)
                    <li class="slide">
                        <a href="{{ route('couriers') }}"
                            class="side-menu__item {{ request()->is('couriers') ? 'active' : '' }}">
                            <i class="bx bxs-truck side-menu__icon"></i>
                            <span class="side-menu__label">Couriers</span>
                        </a>
                    </li>
                @endif
                {{-- expense --}}
                @if ($role->role_id == 1 || $role->role_id == 2)
                    {{-- <li class="slide has-sub {{request()->is('expense_categories')?"active open":(request()->is('expenses')?"active open":(request()->is('attributes')?"active open":(request()->is('brands')?"active open":(request()->is('products')?"active open":""))))}}"> --}}
                    <li
                        class="slide has-sub {{ request()->is('expenses') ? 'active open' : (request()->is('expense_categories') ? 'active open' : '') }}">
                        <a href="javascript:void(0);" class="side-menu__item">
                            <i class="bx bx-money-withdraw side-menu__icon"></i>
                            <span class="side-menu__label">Expense</span>
                            <i class="fe fe-chevron-right side-menu__angle"></i>
                        </a>
                        <ul class="slide-menu child1">

                            <li class="slide {{ request()->is('expenses') ? 'active' : '' }}">
                                <a href="{{ route('expense.index') }}"
                                    class="side-menu__item {{ request()->is('expenses') ? 'active' : '' }}">Expanse</a>
                            </li>

                            <li class="slide {{ request()->is('expense_categories') ? 'active' : '' }}">
                                <a href="{{ route('expense_categories.index') }}"
                                    class="side-menu__item {{ request()->is('expense_categories') ? 'active' : '' }}">Expanse
                                    Category</a>
                            </li>
                        </ul>
                    </li>
                @endif


                <!-- Accounting Menu -->
                @if ($role->role_id == 1 || $role->role_id == 2)
                    <li
                        class="slide has-sub {{ request()->is('accounts*') ? 'active open' : (request()->is('journals*') ? 'active open' : '') }}">
                        <a href="javascript:void(0);" class="side-menu__item">
                            <i class="bx bx-money-withdraw side-menu__icon"></i>
                            <span class="side-menu__label">Accounting</span>
                            <i class="fe fe-chevron-right side-menu__angle"></i>
                        </a>
                        <ul class="slide-menu child1">
                            <li class="slide {{ request()->is('accounts') ? 'active' : '' }}">
                                <a href="{{ route('account.index') }}"
                                    class="side-menu__item {{ request()->is('accounts') ? 'active' : '' }}">Accounts</a>
                            </li>
                            <li class="slide {{ request()->is('journals') ? 'active' : '' }}">
                                <a href="{{ route('journal.index') }}"
                                    class="side-menu__item {{ request()->is('journals') ? 'active' : '' }}">Journal
                                    Entries</a>
                            </li>
                        </ul>
                    </li>
                @endif

                {{-- Report --}}
                @if ($role->role_id == 1 || $role->role_id == 2)
                    <li class="slide has-sub {{ request()->is('report/*') ? 'active open' : '' }}">
                        <a href="javascript:void(0);" class="side-menu__item">
                            <i class="bx bxs-report side-menu__icon"></i>
                            <span class="side-menu__label">Report</span>
                            <i class="fe fe-chevron-right side-menu__angle"></i>
                        </a>
                        <ul class="slide-menu child1">
                            <li class="slide">
                                <a href="{{ route('report.product.wise.order.status') }}"
                                    class="side-menu__item {{ request()->is('report/product_wise_order_status') ? 'active' : '' }}">Product
                                    Wise Order Status</a>
                            </li>
                            <li class="slide">
                                <a href="{{ route('report.courier.wise.order.status') }}"
                                    class="side-menu__item {{ request()->is('report/courier_wise_order_status') ? 'active' : '' }}">Courier
                                    Wise Order Status</a>
                            </li>

                            {{-- <li class="slide">
                                <a href="{{ route('report.profit_loss') }}"
                                   class="side-menu__item {{request()->is('report/profit_loss')?"active":""}}">Profit Loss Report</a>
                            </li> --}}

                            <li class="slide">
                                <a href="{{ route('report.stocks') }}"
                                    class="side-menu__item {{ request()->is('report/stocks') ? 'active' : '' }}">Stocks</a>
                            </li>


                            <li class="slide">
                                <a href="{{ route('report.parcel.handover') }}"
                                    class="side-menu__item {{ request()->is('report/parcel-handover') ? 'active' : '' }}">Parcel
                                    Handover</a>
                            </li>

                            <li class="slide">
                                <a href="{{ route('report.return.received') }}"
                                    class="side-menu__item {{ request()->is('report/return-received') ? 'active' : '' }}">Return
                                    Received</a>
                            </li>
                            <li class="slide">
                                <a href="{{ route('report.product.wise.sales') }}"
                                    class="side-menu__item {{ request()->is('report/product_wise_sales') ? 'active' : '' }}">Sales
                                    (Product wise)</a>
                            </li>
                            <li class="slide">
                                <a href="{{ route('report.employees.status.source', 'type=status') }}"
                                    class="side-menu__item {{ request()->is('report/employees_status_source') ? 'active' : '' }}">Employees
                                    (Status & Source)</a>
                            </li>

                            {{-- <li class="slide">
                                <a href="{{ route('report.supplier.report') }}"
                                   class="side-menu__item {{request()->is('report/supplier-report')?"active":""}}">Suppliers
                                    Due</a>
                            </li> --}}

                            {{-- <li class="slide {{request()->is('store_types')?"active":""}}">
                                <a href="{{ route('store_type.index') }}" class="side-menu__item {{request()->is('store_types')?"active":""}}">Today Report</a>
                            </li> --}}

                        </ul>
                    </li>
                @endif
                {{-- settings --}}
                @if ($role->role_id == 1 || $role->role_id == 2)
                    <li
                        class="slide has-sub {{ request()->is('payment_methods*') || request()->is('store_types*') || request()->is('shipping_methods*') || request()->is('shipping-methods*') ? 'active open' : '' }}">
                        <a href="javascript:void(0);" class="side-menu__item">
                            <i class="bx bx-cog side-menu__icon"></i>
                            <span class="side-menu__label">Settings</span>
                            <i class="fe fe-chevron-right side-menu__angle"></i>
                        </a>
                        <ul class="slide-menu child1">
                            <li
                                class="slide {{ request()->is('shipping_methods*') || request()->is('shipping-methods*') ? 'active' : '' }}">
                                <a href="{{ route('shipping_methods.index') }}"
                                    class="side-menu__item {{ request()->is('shipping_methods*') || request()->is('shipping-methods*') ? 'active' : '' }}">Shipping
                                    Methods</a>
                            </li>

                            <li class="slide {{ request()->is('payment_methods*') ? 'active' : '' }}">
                                <a href="{{ route('payment_methods.index') }}"
                                    class="side-menu__item {{ request()->is('payment_methods*') ? 'active' : '' }}">Payment
                                    Method</a>
                            </li>

                            <li class="slide {{ request()->is('store_types*') ? 'active' : '' }}">
                                <a href="{{ route('store_type.index') }}"
                                    class="side-menu__item {{ request()->is('store_types*') ? 'active' : '' }}">Store
                                    Type</a>
                            </li>

                            <li class="slide {{ request()->is('pages*') ? 'active' : '' }}">
                                <a href="{{ route('pages.index') }}"
                                    class="side-menu__item {{ request()->is('pages*') ? 'active' : '' }}">Manage Pages</a>
                            </li>

                        </ul>
                    </li>
                @endif
            </ul>
            <div class="slide-right" id="slide-right">
                <svg xmlns="http://www.w3.org/2000/svg" fill="#7b8191" width="24" height="24"
                    viewBox="0 0 24 24">
                    <path d="M10.707 17.707 16.414 12l-5.707-5.707-1.414 1.414L13.586 12l-4.293 4.293z"></path>
                </svg>
            </div>
        </nav>
        <!-- End::nav -->
    </div>
    <!-- End::main-sidebar -->
</aside>
