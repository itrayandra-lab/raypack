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

        <div id="sidebar-menu">
            <ul>
                <li>
                    <a href="{{ route('admin.dashboard') }}" class="waves-effect {{ isActive($page, 'Dashboard') }}">
                        <i class="ti-home"></i><span>Dashboard</span>
                    </a>
                </li>

                @if (auth()->user()->hasAnyPermission(['view users', 'manage roles', 'manage permissions']))
                    <li class="has_sub">
                        <a href="javascript:void(0);"
                            class="waves-effect {{ isActive($page, ['Pengguna', 'Peran', 'Izin']) }}">
                            <i class="fa fa-lock"></i> <span>Manajemen Akses</span> <span class="pull-right"><i
                                    class="mdi mdi-plus"></i></span>
                        </a>
                        <ul class="list-unstyled">
                            @can('view users')
                                <li>
                                    <a class="{{ isActive($page, 'Pengguna') }}" href="{{ route('users.index') }}">
                                        <i class="mdi mdi-circle-small"></i> Pengguna
                                    </a>
                                </li>
                            @endcan
                            @can('manage roles')
                                <li>
                                    <a class="{{ isActive($page, 'Peran') }}" href="{{ route('roles.index') }}">
                                        <i class="mdi mdi-circle-small"></i> Peran
                                    </a>
                                </li>
                            @endcan
                            @can('manage permissions')
                                <li>
                                    <a class="{{ isActive($page, 'Izin') }}" href="{{ route('permissions.index') }}">
                                        <i class="mdi mdi-circle-small"></i> Izin
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    </li>
                @endif

                @if (auth()->user()->hasAnyPermission(['view material', 'view funcmaterial', 'view supplier', 'view brands', 'view customer', 'view machine']))
                    <li class="has_sub">
                        <a href="javascript:void(0);"
                            class="waves-effect {{ isActive($page, ['Perusahaan', 'Bahan Baku', 'Fungsi BB', 'Supplier', 'Brand', 'Machine']) }}">
                            <i class="fa fa-database"></i> <span>Master Umum</span> <span class="pull-right"><i
                                    class="mdi mdi-plus"></i></span>
                        </a>
                        <ul class="list-unstyled">
                            @can('view companies')
                                <li>
                                    <a class="{{ isActive($page, 'Perusahaan') }}" href="{{ route('companies.index') }}">
                                        <i class="mdi mdi-circle-small"></i> Perusahaan
                                    </a>
                                </li>
                            @endcan
                            @can('view employee')
                                <li>
                                    <a class="{{ isActive($page, 'Karyawan') }}" href="{{ route('employee.index') }}">
                                        <i class="mdi mdi-circle-small"></i> Karyawan
                                    </a>
                                </li>
                            @endcan
                            @can('view funcmaterial')
                                <li>
                                    <a class="{{ isActive($page, 'Fungsi BB') }}"
                                        href="{{ route('funcmaterial.index') }}">
                                        <i class="mdi mdi-circle-small"></i> Fungsi BB
                                    </a>
                                </li>
                            @endcan
                            @can('view material')
                                <li>
                                    <a class="{{ isActive($page, 'Bahan Baku') }}" href="{{ route('material.index') }}">
                                        <i class="mdi mdi-circle-small"></i> Bahan Baku
                                    </a>
                                </li>
                            @endcan
                            @can('view machine')
                                <li>
                                    <a class="{{ isActive($page, 'Machine') }}" href="{{ route('machine.index') }}">
                                        <i class="mdi mdi-circle-small"></i> Mesin
                                    </a>
                                </li>
                            @endcan
                           
                            @can('view catproduct')
                                <li>
                                    <a class="{{ isActive($page, 'Kategori Produk') }}"
                                        href="{{ route('catproduct.index') }}">
                                        <i class="mdi mdi-circle-small"></i> Kategori Produk
                                    </a>
                                </li>
                            @endcan
                            @can('view packagings')
                                <li>
                                    <a class="{{ isActive($page, 'Kemasan Produk') }}"
                                        href="{{ route('packagings.index') }}">
                                        <i class="mdi mdi-circle-small"></i> Kemasan Produk
                                    </a>
                                </li>
                            @endcan
                            @can('view brands')
                                <li>
                                    <a class="{{ isActive($page, 'Brand') }}" href="{{ route('brands.index') }}">
                                        <i class="mdi mdi-circle-small"></i> Brands
                                    </a>
                                </li>
                            @endcan
                            @can('view pic')
                                <li>
                                    <a class="{{ isActive($page, 'PIC') }}" href="{{ route('pic.index') }}">
                                        <i class="mdi mdi-circle-small"></i> PIC
                                    </a>
                                </li>
                            @endcan
                            @can('view supplier')
                                <li>
                                    <a class="{{ isActive($page, 'Supplier') }}" href="{{ route('supplier.index') }}">
                                        <i class="mdi mdi-circle-small"></i> Supplier
                                    </a>
                                </li>
                            @endcan
                            @can('view customer')
                                <li>
                                    <a class="{{ isActive($page, 'Customer') }}" href="{{ route('customer.index') }}">
                                        <i class="mdi mdi-circle-small"></i> Customer
                                    </a>
                                </li>
                            @endcan
                          
                        </ul>
                    </li>
                    
                    @can('view materialdetail')
                        <li>
                            <a href="{{ route('materialdetail.index') }}" class="waves-effect {{ isActive($page, 'Detail Bahan Baku') }}">
                                <i class="fa fa-list-alt"></i><span>Detail Bahan Baku</span>
                            </a>
                        </li>
                    @endcan
                @endif


                @if (auth()->user()->hasAnyPermission(['ppic view po', 'ppic view batch', 'ppic weighing']))
                    
                    @can('ppic view po')
                        <li>
                            <a class="waves-effect {{ isActive($page, 'List PO') }}" href="{{ route('ppic.list_po.index') }}">
                                <i class="fa fa-file-text-o"></i><span>List PO</span>
                            </a>
                        </li>
                    @endcan
                    
                    @can('ppic view batch')
                        <li>
                            <a class="waves-effect {{ isActive($page, 'Batch Management') }}" href="{{ route('ppic.batch_po.index') }}">
                                <i class="fa fa-archive"></i><span>Batch Management</span>
                            </a>
                        </li>
                    @endcan

                    @can('ppic weighing')
                        <li>
                            <a class="waves-effect {{ isActive($page, 'Penimbangan') }}" href="{{ route('ppic.weighing.index') }}">
                                <i class="fa fa-balance-scale"></i><span>Penimbangan</span>
                            </a>
                        </li>
                    @endcan

                @endif

                @if (auth()->user()->getRoleNames()->first() === 'Admin IT') 
                    
                    @can('listRnd request sample')
                        <li>
                            <a class="waves-effect {{ isActive($page, 'Request Sample') }}" href="{{ route('request-samples.listRnd') }}">
                                <i class="fa fa-flask"></i><span>Request Sample </span> 
                            </a>
                        </li>
                    @endcan
                @else
                    @can('view request sample')
                        <li>
                            <a class="waves-effect {{ isActive($page, 'Request Sample') }}" href="{{ route('request-samples.index') }}">
                                <i class="fa fa-flask"></i><span>Request Sample</span>
                            </a>
                        </li>
                    @endcan
                    
                    @can('listRnd request sample')
                        <li>
                            <a class="waves-effect {{ isActive($page, 'Request Sample') }}" href="{{ route('request-samples.listRnd') }}">
                                <i class="fa fa-flask"></i><span>Request Sample @if (auth()->user()->getRoleNames()->first() === 'Admin IT') RND @endif</span> 
                            </a>
                        </li>
                    @endcan
                @endif
                    

                @can('view formulation')
                    <li>
                        <a class="waves-effect {{ isActive($page, 'Formulation') }}" href="{{ route('formulation.index') }}">
                            <i class="fa fa-puzzle-piece"></i><span>Formulation</span>
                        </a>
                    </li>
                @endcan

                
                @can('view delivery-note-rnd')
                    <li>
                        <a class="waves-effect {{ isActive($page, ['Surat Jalan', 'Show Delivery Note', 'Edit Delivery Note', 'Add Delivery Note']) }}" href="{{ route('rnd-delivery-note.index') }}">
                            <i class="fa fa-truck"></i><span>Surat Jalan</span>
                        </a>
                    </li>
                @endcan

                @can('view delivery-note-sales')
                    <li>
                        <a class="waves-effect {{ isActive($page, ['Surat Jalan', 'Show Delivery Note', 'Edit Delivery Note', 'Add Delivery Note']) }}" href="{{ route('sales-delivery-note.index') }}">
                            <i class="fa fa-truck"></i><span>Surat Jalan</span>
                        </a>
                    </li>
                @endcan

                 @can('view product')
                    <li>
                        <a class="waves-effect {{ isActive($page, ['Produk']) }}" href="{{ route('product.index') }}">
                            <i class="fa fa-cubes"></i><span>Produk</span>
                        </a>
                    </li>
                @endcan

            </ul>
        </div>
        <div class="clearfix"></div>
    </div> 
</div>