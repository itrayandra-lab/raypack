<div class="left side-menu">
    <div class="sidebar-inner slimscrollleft">
        <div class="user-details">
            <div class="text-center">
                @if(Auth::user()->employee && Auth::user()->employee->avatar)
                    <img src="{{ getFile(Auth::user()->employee->avatar) }}" alt="" class="img-circle">
                @else
                    <img src="{{ asset('dist/images/users/avatar-1.jpg') }}" alt="" class="img-circle">
                @endif
            </div>
            <div class="user-info">
                <div class="dropdown">
                    <a href="{{ route('users.profil') }}" class="dropdown-toggle">{{ auth()->user()->name }}</a>
                </div>
                <p class="text-muted m-0"><i class="fa fa-lock text-success"></i>
                    {{ auth()->user()->getRoleNames()->first() }}</p>
            </div>
        </div>

        <div id="sidebar-menu">
            <ul>
                <!-- Dashboard -->
                @can('view dashboard')
                <li>
                    <a href="{{ route('admin.dashboard') }}" class="waves-effect {{ isActive($page, 'Dashboard') }}">
                        <i class="ti-home"></i><span>Dashboard</span>
                    </a>
                </li>
                @endcan

                <!-- HR & Struktur -->
                @if(auth()->user()->can('view companies') || auth()->user()->can('view divisions') || auth()->user()->can('view employees'))
                <li class="has_sub">
                    <a href="javascript:void(0);"
                        class="waves-effect {{ isActive($page, ['companies', 'divisions', 'employees', 'Inventaris Karyawan']) }}">
                        <i class="fa fa-building"></i> <span>HR &amp; Struktur</span> <span class="pull-right"><i
                                class="mdi mdi-plus"></i></span>
                    </a>
                    <ul class="list-unstyled">
                        @can('view companies')
                        <li>
                            <a class="{{ isActive($page, 'companies') }}" href="{{ route('companies.index') }}">
                                <i class="mdi mdi-circle-small"></i> Perusahaan
                            </a>
                        </li>
                        @endcan
                        @can('view divisions')
                        <li>
                            <a class="{{ isActive($page, 'divisions') }}" href="{{ route('divisions.index') }}">
                                <i class="mdi mdi-circle-small"></i> Divisi
                            </a>
                        </li>
                        @endcan
                        @can('view employees')
                        <li>
                            <a class="{{ isActive($page, 'employees') }}" href="{{ route('employees.index') }}">
                                <i class="mdi mdi-circle-small"></i> Karyawan
                            </a>
                        </li>
                        <li>
                            <a class="{{ isActive($page, 'Inventaris Karyawan') }}" href="{{ route('employee-inventories.index') }}">
                                <i class="mdi mdi-circle-small"></i> Inventaris Karyawan
                            </a>
                        </li>
                        @endcan
                    </ul>
                </li>
                @endif

                <!-- Atribut & Klasifikasi -->
                @if(auth()->user()->can('view attribute groups') || auth()->user()->can('view attributes'))
                <li class="has_sub">
                    <a href="javascript:void(0);"
                        class="waves-effect {{ isActive($page, ['Master Attribute Group', 'Master Attribute']) }}">
                        <i class="fa fa-tags"></i> <span>Atribut &amp; Klasifikasi</span> <span class="pull-right"><i
                                class="mdi mdi-plus"></i></span>
                    </a>
                    <ul class="list-unstyled">
                        @if(auth()->user()->can('view attribute groups'))
                        <li>
                            <a class="{{ isActive($page, 'Master Attribute Group') }}" href="{{ route('attribute-groups.index') }}">
                                <i class="mdi mdi-circle-small"></i> Attribute Group
                            </a>
                        </li>
                        @endif
                        @if(auth()->user()->can('view attributes'))
                        <li>
                            <a class="{{ isActive($page, 'Master Attribute') }}" href="{{ route('attributes.index') }}">
                                <i class="mdi mdi-circle-small"></i> Attribute
                            </a>
                        </li>
                        @endif
                    </ul>
                </li>
                @endif

                <!-- Basis Data -->
                @if(auth()->user()->can('view ingredient master') || auth()->user()->can('view ingredient functions') || auth()->user()->can('view ingredients technical') || auth()->user()->can('view suppliers') || auth()->user()->can('view ingredient inci map') || auth()->user()->can('view packaging types') || auth()->user()->can('view warehouses') || auth()->user()->can('view resource machines'))
                <li class="has_sub">
                    <a href="javascript:void(0);"
                        class="waves-effect {{ isActive($page, ['Master Bahan Global', 'Fungsi Bahan', 'Bahan Teknis', 'Supplier', 'INCINAME', 'Master Kemasan', 'Kemasan', 'Gudang', 'Mesin Produksi']) }}">
                        <i class="fa fa-database"></i> <span>Basis Data</span> <span class="pull-right"><i
                                class="mdi mdi-plus"></i></span>
                    </a>
                    <ul class="list-unstyled">
                        @if(auth()->user()->can('view suppliers'))
                        <li class="sidebar-label">SRM</li>
                        @endif
                        @can('view suppliers')
                        <li>
                            <a class="{{ isActive($page, 'view suppliers') }}" href="{{ route('suppliers.index') }}">
                                <i class="mdi mdi-circle-small"></i> Supplier
                            </a>
                        </li>
                        @endcan
                        @if(auth()->user()->can('view ingredient master') || auth()->user()->can('view ingredient functions') || auth()->user()->can('view ingredients technical') || auth()->user()->can('view suppliers'))
                        <li class="sidebar-label">Bahan</li>
                        @endif
                        @can('view ingredient master')
                        <li>
                            <a class="{{ isActive($page, 'Master Bahan Global') }}" href="{{ route('ingredient-master.index') }}">
                                <i class="mdi mdi-circle-small"></i> Master Bahan
                            </a>
                        </li>
                        @endcan
                        @can('view ingredients technical')
                        <li>
                            <a class="{{ isActive($page, 'Bahan Teknis') }}" href="{{ route('ingredients-technical.index') }}">
                                <i class="mdi mdi-circle-small"></i> Bahan Teknis
                            </a>
                        </li>
                        @endcan
                        @can('view ingredient functions')
                        <li>
                            <a class="{{ isActive($page, 'Fungsi Bahan') }}" href="{{ route('ingredient-functions.index') }}">
                                <i class="mdi mdi-circle-small"></i> Fungsi Bahan
                            </a>
                        </li>
                        @endcan
                       
                        @can('view packaging types')
                        <li class="sidebar-label">Kemasan</li>
                        @endcan
                        @can('view packaging types')
                        <li>
                            <a class="{{ isActive($page, 'Master Kemasan') }}" href="{{ route('packaging-master.index') }}">
                                <i class="mdi mdi-circle-small"></i> Master Kemasan
                            </a>
                        </li>
                        @endcan
                        @can('view packaging types')
                        <li>
                            <a class="{{ isActive($page, 'Kemasan') }}" href="{{ route('packaging-types.index') }}">
                                <i class="mdi mdi-circle-small"></i> Kemasan
                            </a>
                        </li>
                        @endcan
                        @if(auth()->user()->can('view warehouses') || auth()->user()->can('view resource machines'))
                        <li class="sidebar-label">Logistik</li>
                        @endif
                        @can('view warehouses')
                        <li>
                            <a class="{{ isActive($page, 'Gudang') }}" href="{{ route('warehouses.index') }}">
                                <i class="mdi mdi-circle-small"></i> Gudang
                            </a>
                        </li>
                        @endcan
                        @can('view resource machines')
                        <li>
                            <a class="{{ isActive($page, 'Mesin Produksi') }}" href="{{ route('resource-machines.index') }}">
                                <i class="mdi mdi-circle-small"></i> Mesin Produksi
                            </a>
                        </li>
                        @endcan
                    </ul>
                </li>
                @endif

                <!-- Data Produk -->
                @if(auth()->user()->can('view product categories') || auth()->user()->can('view products'))
                <li class="has_sub">
                    <a href="javascript:void(0);"
                        class="waves-effect {{ isActive($page, ['Kategori Produk', 'Produk']) }}">
                        <i class="fa fa-cube"></i> <span>Data Produk</span> <span class="pull-right"><i
                                class="mdi mdi-plus"></i></span>
                    </a>
                    <ul class="list-unstyled">
                        @can('view product categories')
                        <li>
                            <a class="{{ isActive($page, 'Kategori Produk') }}" href="{{ route('product-categories.index') }}">
                                <i class="mdi mdi-circle-small"></i> Kategori Produk
                            </a>
                        </li>
                        @endcan
                        @can('view products')
                        <li>
                            <a class="{{ isActive($page, 'Produk') }}" href="{{ route('products.index') }}">
                                <i class="mdi mdi-circle-small"></i> Produk
                            </a>
                        </li>
                        @endcan
                    </ul>
                </li>
                @endif

                <!-- CRM - Customer Relationship Management -->
                @if(auth()->user()->can('view customers') || auth()->user()->can('view customer contacts') || auth()->user()->can('view brands'))
                <li class="has_sub">
                    <a href="javascript:void(0);"
                        class="waves-effect {{ isActive($page, ['Customer', 'PIC', 'Brand']) }}">
                        <i class="fa fa-users"></i> <span>CRM</span> <span class="pull-right"><i
                                class="mdi mdi-plus"></i></span>
                    </a>
                    <ul class="list-unstyled">
                        @can('view customers')
                        <li>
                            <a class="{{ isActive($page, 'Customer') }}" href="{{ route('customers.index') }}">
                                <i class="mdi mdi-circle-small"></i> Customer
                            </a>
                        </li>
                        @endcan
                        @can('view customer contacts')
                        <li>
                            <a class="{{ isActive($page, 'PIC') }}" href="{{ route('customer-contacts.index') }}">
                                <i class="mdi mdi-circle-small"></i> PIC
                            </a>
                        </li>
                        @endcan
                        @can('view brands')
                        <li>
                            <a class="{{ isActive($page, 'Brand') }}" href="{{ route('brands.index') }}">
                                <i class="mdi mdi-circle-small"></i> Brand
                            </a>
                        </li>
                        @endcan
                    </ul>
                </li>
                @endif

                @php
                    $userDivisionCode = auth()->user()->division_code;
                    $userDivisionName = auth()->user()->division_name;
                    $isAdmin = auth()->user()->hasRole('admin');
                @endphp
                
                <!-- Sample Request -->
                @if(auth()->user()->can('view marketing sample requests') || auth()->user()->can('view rnd sample requests') || auth()->user()->can('monitoring all sample requests'))
                <li class="has_sub">
                    <a href="javascript:void(0);"
                        class="waves-effect {{ isActive($page, ['Sample Request Marketing', 'Review Sample Request', 'Monitoring Sample Request', 'Buat Sample Request', 'Edit Sample Request', 'Detail Sample Request']) }}">
                        <i class="fa fa-flask"></i> <span>Sample Request</span> <span class="pull-right"><i
                                class="mdi mdi-plus"></i></span>
                    </a>
                    <ul class="list-unstyled">
                        @can('view marketing sample requests')
                        <li>
                            <a class="{{ isActive($page, 'Sample Request Marketing') }}" href="{{ route('marketing.sample-requests.index') }}">
                                <i class="mdi mdi-circle-small"></i> Sample Request
                                <span class="badge badge-warning pull-right" style="font-size: 9px;">MKT</span>
                            </a>
                        </li>
                        @endcan
                        @can('view rnd sample requests')
                        <li>
                            <a class="{{ isActive($page, 'Review Sample Request') }}" href="{{ route('rnd.sample-requests.index') }}">
                                <i class="mdi mdi-circle-small"></i> Review & Approve
                                <span class="badge badge-success pull-right" style="font-size: 9px;">RND</span>
                            </a>
                        </li>
                        @endcan
                        @can('monitoring all sample requests')
                        <li>
                            <a class="{{ isActive($page, 'Monitoring Sample Request') }}" href="{{ route('sample-requests.index') }}">
                                <i class="mdi mdi-circle-small"></i> Monitoring
                                <span class="badge badge-info pull-right" style="font-size: 9px;">{{ $userDivisionCode }}</span>
                            </a>
                        </li>
                        @endcan
                    </ul>
                </li>
                @endif

                <!-- R&D - Research & Development -->
                @if(auth()->user()->can('view pending requests') || auth()->user()->can('view formulas') || auth()->user()->can('view procedures') || auth()->user()->can('view formulation verification') || auth()->user()->can('monitoring formulas') || auth()->user()->can('ppic.formula-revision.view') || auth()->user()->can('view rnd expired products') || auth()->user()->can('view stability'))
                <li class="has_sub">
                    <a href="javascript:void(0);"
                        class="waves-effect {{ isActive($page, ['Formulasi Lab', 'Request Pending', 'Prosedur Pembuatan', 'PPIC - Revisi Formulasi', 'Expired Product', 'Stability Test']) }}">
                        <i class="fa fa-lightbulb-o"></i> <span>R&D</span> <span class="pull-right"><i
                                class="mdi mdi-plus"></i></span>
                    </a>
                    <ul class="list-unstyled">
                        @can('view pending requests')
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
                        @endcan
                        @can('view formulas')
                        <li>
                            <a class="{{ isActive($page, 'Formulasi Lab') }}" href="{{ route('formulas.index') }}">
                                <i class="mdi mdi-circle-small"></i> Formulasi Lab
                            </a>
                        </li>
                        @endcan
                        @can('view formula specifications')
                        <li>
                            <a class="{{ isActive($page, 'Spesifikasi Formulasi') }}" href="{{ route('formula-specifications.index') }}">
                                <i class="mdi mdi-circle-small"></i> Spesifikasi Formulasi
                            </a>
                        </li>
                        @endcan
                        @can('view procedures')
                        <li>
                            <a class="{{ isActive($page, 'Prosedur Pembuatan') }}" href="{{ route('procedures.index') }}">
                                <i class="mdi mdi-circle-small"></i> Prosedur Pembuatan
                            </a>
                        </li>
                        @endcan
                        @can('view formulation verification')
                        <li>
                            <a class="{{ isActive($page, 'Verifikasi Formulasi') }}" href="{{ route('formulation-verification.index') }}">
                                <i class="mdi mdi-circle-small"></i> Verifikasi Formulasi
                            </a>
                        </li>
                        @endcan
                        @can('ppic.formula-revision.view')
                        <li>
                            <a class="{{ isActive($page, 'PPIC - Revisi Formulasi') }}" href="{{ route('ppic.formula-revision.index') }}">
                                <i class="mdi mdi-circle-small"></i> Revisi Formulasi
                                @php
                                    $pendingRevisi = \App\Models\PpicFormulaRevision::where('status', 'pending')->count();
                                @endphp
                                @if($pendingRevisi > 0)
                                    <span class="badge badge-warning pull-right" style="font-size:9px;">{{ $pendingRevisi }}</span>
                                @endif
                            </a>
                        </li>
                        @endcan
                        @can('monitoring formulas')
                        <li>
                            <a class="{{ isActive($page, 'Monitoring') }}" href="{{ route('monitoring-rnd.index') }}">
                                <i class="mdi mdi-circle-small"></i> Monitoring
                            </a>
                        </li>
                        @endcan
                        @can('view rnd expired products')
                        <li>
                            <a class="{{ isActive($page, 'Expired Product') }}" href="{{ route('expired-products.index') }}">
                                <i class="mdi mdi-circle-small"></i> Expired Product
                            </a>
                        </li>
                        @endcan
                        @can('view stability')
                        <li>
                            <a class="{{ isActive($page, 'Stability Test') }}" href="{{ route('stability-headers.index') }}">
                                <i class="mdi mdi-circle-small"></i> Stability Test
                            </a>
                        </li>
                        @endcan
                    </ul>
                </li>
                @endif

                <!-- Surat Jalan Sampel -->
                @if(auth()->user()->can('view delivery notes') || auth()->user()->can('view sample feedback') || auth()->user()->can('view delivery monitoring'))
                <li class="has_sub">
                    <a href="javascript:void(0);"
                        class="waves-effect {{ isActive($page, ['Surat Jalan Sampel', 'Feedback Sampel', 'Monitor Surat Jalan Sampel']) }}">
                        <i class="fa fa-flask"></i> <span>Surat Jalan Sampel</span> <span class="pull-right"><i
                                class="mdi mdi-plus"></i></span>
                    </a>
                    <ul class="list-unstyled">
                        @can('view delivery notes')
                        <li>
                            <a class="{{ isActive($page, 'Surat Jalan Sampel') }}" href="{{ route('delivery-note.index') }}">
                                <i class="mdi mdi-circle-small"></i> Surat Jalan Sampel
                            </a>
                        </li>
                        @endcan
                        @can('view sample feedback')
                        <li>
                            <a class="{{ isActive($page, 'Feedback Sampel') }}" href="{{ route('delivery-note.feedback.index') }}">
                                <i class="mdi mdi-circle-small"></i> Feedback Sample
                            </a>
                        </li>
                        @endcan
                        @can('view delivery monitoring')
                        <li>
                            <a class="{{ isActive($page, 'Monitor Surat Jalan Sampel') }}" href="{{ route('delivery-note.monitor.index') }}">
                                <i class="mdi mdi-circle-small"></i> Monitoring
                            </a>
                        </li>
                        @endcan
                    </ul>
                </li>
                @endif

                <!-- Acuan Regulasi -->
                @if(auth()->user()->can('view prototype requests') || auth()->user()->can('view product approvals') || auth()->user()->can('view guidance') || auth()->user()->can('view halal'))
                <li class="has_sub">
                    <a href="javascript:void(0);"
                        class="waves-effect {{ isActive($page, ['Permintaan Prototype', 'Product Approval', 'Guidance Kemasan', 'Halal Produk & BB']) }}">
                        <i class="fa fa-gavel"></i> <span>Acuan Regulasi</span> <span class="pull-right"><i
                                class="mdi mdi-plus"></i></span>
                    </a>
                    <ul class="list-unstyled">
                        @can('view prototype requests')
                        <li>
                            <a class="{{ isActive($page, 'Permintaan Prototype') }}" href="{{ route('prototype-requests.index') }}">
                                <i class="mdi mdi-circle-small"></i> Pengajuan Prototipe
                            </a>
                        </li>
                        @endcan
                        @can('view product approvals')
                        <li>
                            <a class="{{ isActive($page, 'Product Approval') }}" href="{{ route('product-approvals.index') }}">
                                <i class="mdi mdi-circle-small"></i> Product Approval
                            </a>
                        </li>
                        @endcan
                        @can('view guidance')
                        <li>
                            <a class="{{ isActive($page, 'Guidance Kemasan') }}" href="{{ route('marketing.guidance.index') }}">
                                <i class="mdi mdi-circle-small"></i> Guidance Kemasan
                            </a>
                        </li>
                        @endcan
                        @can('view halal')
                        <li>
                            <a class="{{ isActive($page, 'Halal Produk & BB') }}" href="{{ route('halal.index') }}">
                                <i class="mdi mdi-circle-small"></i> Halal Produk &amp; BB
                            </a>
                        </li>
                        @endcan
                    </ul>
                </li>
                @endif

                <!-- Product Costing -->
                @if(auth()->user()->can('view hpp calculations') || auth()->user()->can('create hpp calculations') || auth()->user()->can('view quotations') || auth()->user()->can('create quotations') || auth()->user()->can('edit quotations') || auth()->user()->can('approve quotations') || auth()->user()->can('manage costing parameters') || auth()->user()->can('view raw prices') || auth()->user()->can('view customer request price formulas') || auth()->user()->can('view price requests'))
                <li class="has_sub">
                    <a href="javascript:void(0);"
                        class="waves-effect {{ isActive($page, ['Perhitungan HPP', 'Hitung HPP', 'Detail HPP', 'Quotation', 'Buat Quotation', 'Parameter Biaya', 'Harga Produk', 'Formulasi CRP', 'Permintaan Harga']) }}">
                        <i class="fa fa-calculator"></i> <span>Manajemen Biaya</span>
                        <span class="pull-right"><i class="mdi mdi-plus"></i></span>
                    </a>
                    <ul class="list-unstyled">
                        @can('view customer request price formulas')
                        <li>
                            <a class="{{ isActive($page, 'Formulasi CRP') }}" href="{{ route('formulas-crp.index') }}">
                                <i class="mdi mdi-circle-small"></i> Formulasi CRP
                            </a>
                        </li>
                        @endcan
                        @if(auth()->user()->can('view hpp calculations') || auth()->user()->can('create hpp calculations'))
                        <li>
                            <a class="{{ isActive($page, ['Perhitungan HPP', 'Detail HPP']) }}" href="{{ route('costing.hpp-calculations.index') }}">
                                <i class="mdi mdi-circle-small"></i> Perhitungan HPP
                            </a>
                        </li>
                        @endif
                        @if(auth()->user()->can('view quotations') || auth()->user()->can('create quotations') || auth()->user()->can('edit quotations') || auth()->user()->can('approve quotations'))
                        <li>
                            <a class="{{ isActive($page, ['Quotation', 'Buat Quotation']) }}" href="{{ route('costing.quotations.index') }}">
                                <i class="mdi mdi-circle-small"></i> Quotation
                            </a>
                        </li>
                        @endif
                        @can('view price requests')
                        <li>
                            <a class="{{ isActive($page, 'Permintaan Harga') }}" href="{{ route('costing.price-requests.index') }}">
                                <i class="mdi mdi-circle-small"></i> Permintaan Harga
                            </a>
                        </li>
                        @endcan
                        @can('manage costing parameters')
                        <li>
                            <a class="{{ isActive($page, 'Parameter Biaya') }}" href="{{ route('costing.parameters.index') }}">
                                <i class="mdi mdi-circle-small"></i> Parameter Biaya
                            </a>
                        </li>
                        @endcan
                        @can('view raw prices')
                        <li>
                            <a class="{{ isActive($page, 'Harga Produk') }}" href="{{ route('prices.index', ['tab' => 'produk-jadi']) }}">
                                <i class="mdi mdi-circle-small"></i> Harga Produk
                            </a>
                        </li>
                        @endcan
                    </ul>
                </li>
                @endif

                <!-- Finance -->
                @if(auth()->user()->can('view purchase orders in') || auth()->user()->can('view purchase orders out') || auth()->user()->can('view invoices') || auth()->user()->can('view converters') || auth()->user()->can('view cash flows') || auth()->user()->can('view raw prices'))
                    <li class="has_sub">
                        <a href="javascript:void(0);"
                            class="waves-effect {{ isActive($page, ['Purchase Order In','Purchase Order Out','Kurs','Cash Flow','Raw Harga']) }}">
                            <i class="fa fa-money"></i> <span>Finance</span>
                            <span class="pull-right"><i class="mdi mdi-plus"></i></span>
                        </a>
                        <ul class="list-unstyled">

                            @can('view purchase orders in')
                            <li>
                                <a class="{{ isActive($page, 'Purchase Order In') }}" href="{{ route('purchase-orders-in.index') }}">
                                    <i class="mdi mdi-circle-small"></i> Purchase Order
                                </a>
                            </li>
                            @endcan

                            {{-- @can('view purchase orders out')
                            <li>
                                <a class="{{ isActive($page, 'Purchase Order Out') }}" href="{{ route('purchase-orders-out.index') }}">
                                    <i class="mdi mdi-circle-small"></i> Purchase Order Out
                                </a>
                            </li>
                            @endcan --}}

                            @can('view invoices')
                            <li>
                                <a class="{{ isActive($page, 'Daftar Invoice') }}" href="{{ route('invoices.index') }}">
                                    <i class="mdi mdi-circle-small"></i> Invoice
                                </a>
                            </li>
                            @endcan

                            @can('view converters')
                            <li>
                                <a class="{{ isActive($page, 'Kurs') }}" href="{{ route('converters.index') }}">
                                    <i class="mdi mdi-circle-small"></i> Kurs
                                </a>
                            </li>
                            @endcan

                            @can('view cash flows')
                            <li>
                                <a class="{{ isActive($page, 'Cash Flow') }}" href="{{ route('cash-flows.index') }}">
                                    <i class="mdi mdi-circle-small"></i> Cash Flow
                                </a>
                            </li>
                            @endcan

                            @can('view raw prices')
                            <li>
                                <a class="{{ isActive($page, 'Raw Harga') }}" href="{{ route('prices.index') }}">
                                    <i class="mdi mdi-circle-small"></i> Raw Harga
                                </a>
                            </li>
                            @endcan

                        </ul>
                    </li>
                @endif

                <!-- Surat Jalan -->
                @can('view surat jalan')
                <li class="has_sub">
                    <a href="javascript:void(0);"
                        class="waves-effect {{ isActive($page, ['Surat Jalan Pengiriman', 'Surat Jalan Pengiriman - Buat']) }}">
                        <i class="fa fa-truck"></i> <span>Surat Jalan</span> <span class="pull-right"><i
                                class="mdi mdi-plus"></i></span>
                    </a>
                    <ul class="list-unstyled">
                        <li>
                            <a class="{{ isActive($page, 'Surat Jalan Pengiriman') }}" href="{{ route('surat-jalan.index') }}">
                                <i class="mdi mdi-circle-small"></i> Surat Jalan
                            </a>
                        </li>
                    </ul>
                </li>
                @endcan

                {{-- <!-- Purchasing -->
                @can('view purchase orders')
                <li class="has_sub">
                    <a href="javascript:void(0);"
                        class="waves-effect {{ isActive($page, ['PO Bahan Baku', 'PO Kemasan']) }}">
                        <i class="fa fa-shopping-cart"></i> <span>Purchasing</span> <span class="pull-right"><i
                                class="mdi mdi-plus"></i></span>
                    </a>
                    <ul class="list-unstyled">
                        <li>
                            <a class="{{ isActive($page, 'PO Bahan Baku') }}" href="{{ route('purchasing.ingredients.index') }}">
                                <i class="mdi mdi-circle-small"></i> PO Bahan Baku
                            </a>
                        </li>
                        <li>
                            <a class="{{ isActive($page, 'PO Kemasan') }}" href="{{ route('purchasing.packaging.index') }}">
                                <i class="mdi mdi-circle-small"></i> PO Kemasan
                            </a>
                        </li>
                    </ul>
                </li>
                @endcan --}}

                <!-- Registrasi -->
                @if(auth()->user()->can('view tracking notifications') || auth()->user()->can('view formulation inciname') || auth()->user()->can('view bpom') || auth()->user()->can('view hki'))
                <li class="has_sub">
                    <a href="javascript:void(0);"
                        class="waves-effect {{ isActive($page, ['Tracking/Notif', 'Formulasi Inciname', 'Cek Inciname Manual', 'BPOM', 'Registrasi HKI', 'Pengajuan HKI', 'Detail Registrasi HKI']) }}">
                        <i class="fa fa-file-text"></i> <span>Registrasi</span> <span class="pull-right"><i
                                class="mdi mdi-plus"></i></span>
                    </a>
                    <ul class="list-unstyled">
                        @can('view tracking notifications')
                        <li>
                            <a class="{{ isActive($page, 'Tracking/Notif') }}" href="{{ route('registration.tracking-notification.index') }}">
                                <i class="mdi mdi-circle-small"></i> Tracking/Notif
                            </a>
                        </li>
                        @endcan
                        @can('view formulation inciname')
                        <li>
                            <a class="{{ isActive($page, 'Formulasi Inciname') }}" href="{{ route('registration.formulation-inciname.index') }}">
                                <i class="mdi mdi-circle-small"></i> Formulasi Inciname
                            </a>
                        </li>
                        @endcan
                        @can('view bpom')
                        <li>
                            <a class="{{ isActive($page, ['Registrasi BPOM', 'Pengajuan BPOM', 'Detail BPOM', 'Edit BPOM']) }}" href="{{ route('marketing.bpom.index') }}">
                                <i class="mdi mdi-circle-small"></i> Registrasi BPOM
                            </a>
                        </li>
                        @endcan
                        @can('view hki')
                        <li>
                            <a class="{{ isActive($page, ['Registrasi HKI', 'Pengajuan HKI', 'Detail Registrasi HKI']) }}" href="{{ route('registration.hki.index') }}">
                                <i class="mdi mdi-circle-small"></i> Registrasi HKI
                            </a>
                        </li>
                        @endcan
                    </ul>
                </li>
                @endif

                {{-- <!-- Gudang -->
                @if(auth()->user()->can('view penerimaan barang'))
                <li class="has_sub">
                    <a href="javascript:void(0);"
                        class="waves-effect {{ isActive($page, ['Gudang Bahan Baku', 'Gudang Kemasan', 'Gudang Produk Jadi', 'Penerimaan Barang', 'Detail Penerimaan Barang', 'Buat Penerimaan Barang', 'Edit Penerimaan Barang']) }}">
                        <i class="fa fa-archive"></i> <span>Gudang</span> <span class="pull-right"><i class="mdi mdi-plus"></i></span>
                    </a>
                    <ul class="list-unstyled">
                        <li>
                            <a class="{{ isActive($page, 'Gudang Bahan Baku') }}" href="{{ route('penerimaan-barang.index') }}?destination=Gudang+Bahan+Baku">
                                <i class="mdi mdi-circle-small"></i> Bahan Baku
                            </a>
                        </li>
                        <li>
                            <a class="{{ isActive($page, 'Gudang Kemasan') }}" href="{{ route('penerimaan-barang.index') }}?destination=Gudang+Kemasan">
                                <i class="mdi mdi-circle-small"></i> Bahan Pengemas
                            </a>
                        </li>
                        <li>
                            <a class="{{ isActive($page, 'Gudang Produk Jadi') }}" href="{{ route('penerimaan-barang.index') }}?destination=Gudang+Produk+Jadi">
                                <i class="mdi mdi-circle-small"></i> Gudang Produk Jadi
                            </a>
                        </li>
                        <li>
                            <a class="{{ isActive($page, 'Penerimaan Barang') }}" href="{{ route('penerimaan-barang.index') }}">
                                <i class="mdi mdi-circle-small"></i> Penerimaan Barang
                            </a>
                        </li>
                    </ul>
                </li>
                @endif --}}

                <!-- Purchasing -->
                @if(auth()->user()->can('view purchase requests') || auth()->user()->can('view procurement orders') || auth()->user()->can('view po product'))
                <li class="has_sub">
                    <a href="javascript:void(0);"
                        class="waves-effect {{ isActive($page, ['Permintaan Pembelian', 'Pesanan Pembelian']) }}">
                        <i class="fa fa-shopping-cart"></i> <span>Purchasing</span> <span class="pull-right"><i
                                class="mdi mdi-plus"></i></span>
                    </a>
                    <ul class="list-unstyled">
                        @can('view purchase requests')
                        <li>
                            <a class="{{ isActive($page, 'Permintaan Pembelian') }}" href="{{ route('purchase-requests.index') }}">
                                <i class="mdi mdi-circle-small"></i> Permintaan Pembelian
                            </a>
                        </li>
                        @endcan
                        @can('view procurement orders')
                        <li>
                            <a class="{{ isActive($page, 'Pesanan Pembelian') }}" href="{{ route('procurement-orders.index') }}">
                                <i class="mdi mdi-circle-small"></i> Pesanan Pembelian
                                @php $returCount = \App\Models\ReturBarang::whereHas('procurementOrder', fn($q) => $q->where('status','Return'))->whereDate('created_at', '>=', now()->subDays(7))->count(); @endphp
                                @if($returCount > 0)
                                    <span class="badge badge-warning" style="margin-left:4px">{{ $returCount }}</span>
                                @endif
                            </a>
                        </li>
                        @endcan
                        <li class="sidebar-label">Referensi Data</li>
                        @can('view po product')
                        <li>
                            <a class="{{ isActive($page, 'PO Produk') }}" href="{{ route('po-produk.index') }}">
                                <i class="mdi mdi-circle-small"></i> PO Produk
                            </a>
                        </li>
                        @endcan
                    </ul>
                </li>
                @endif
                
                <!-- Gudang Bahan Baku -->
                @canany(['wh-ing.purchase.view', 'wh-ing.stock.view', 'wh-ing.stock.release', 'wh-ing.return.view'])
                <li class="has_sub">
                    <a href="javascript:void(0);"
                        class="waves-effect {{ isActive($page, ['Gudang Bahan Baku - Pembelian', 'Gudang Bahan Baku - Stok', 'Gudang Bahan Baku - Status Item Stok', 'Gudang Bahan Baku - Pengeluaran', 'Gudang Bahan Baku - Retur Barang']) }}">
                        <i class="fa fa-inbox"></i> <span>Gudang Bahan Baku</span> <span class="pull-right"><i class="mdi mdi-plus"></i></span>
                    </a>
                    <ul class="list-unstyled">
                        @can('wh-ing.purchase.view')
                        <li>
                            <a class="{{ isActive($page, 'Gudang Bahan Baku - Pembelian') }}" href="{{ route('warehouse.gudang-bb.pembelian') }}">
                                <i class="mdi mdi-circle-small"></i> Pembelian
                            </a>
                        </li>
                        @endcan
                        @can('wh-ing.stock.view')
                        <li>
                            <a class="{{ isActive($page, 'Gudang Bahan Baku - Stok') }}" href="{{ route('warehouse.gudang-bb.index') }}">
                                <i class="mdi mdi-circle-small"></i> Stok
                            </a>
                        </li>
                        <li>
                            <a class="{{ isActive($page, 'Gudang Bahan Baku - Status Item Stok') }}" href="{{ route('warehouse.gudang-bb.stock-condition') }}">
                                <i class="mdi mdi-circle-small"></i> Status Item Stok
                            </a>
                        </li>
                        @endcan
                        @can('wh-ing.stock.release')
                        <li>
                            <a class="{{ isActive($page, 'Gudang Bahan Baku - Pengeluaran') }}" href="{{ route('warehouse.gudang-bb.pengeluaran') }}">
                                <i class="mdi mdi-circle-small"></i> Pengeluaran
                            </a>
                        </li>
                        @endcan
                        @can('wh-ing.return.view')
                        <li>
                            <a class="{{ isActive($page, 'Gudang Bahan Baku - Retur Barang') }}" href="{{ route('warehouse.retur-barang.index') }}">
                                <i class="mdi mdi-circle-small"></i> Retur Barang
                            </a>
                        </li>
                        @endcan
                    </ul>
                </li>
                @endcanany

                <!-- Gudang Bahan Pengemas -->
                @canany(['wh-bk.purchase.view', 'wh-bk.stock.view', 'wh-bk.stock.release', 'wh-bk.return.view'])
                <li class="has_sub">
                    <a href="javascript:void(0);"
                        class="waves-effect {{ isActive($page, ['Gudang Bahan Pengemas - Pembelian', 'Gudang Bahan Pengemas - Stok', 'Gudang Bahan Pengemas - Status Item Stok', 'Gudang Bahan Pengemas - Pengeluaran', 'Gudang Bahan Pengemas - Retur Barang']) }}">
                        <i class="fa fa-cube"></i> <span>Gudang Pengemas</span> <span class="pull-right"><i class="mdi mdi-plus"></i></span>
                    </a>
                    <ul class="list-unstyled">
                        @can('wh-bk.purchase.view')
                        <li>
                            <a class="{{ isActive($page, 'Gudang Bahan Pengemas - Pembelian') }}" href="{{ route('warehouse.gudang-bk.pembelian') }}">
                                <i class="mdi mdi-circle-small"></i> Pembelian
                            </a>
                        </li>
                        @endcan
                        @can('wh-bk.stock.view')
                        <li>
                            <a class="{{ isActive($page, 'Gudang Bahan Pengemas - Stok') }}" href="{{ route('warehouse.gudang-bk.index') }}">
                                <i class="mdi mdi-circle-small"></i> Stok
                            </a>
                        </li>
                        <li>
                            <a class="{{ isActive($page, 'Gudang Bahan Pengemas - Status Item Stok') }}" href="{{ route('warehouse.gudang-bk.stock-condition') }}">
                                <i class="mdi mdi-circle-small"></i> Status Item Stok
                            </a>
                        </li>
                        @endcan
                        @can('wh-bk.stock.release')
                        <li>
                            <a class="{{ isActive($page, 'Gudang Bahan Pengemas - Pengeluaran') }}" href="{{ route('warehouse.gudang-bk.pengeluaran') }}">
                                <i class="mdi mdi-circle-small"></i> Pengeluaran
                            </a>
                        </li>
                        @endcan
                        @can('wh-bk.return.view')
                        <li>
                            <a class="{{ isActive($page, 'Gudang Bahan Pengemas - Retur Barang') }}" href="{{ route('warehouse.retur-barang-kemasan.index') }}">
                                <i class="mdi mdi-circle-small"></i> Retur Barang
                            </a>
                        </li>
                        @endcan
                    </ul>
                </li>
                @endcanany

                <!-- Gudang Produk Jadi -->
                @canany(['gudang-pj.receiving.view', 'gudang-pj.stock.view', 'gudang-pj.release'])
                <li class="has_sub">
                    <a href="javascript:void(0);"
                        class="waves-effect {{ isActive($page, ['Gudang Produk Jadi - Stok', 'Gudang Produk Jadi - Pengeluaran', 'Gudang Produk Jadi - Penerimaan', 'Gudang Produk Jadi - Detail Penerimaan']) }}">
                        <i class="fa fa-archive"></i> <span>Gudang Produk Jadi</span> <span class="pull-right"><i class="mdi mdi-plus"></i></span>
                    </a>
                    <ul class="list-unstyled">
                        @can('gudang-pj.receiving.view')
                        <li>
                            <a class="{{ isActive($page, 'Gudang Produk Jadi - Penerimaan') }}" href="{{ route('warehouse.gudang-pj.receiving') }}">
                                <i class="mdi mdi-circle-small"></i> Penerimaan
                            </a>
                        </li>
                        @endcan
                        @can('gudang-pj.stock.view')
                        <li>
                            <a class="{{ isActive($page, 'Gudang Produk Jadi - Stok') }}" href="{{ route('warehouse.gudang-pj.index') }}">
                                <i class="mdi mdi-circle-small"></i> Stok
                            </a>
                        </li>
                        @endcan
                        @can('gudang-pj.release')
                        <li>
                            <a class="{{ isActive($page, 'Gudang Produk Jadi - Pengeluaran') }}" href="{{ route('warehouse.gudang-pj.pengeluaran') }}">
                                <i class="mdi mdi-circle-small"></i> Pengeluaran
                            </a>
                        </li>
                        @endcan
                    </ul>
                </li>
                @endcanany

                <!-- Gudang Ruahan -->
                @if(auth()->user()->can('gudang-ruahan.view'))
                <li class="has_sub">
                    <a href="javascript:void(0);"
                        class="waves-effect {{ isActive($page, ['Gudang Ruahan - Stok', 'Gudang Ruahan - Pengeluaran']) }}">
                        <i class="fa fa-tasks"></i> <span>Gudang Ruahan</span> <span class="pull-right"><i class="mdi mdi-plus"></i></span>
                    </a>
                    <ul class="list-unstyled">
                        <li>
                            <a class="{{ isActive($page, 'Gudang Ruahan - Stok') }}" href="{{ route('warehouse.gudang-ruahan.index') }}">
                                <i class="mdi mdi-circle-small"></i> Stok
                            </a>
                        </li>
                        <li>
                            <a class="{{ isActive($page, 'Gudang Ruahan - Pengeluaran') }}" href="{{ route('warehouse.gudang-ruahan.pengeluaran') }}">
                                <i class="mdi mdi-circle-small"></i> Pengeluaran
                            </a>
                        </li>
                    </ul>
                </li>
                @endif

                <!-- Quality Control -->
                @canany(['qc.process', 'qc.bahan-baku.view', 'qc.kemasan.view', 'qc.produk-jadi.view', 'coa.produkjadi.view', 'coa.produkjadi.process', 'view kop-batch-record', 'view spesifikasi bahan baku', 'view spesifikasi bahan pengemas', 'view spesifikasi produk ruahan', 'view spesifikasi produk jadi', 'qc.ruahan.view', 'qc.ruahan.process', 'qc.ruahan.create', 'qc.ruahan.edit', 'qc.ruahan.import', 'qc.ruahan.export'])
                <li class="has_sub">
                    <a href="javascript:void(0);"
                        class="waves-effect {{ isActive($page, ['QC - Bahan Baku', 'QC - Kemasan', 'QC - Produk Jadi', 'QC - Penimbangan', 'QC - Detail Penimbangan', 'QC - COA Produk Jadi', 'PPIC - Draft Mixing', 'PPIC - Mixing Detail', 'QC - Mixing', 'QC - Checking Ruahan', 'QC - Filling', 'QC - Sekunder', 'Kop Batch Record', 'Spesifikasi Bahan Baku', 'Spesifikasi Bahan Pengemas', 'Spesifikasi Produk Ruahan', 'Spesifikasi Produk Jadi']) }}">
                        <i class="fa fa-check-circle"></i> <span>Quality Control</span> <span class="pull-right"><i class="mdi mdi-plus"></i></span>
                    </a>
                    <ul class="list-unstyled">
                        @canany(['qc.bahan-baku.view', 'qc.kemasan.view', 'qc.produk-jadi.view', 'qc.ruahan.view', 'ppic.produksi.view'])
                        <li class="sidebar-label">Pengecekan</li>
                        @endcanany
                        @can('qc.bahan-baku.view')
                        <li>
                            <a class="{{ isActive($page, 'QC - Bahan Baku') }}" href="{{ route('warehouse.qc.bahan-baku') }}">
                                <i class="mdi mdi-circle-small"></i> Bahan Baku
                            </a>
                        </li>
                        @endcan
                        @can('qc.kemasan.view')
                        <li>
                            <a class="{{ isActive($page, 'QC - Kemasan') }}" href="{{ route('warehouse.qc.kemasan') }}">
                                <i class="mdi mdi-circle-small"></i> Bahan Pengemas
                            </a>
                        </li>
                        @endcan
                        @can('qc.produk-jadi.view')
                        <li>
                            <a class="{{ isActive($page, 'QC - Produk Jadi') }}" href="{{ route('warehouse.qc.produk-jadi') }}">
                                <i class="mdi mdi-circle-small"></i> Produk Jadi
                            </a>
                        </li>
                        @endcan
                        @can('qc.ruahan.view')
                        <li>
                            <a class="{{ isActive($page, 'QC - Checking Ruahan') }}" href="{{ route('ppic.ruahan-qc.index') }}">
                                <i class="mdi mdi-circle-small"></i> Ruahan
                            </a>
                        </li>
                        @endcan
                        @can('ppic.produksi.view')
                        <li>
                            <a class="{{ isActive($page, 'QC - Penimbangan') }}" href="{{ route('ppic.penimbangan.qc.index') }}">
                                <i class="mdi mdi-circle-small"></i> <s>Penimbangan</s>
                            </a>
                        </li>
                        <li>
                            <a class="{{ isActive($page, 'QC - Mixing') }}" href="{{ route('ppic.mixing-qc.index') }}">
                                <i class="mdi mdi-circle-small"></i> <s>Mixing</s>
                            </a>
                        </li>
                        <li>
                            <a class="{{ isActive($page, 'QC - Filling') }}" href="{{ route('ppic.filling.qc-check.index') }}">
                                <i class="mdi mdi-circle-small"></i> <s>Filling</s>
                            </a>
                        </li>
                        @endcan
                        @canany(['view spesifikasi bahan baku', 'view spesifikasi bahan pengemas', 'view spesifikasi produk ruahan', 'view spesifikasi produk jadi'])
                        <li class="sidebar-label">Spesifikasi</li>
                        @can('view spesifikasi bahan baku')
                        <li>
                            <a class="{{ isActive($page, 'Spesifikasi Bahan Baku') }}" href="{{ route('qc.specifications.index', 'raw-material') }}">
                                <i class="mdi mdi-circle-small"></i> Bahan Baku
                            </a>
                        </li>
                        @endcan
                        @can('view spesifikasi bahan pengemas')
                        <li>
                            <a class="{{ isActive($page, 'Spesifikasi Bahan Pengemas') }}" href="{{ route('qc.specifications.index', 'packaging') }}">
                                <i class="mdi mdi-circle-small"></i> Bahan Pengemas
                            </a>
                        </li>
                        @endcan
                        @can('view spesifikasi produk ruahan')
                        <li>
                            <a class="{{ isActive($page, 'Spesifikasi Produk Ruahan') }}" href="{{ route('qc.specifications.index', 'bulk') }}">
                                <i class="mdi mdi-circle-small"></i> Produk Ruahan
                            </a>
                        </li>
                        @endcan
                        @can('view spesifikasi produk jadi')
                        <li>
                            <a class="{{ isActive($page, 'Spesifikasi Produk Jadi') }}" href="{{ route('qc.specifications.index', 'finished-goods') }}">
                                <i class="mdi mdi-circle-small"></i> Produk Jadi
                            </a>
                        </li>
                        @endcan
                        @endcanany
                        @if(auth()->user()->can('qc.view') || auth()->user()->can('coa.produkjadi.view') || auth()->user()->can('view kop-batch-record'))
                        <li class="sidebar-label">Dokumen</li>
                        @endif
                        @can('coa.produkjadi.view')
                        <li>
                            <a class="{{ isActive($page, 'QC - COA Produk Jadi') }}" href="{{ route('qc.coa-finished-goods.index') }}">
                                <i class="mdi mdi-circle-small"></i> COA Produk Jadi
                            </a>
                        </li>
                        @endcan
                        @can('view kop-batch-record')
                        <li>
                            <a class="{{ isActive($page, 'Kop Batch Record') }}" href="{{ route('qc.kop-batch-records.index') }}">
                                <i class="mdi mdi-circle-small"></i> Kop Batch Record
                            </a>
                        </li>
                        @endcan
                    </ul>
                </li>
                @endcanany

                <!-- PPIC -->
                @canany(['ppic.material-check.view', 'ppic.material-check.create', 'ppic.material-check.manage', 'ppic.packaging-check.view', 'ppic.packaging-check.create', 'ppic.packaging-check.manage', 'ppic.produksi.view'])
                <li class="has_sub">
                    <a href="javascript:void(0);"
                        class="waves-effect {{ isActive($page, ['PPIC - Cek Kebutuhan Bahan Baku', 'PPIC - Riwayat Cek', 'PPIC - Cek Kebutuhan Kemasan', 'PPIC - Riwayat Cek Kemasan', 'PPIC - Kalkulator Production', 'PPIC - Kalkulator Ingredient Antara']) }}">
                        <i class="fa fa-tasks"></i> <span>PPIC</span> <span class="pull-right"><i class="mdi mdi-plus"></i></span>
                    </a>
                    <ul class="list-unstyled">
                        <li class="sidebar-label">Pengecekan</li>
                        @can('ppic.material-check.view')
                        <li>
                            <a class="{{ isActive($page, 'PPIC - Cek Kebutuhan Bahan Baku') }}" href="{{ route('ppic.material-check.index') }}">
                                <i class="mdi mdi-circle-small"></i> Cek Kebutuhan BB
                            </a>
                        </li>
                        @endcan
                        @can('ppic.packaging-check.view')
                        <li>
                            <a class="{{ isActive($page, 'PPIC - Cek Kebutuhan Kemasan') }}" href="{{ route('ppic.packaging-check.index') }}">
                                <i class="mdi mdi-circle-small"></i> Cek Kebutuhan Kemasan
                            </a>
                        </li>
                        @endcan
                        @can('ppic.produksi.view')
                        <li>
                            <a class="{{ isActive($page, 'PPIC - Kalkulator Production') }}" href="{{ route('ppic.produksi.calculate-production') }}">
                                <i class="mdi mdi-circle-small"></i> Kalkulator Production
                            </a>
                        </li>
                        @endcan
                        @can('ppic.produksi.view')
                        <li>
                            <a class="{{ isActive($page, 'PPIC - Kalkulator Ingredient Antara') }}" href="{{ route('ppic.produksi.calculate-ingredient-antara') }}">
                                <i class="mdi mdi-circle-small"></i> Kalkulator Ingredient
                            </a>
                        </li>
                        @endcan
                        <li class="sidebar-label">Riwayat</li>
                        @can('ppic.material-check.view')
                        <li>
                            <a class="{{ isActive($page, 'PPIC - Riwayat Cek') }}" href="{{ route('ppic.material-check.history') }}">
                                <i class="mdi mdi-circle-small"></i> Riwayat Cek Bahan
                            </a>
                        </li>
                        @endcan
                        @can('ppic.packaging-check.view')
                        <li>
                            <a class="{{ isActive($page, 'PPIC - Riwayat Cek Kemasan') }}" href="{{ route('ppic.packaging-check.history') }}">
                                <i class="mdi mdi-circle-small"></i> Riwayat Cek Kemasan
                            </a>
                        </li>
                        @endcan
                    </ul>
                </li>
                @endcanany

                <!-- Produksi -->
                @canany(['ppic.produksi.view', 'ppic.produksi.create', 'ppic.penimbangan.view', 'ppic.mixing.view', 'ppic.filling.view', 'ppic.sekunder.view', 'ppic.sekunder.receiving', 'qc.view', 'gudang-pj.receiving.receive', 'gudang-pj.release'])
                <li class="has_sub">
                    <a href="javascript:void(0);"
                    class="waves-effect {{ isActive($page, ['PPIC - Produksi', 'PPIC - Rencana Produksi', 'PPIC - Detail Produksi', 'PPIC - Penimbangan', 'Penimbangan - Proses', 'PPIC - Draft Mixing', 'PPIC - Mixing Detail', 'PPIC - Filling', 'PPIC - Sekunder', 'PPIC - Sekunder Label', 'PPIC - Penerimaan Sekunder']) }}">
                        <i class="fa fa-industry"></i> <span>Produksi</span> <span class="pull-right"><i class="mdi mdi-plus"></i></span>
                    </a>
                    <ul class="list-unstyled">
                        @can('ppic.produksi.view')
                        <li>
                            <a class="{{ isActive($page, ['PPIC - Produksi', 'PPIC - Rencana Produksi', 'PPIC - Detail Produksi']) }}" href="{{ route('ppic.produksi.index') }}">
                                <i class="mdi mdi-circle-small"></i> Produksi
                            </a>
                        </li>
                        @endcan
                        @can('ppic.penimbangan.view')
                        <li>
                            <a class="{{ isActive($page, ['PPIC - Penimbangan']) }}" href="{{ route('ppic.penimbangan.index') }}">
                                <i class="mdi mdi-circle-small"></i> Penimbangan
                            </a>
                        </li>
                        @endcan
                        @can('ppic.mixing.view')
                        <li>
                            <a class="{{ isActive($page, ['PPIC - Draft Mixing', 'PPIC - Mixing Detail']) }}" href="{{ route('ppic.mixing.index') }}">
                                <i class="mdi mdi-circle-small"></i> Mixing
                            </a>
                        </li>
                        @endcan
                        @can('ppic.filling.view')
                        <li>
                            <a class="{{ isActive($page, ['PPIC - Filling']) }}" href="{{ route('ppic.filling.index') }}">
                                <i class="mdi mdi-circle-small"></i> Filling
                            </a>
                        </li>
                        @endcan
                        @can('ppic.sekunder.view')
                        <li>
                            <a class="{{ isActive($page, ['PPIC - Sekunder']) }}" href="{{ route('ppic.sekunder.index') }}">
                                <i class="mdi mdi-circle-small"></i> Sekunder
                            </a>
                        </li>
                        @endcan
                        @can('ppic.sekunder.view')
                        <li>
                            <a class="{{ isActive($page, ['PPIC - Sekunder Label']) }}" href="{{ route('ppic.sekunder-label.index') }}">
                                <i class="mdi mdi-circle-small"></i> Sekunder Label
                            </a>
                        </li>
                        @endcan
                        @can('ppic.sekunder.receiving')
                        <li>
                            <a class="{{ isActive($page, ['PPIC - Penerimaan Sekunder']) }}" href="{{ route('ppic.sekunder.receiving') }}">
                                <i class="mdi mdi-circle-small"></i> Penerimaan Sekunder
                            </a>
                        </li>
                        @endcan
                    </ul>
                </li>
                @endcanany

                {{-- Report --}}
                @canany(['view report sample request', 'view report formulasi', 'view report feedback sample', 'view report purchase order', 'view invoices', 'view report wh-ing', 'view report wh-pk', 'view report registrasi', 'view report purchasing', 'view report stabtest'])
                <li class="has_sub">
                    <a href="javascript:void(0);"
                        class="waves-effect {{ isActive($page, ['Report Sample Request', 'Report Formulasi', 'Report Feedback Sample', 'Report Purchase Order', 'Report Invoice', 'Report Gudang BB', 'Report Gudang PK', 'Report Produksi', 'Report Registrasi', 'Report Purchasing']) }}">
                        <i class="fa fa-bar-chart"></i> <span>Report</span> <span class="pull-right"><i class="mdi mdi-plus"></i></span>
                    </a>
                    <ul class="list-unstyled">
                        @can('view report sample request')
                        <li>
                            <a class="{{ isActive($page, 'Report Sample Request') }}" href="{{ route('report.sample-request.index') }}">
                                <i class="mdi mdi-circle-small"></i> Sample Request
                            </a>
                        </li>
                        @endcan
                        @can('view report formulasi')
                        <li>
                            <a class="{{ isActive($page, 'Report Formulasi') }}" href="{{ route('report.formulasi.index') }}">
                                <i class="mdi mdi-circle-small"></i> Formulasi
                            </a>
                        </li>
                        @endcan
                        @can('view report feedback sample')
                        <li>
                            <a class="{{ isActive($page, 'Report Feedback Sample') }}" href="{{ route('report.feedback-sample.index') }}">
                                <i class="mdi mdi-circle-small"></i> Feedback Sample
                            </a>
                        </li>
                        @endcan
                        @can('view report purchase order')
                        <li>
                            <a class="{{ isActive($page, 'Report Purchase Order') }}" href="{{ route('report.purchase-order.index') }}">
                                <i class="mdi mdi-circle-small"></i> Purchase Order
                            </a>
                        </li>
                        @endcan
                        @can('view report invoices')
                        <li>
                            <a class="{{ isActive($page, 'Report Invoice') }}" href="{{ route('report.invoice.index') }}">
                                <i class="mdi mdi-circle-small"></i> Invoice
                            </a>
                        </li>
                        @endcan
                        @can('view report wh-ing')
                        <li>
                            <a class="{{ isActive($page, 'Report Gudang BB') }}" href="{{ route('report.bahan-baku.index') }}">
                                <i class="mdi mdi-circle-small"></i> Gudang BB
                            </a>
                        </li>
                        @endcan
                        @can('view report wh-pk')
                        <li>
                            <a class="{{ isActive($page, 'Report Gudang PK') }}" href="{{ route('report.packaging.index') }}">
                                <i class="mdi mdi-circle-small"></i> Gudang PK
                            </a>
                        </li>
                        @endcan
                        @can('view report produksi')
                        <li>
                            <a class="{{ isActive($page, 'Report Produksi') }}" href="{{ route('report.produksi.index') }}">
                                <i class="mdi mdi-circle-small"></i> Produksi
                            </a>
                        </li>
                        @endcan
                        @can('view report registrasi')
                        <li>
                            <a class="{{ isActive($page, 'Report Registrasi') }}" href="{{ route('report.registrasi.index') }}">
                                <i class="mdi mdi-circle-small"></i> Registrasi
                            </a>
                        </li>
                        @endcan
                        @can('view report purchasing')
                        <li>
                            <a class="{{ isActive($page, 'Report Purchasing') }}" href="{{ route('report.purchasing.index') }}">
                                <i class="mdi mdi-circle-small"></i> Purchasing
                            </a>
                        </li>
                        @endcan
                        @can('view report stabtest')
                        <li>
                            <a class="{{ isActive($page, 'Report Stability Test') }}" href="{{ route('report.stabtest.index') }}">
                                <i class="mdi mdi-circle-small"></i> Stability Test
                            </a>
                        </li>
                        @endcan
                    </ul>
                </li>
                @endcanany

                <!-- Manajemen Akses -->
                @if(auth()->user()->can('view users') || auth()->user()->can('manage roles') || auth()->user()->can('manage permissions') || auth()->user()->can('view mcp access'))
                <li class="has_sub">
                    <a href="javascript:void(0);"
                        class="waves-effect {{ isActive($page, ['Pengguna', 'Peran', 'Izin', 'MCP Akses']) }}">
                        <i class="fa fa-shield"></i> <span>Manajemen Akses</span> <span class="pull-right"><i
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
                        @can('view mcp access')
                        <li>
                            <a class="{{ isActive($page, 'MCP Akses') }}" href="{{ route('mcp-access.index') }}">
                                <i class="mdi mdi-circle-small"></i> MCP Akses
                            </a>
                        </li>
                        @endcan
                    </ul>
                </li>
                @endif

                <!-- AI ERP -->
                @can('manage ai prompts')
                <li>
                    <a href="{{ route('custom-ai.index') }}" class="waves-effect {{ isActive($page, 'AI ERP - Custom Prompt') }}">
                        <i class="fa fa-magic"></i><span>AI ERP</span>
                    </a>
                </li>
                @endcan
                @can('scan-qr-global.view')
                <li>
                    <a href="{{ route('scan-qr.index') }}" class="waves-effect {{ isActive($page, 'AI ERP - Scan QR') }}">
                        <i class="fa fa-qrcode"></i><span>Scan QR</span>
                    </a>
                </li>
                @endcan

                <!-- Discussion -->
                <li>
                    <a href="{{ route('discussion.index') }}" class="waves-effect {{ isActive($page, 'Diskusi') }}">
                        <i class="fa fa-comments"></i><span>Diskusi</span>
                    </a>
                </li>

            </ul>
        </div>
        <div class="clearfix"></div>
    </div> 
</div>
