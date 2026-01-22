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
                <!-- Dashboard -->
                <li>
                    <a href="{{ route('admin.dashboard') }}" class="waves-effect {{ isActive($page, 'Dashboard') }}">
                        <i class="ti-home"></i><span>Dashboard</span>
                    </a>
                </li>

                <!-- Master Data Perusahaan -->
                <li class="has_sub">
                    <a href="javascript:void(0);"
                        class="waves-effect {{ isActive($page, ['Perusahaan', 'Divisi', 'Karyawan']) }}">
                        <i class="fa fa-building"></i> <span>Master Perusahaan</span> <span class="pull-right"><i
                                class="mdi mdi-plus"></i></span>
                    </a>
                    <ul class="list-unstyled">
                        <li>
                            <a class="{{ isActive($page, 'Perusahaan') }}" href="{{ route('companies.index') }}">
                                <i class="mdi mdi-circle-small"></i> Perusahaan
                            </a>
                        </li>
                        <li>
                            <a class="{{ isActive($page, 'Divisi') }}" href="{{ route('divisions.index') }}">
                                <i class="mdi mdi-circle-small"></i> Divisi
                            </a>
                        </li>
                        <li>
                            <a class="{{ isActive($page, 'Karyawan') }}" href="{{ route('employees.index') }}">
                                <i class="mdi mdi-circle-small"></i> Karyawan
                            </a>
                        </li>
                    </ul>
                </li>

                <!-- CRM - Customer Relationship Management -->
                <li class="has_sub">
                    <a href="javascript:void(0);"
                        class="waves-effect {{ isActive($page, ['Customer', 'PIC', 'Brand']) }}">
                        <i class="fa fa-users"></i> <span>CRM</span> <span class="pull-right"><i
                                class="mdi mdi-plus"></i></span>
                    </a>
                    <ul class="list-unstyled">
                        <li>
                            <a class="{{ isActive($page, 'Customer') }}" href="{{ route('customers.index') }}">
                                <i class="mdi mdi-circle-small"></i> Customer
                            </a>
                        </li>
                        <li>
                            <a class="{{ isActive($page, 'PIC') }}" href="{{ route('customer-contacts.index') }}">
                                <i class="mdi mdi-circle-small"></i> PIC
                            </a>
                        </li>
                        <li>
                            <a class="{{ isActive($page, 'Brand') }}" href="{{ route('brands.index') }}">
                                <i class="mdi mdi-circle-small"></i> Brand
                            </a>
                        </li>
                    </ul>
                </li>

                 @php
                    $userDivisionCode = auth()->user()->division_code;
                    $userDivisionName = auth()->user()->division_name;
                    $isAdmin = auth()->user()->hasRole('admin');
                @endphp
                
                @if($isAdmin || $userDivisionCode)
                <li class="has_sub">
                    <a href="javascript:void(0);"
                        class="waves-effect {{ isActive($page, ['Request Sample Marketing', 'Review Sample Request', 'Monitoring Sample Request', 'Buat Request Sample', 'Edit Request Sample', 'Detail Request Sample']) }}">
                        <i class="fa fa-flask"></i> <span>Sample Request</span> <span class="pull-right"><i
                                class="mdi mdi-plus"></i></span>
                    </a>
                    <ul class="list-unstyled">
                        @if($userDivisionCode === 'MKT')
                            <li>
                                <a class="{{ isActive($page, 'Request Sample Marketing') }}" href="{{ route('marketing.sample-requests.index') }}">
                                    <i class="mdi mdi-circle-small"></i> Request Sample
                                    <span class="badge badge-warning pull-right" style="font-size: 9px;">MKT</span>
                                </a>
                            </li>
                        @elseif($userDivisionCode === 'RND')
                            <li>
                                <a class="{{ isActive($page, 'Review Sample Request') }}" href="{{ route('rnd.sample-requests.index') }}">
                                    <i class="mdi mdi-circle-small"></i> Review & Approve
                                    <span class="badge badge-success pull-right" style="font-size: 9px;">RND</span>
                                </a>
                            </li>
                        @elseif($isAdmin)
                            <li>
                                <a class="{{ isActive($page, 'Request Sample Marketing') }}" href="{{ route('marketing.sample-requests.index') }}">
                                    <i class="mdi mdi-circle-small"></i> Request Sample
                                    <span class="badge badge-warning pull-right" style="font-size: 9px;">MKT</span>
                                </a>
                            </li>
                            <li>
                                <a class="{{ isActive($page, 'Review Sample Request') }}" href="{{ route('rnd.sample-requests.index') }}">
                                    <i class="mdi mdi-circle-small"></i> Review & Approve
                                    <span class="badge badge-success pull-right" style="font-size: 9px;">RND</span>
                                </a>
                            </li>
                            <li>
                                <a class="{{ isActive($page, 'Monitoring Sample Request') }}" href="{{ route('sample-requests.index') }}">
                                    <i class="mdi mdi-circle-small"></i> Monitoring
                                    <span class="badge badge-info pull-right" style="font-size: 9px;">ALL</span>
                                </a>
                            </li>
                        @elseif($userDivisionCode)
                            <li>
                                <a class="{{ isActive($page, 'Monitoring Sample Request') }}" href="{{ route('sample-requests.index') }}">
                                    <i class="mdi mdi-circle-small"></i> Monitoring
                                    <span class="badge badge-info pull-right" style="font-size: 9px;">{{ $userDivisionCode }}</span>
                                </a>
                            </li>
                        @endif
                    </ul>
                </li>
                @endif

                <!-- R&D - Research & Development -->
                @if($isAdmin || $userDivisionCode === 'RND')
                <li class="has_sub">
                    <a href="javascript:void(0);"
                        class="waves-effect {{ isActive($page, ['Kategori Produk', 'Formulasi Lab', 'Request Pending', 'Prosedur Pembuatan']) }}">
                        <i class="fa fa-lightbulb-o"></i> <span>R&D</span> <span class="pull-right"><i
                                class="mdi mdi-plus"></i></span>
                    </a>
                    <ul class="list-unstyled">
                        <li>
                            <a class="{{ isActive($page, 'Kategori Produk') }}" href="{{ route('product-categories.index') }}">
                                <i class="mdi mdi-circle-small"></i> Kategori Produk
                            </a>
                        </li>
                        <li>
                            <a class="{{ isActive($page, 'Request Pending') }}" href="{{ route('formulas.pending-requests') }}">
                                <i class="mdi mdi-circle-small"></i> Request Pending
                                @php
                                    $pendingCount = \App\Models\SampleRequest::where('status', 'release')
                                        ->whereDoesntHave('formulas')->count();
                                @endphp
                                @if($pendingCount > 0)
                                    <span class="badge badge-danger pull-right" style="font-size: 9px;">{{ $pendingCount }}</span>
                                @endif
                            </a>
                        </li>
                        <li>
                            <a class="{{ isActive($page, 'Formulasi Lab') }}" href="{{ route('formulas.index') }}">
                                <i class="mdi mdi-circle-small"></i> Formulasi Lab
                            </a>
                        </li>
                        <li>
                            <a class="{{ isActive($page, 'Prosedur Pembuatan') }}" href="{{ route('procedures.index') }}">
                                <i class="mdi mdi-circle-small"></i> Prosedur Pembuatan
                            </a>
                        </li>
                    </ul>
                </li>
                @endif

                <!-- Surat Jalan -->
                <li class="has_sub">
                    <a href="javascript:void(0);"
                        class="waves-effect {{ isActive($page, ['Surat Jalan Sampel', 'Feedback Sampel', 'Monitor Surat Jalan Sampel', 'ACC Sampel & BPOM']) }}">
                        <i class="fa fa-truck"></i> <span>Surat Jalan</span> <span class="pull-right"><i
                                class="mdi mdi-plus"></i></span>
                    </a>
                    <ul class="list-unstyled">
                        <li>
                            <a class="{{ isActive($page, 'Surat Jalan Sampel') }}" href="{{ route('delivery-note.index') }}">
                                <i class="mdi mdi-circle-small"></i> Surat Jalan
                            </a>
                        </li>
                        <li>
                            <a class="{{ isActive($page, 'Feedback Sampel') }}" href="{{ route('delivery-note.feedback.index') }}">
                                <i class="mdi mdi-circle-small"></i> Feedback Sample
                            </a>
                        </li>
                        <li>
                            <a class="{{ isActive($page, 'ACC Sampel & BPOM') }}" href="{{ route('marketing.sample-acc-bpom.index') }}">
                                <i class="mdi mdi-circle-small"></i> ACC & BPOM
                            </a>
                        </li>
                        <li>
                            <a class="{{ isActive($page, 'Monitor Surat Jalan Sampel') }}" href="{{ route('delivery-note.monitor.index') }}">
                                <i class="mdi mdi-circle-small"></i> Monitoring
                            </a>
                        </li>
                    </ul>
                </li>

                <!-- Master Bahan & Supplier -->
                <li class="has_sub">
                    <a href="javascript:void(0);"
                        class="waves-effect {{ isActive($page, ['Master Bahan Global', 'Fungsi Bahan', 'Bahan Teknis', 'Supplier', 'INCINAME']) }}">
                        <i class="fa fa-cubes"></i> <span>Master Bahan</span> <span class="pull-right"><i
                                class="mdi mdi-plus"></i></span>
                    </a>
                    <ul class="list-unstyled">
                        <li>
                            <a class="{{ isActive($page, 'Master Bahan Global') }}" href="{{ route('ingredient-master.index') }}">
                                <i class="mdi mdi-circle-small"></i> Master Bahan Global
                            </a>
                        </li>
                        <li>
                            <a class="{{ isActive($page, 'Fungsi Bahan') }}" href="{{ route('ingredient-functions.index') }}">
                                <i class="mdi mdi-circle-small"></i> Fungsi Bahan
                            </a>
                        </li>
                        <li>
                            <a class="{{ isActive($page, 'Bahan Teknis') }}" href="{{ route('ingredients-technical.index') }}">
                                <i class="mdi mdi-circle-small"></i> Bahan Teknis
                            </a>
                        </li>
                        <li>
                            <a class="{{ isActive($page, 'Supplier') }}" href="{{ route('suppliers.index') }}">
                                <i class="mdi mdi-circle-small"></i> Supplier
                            </a>
                        </li>
                        <li>
                            <a class="{{ isActive($page, 'INCINAME') }}" href="{{ route('ingredient-inci-map.index') }}">
                                <i class="mdi mdi-circle-small"></i> INCINAME
                            </a>
                        </li>
                    </ul>
                </li>

                <!-- Master Produksi & Logistik -->
                <li class="has_sub">
                    <a href="javascript:void(0);"
                        class="waves-effect {{ isActive($page, ['Master Kemasan', 'Gudang', 'Mesin Produksi']) }}">
                        <i class="fa fa-industry"></i> <span>Master Produksi</span> <span class="pull-right"><i
                                class="mdi mdi-plus"></i></span>
                    </a>
                    <ul class="list-unstyled">
                        <li>
                            <a class="{{ isActive($page, 'Master Kemasan') }}" href="{{ route('packaging-types.index') }}">
                                <i class="mdi mdi-circle-small"></i> Master Kemasan
                            </a>
                        </li>
                        <li>
                            <a class="{{ isActive($page, 'Gudang') }}" href="{{ route('warehouses.index') }}">
                                <i class="mdi mdi-circle-small"></i> Gudang
                            </a>
                        </li>
                        <li>
                            <a class="{{ isActive($page, 'Mesin Produksi') }}" href="{{ route('resource-machines.index') }}">
                                <i class="mdi mdi-circle-small"></i> Mesin Produksi
                            </a>
                        </li>
                    </ul>
                </li>

                <!-- Manajemen Akses -->
                <li class="has_sub">
                    <a href="javascript:void(0);"
                        class="waves-effect {{ isActive($page, ['Pengguna', 'Peran', 'Izin']) }}">
                        <i class="fa fa-shield"></i> <span>Manajemen Akses</span> <span class="pull-right"><i
                                class="mdi mdi-plus"></i></span>
                    </a>
                    <ul class="list-unstyled">
                        <li>
                            <a class="{{ isActive($page, 'Pengguna') }}" href="{{ route('users.index') }}">
                                <i class="mdi mdi-circle-small"></i> Pengguna
                            </a>
                        </li>
                        <li>
                            <a class="{{ isActive($page, 'Peran') }}" href="{{ route('roles.index') }}">
                                <i class="mdi mdi-circle-small"></i> Peran
                            </a>
                        </li>
                        <li>
                            <a class="{{ isActive($page, 'Izin') }}" href="{{ route('permissions.index') }}">
                                <i class="mdi mdi-circle-small"></i> Izin
                            </a>
                        </li>
                    </ul>
                </li>

            </ul>
        </div>
        <div class="clearfix"></div>
    </div> 
</div>