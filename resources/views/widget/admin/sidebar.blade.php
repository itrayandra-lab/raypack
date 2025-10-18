<div class="left side-menu">
    <div class="sidebar-inner slimscrollleft">
        <div class="user-details">
            <div class="text-center">
                <img src="{{ Auth::user()->avatar ? Auth::user()->avatar : asset('dist/images/users/avatar-1.jpg') }}"
                    alt="" class="img-circle">
            </div>
            <div class="user-info">
                <div class="dropdown">
                    <a href="#" class="dropdown-toggle" data-toggle="dropdown"
                        aria-expanded="false">{{ auth()->user()->name }}</a>
                </div>
                <p class="text-muted m-0"><i class="fa fa-lock text-success"></i>
                    {{ auth()->user()->getRoleNames()->first() }}</p>
            </div>
        </div>
        
        <!--- Divider -->
        <div id="sidebar-menu">
            <ul>
                <!-- Main menu for dashboard -->
                <li>
                    <a href="{{ route('admin.dashboard') }}" class="waves-effect">
                        <i class="ti-home"></i><span>Dashboard</span>
                    </a>
                </li>

                <!-- Dropdown menu for access management -->
                @if (auth()->user()->hasAnyPermission(['view users', 'manage roles', 'manage permissions']))
                    <li class="has_sub">
                        <a href="javascript:void(0);" class="waves-effect {{ isActive($page, ['Pengguna', 'Peran', 'Izin']) }}">
                            <i class="fa fa-lock"></i> <span>Manajemen Akses</span> <span class="pull-right"><i class="mdi mdi-plus"></i></span>
                        </a>
                        <ul class="list-unstyled">
                            @can('view users')
                                <li>
                                    <a class="{{ isActive($page, 'Pengguna') }}" href="{{ route('users.index') }}">
                                        Pengguna
                                    </a>
                                </li>
                            @endcan
                            @can('manage roles')
                                <li>
                                    <a class="{{ isActive($page, 'Peran') }}" href="{{ route('roles.index') }}">
                                        Peran
                                    </a>
                                </li>
                            @endcan
                            @can('manage permissions')
                                <li>
                                    <a class="{{ isActive($page, 'Izin') }}" href="{{ route('permissions.index') }}">
                                        Izin
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    </li>
                @endif

                <!-- Dropdown menu for master data -->
                @if (auth()->user()->hasAnyPermission(['view material', 'view funcmaterial', 'view supplier', 'view brands']))
                    <li class="has_sub">
                        <a href="javascript:void(0);" class="waves-effect {{ isActive($page, ['Bahan Baku', 'Fungsi BB', 'Supplier', 'Brand']) }}">
                            <i class="fa fa-database"></i> <span>Data Master</span> <span class="pull-right"><i class="mdi mdi-plus"></i></span>
                        </a>
                        <ul class="list-unstyled">
                            @can('view material')
                                <li>
                                    <a class="{{ isActive($page, 'Bahan Baku') }}" href="{{ route('material.index') }}">
                                        Bahan Baku
                                    </a>
                                </li>
                            @endcan
                            @can('view funcmaterial')
                                <li>
                                    <a class="{{ isActive($page, 'Fungsi BB') }}" href="{{ route('funcmaterial.index') }}">
                                        Fungsi BB
                                    </a>
                                </li>
                            @endcan
                            @can('view supplier')
                                <li>
                                    <a class="{{ isActive($page, 'Supplier') }}" href="{{ route('supplier.index') }}">
                                        Supplier
                                    </a>
                                </li>
                            @endcan
                            @can('view brands')
                                <li>
                                    <a class="{{ isActive($page, 'Brand') }}" href="{{ route('brands.index') }}">
                                        Product Brands
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    </li>
                @endif

            <!-- Material detail -->
            @can('view materialdetail')
                <li>
                    <a href="{{ route('materialdetail.index') }}" class="waves-effect">
                        <i class="ti-home"></i><span>Detail Bahan Baku</span>
                    </a>
                </li>
            @endcan
            </ul>
            </div>

        <div class="clearfix"></div>
    </div> <!-- end sidebarinner -->
</div>