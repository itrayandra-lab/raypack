@extends('layouts.admin.app')
@section('title', $page)

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
.status-nav-wrapper { overflow-x: auto; padding-bottom: 8px; }
.status-nav-wrapper::-webkit-scrollbar { display: none; }
.status-nav { display: flex; list-style: none; padding: 0; margin: 0; gap: 10px; min-width: max-content; }
.status-item { flex: 1; }
.status-link { display: flex; align-items: center; padding: 10px 14px; background: #fff; border: 1px solid #e0e0e0; border-radius: 8px; text-decoration: none !important; transition: all 0.2s; min-width: 110px; }
.status-link:hover { background: #f9f9f9; border-color: #ccc; }
.status-link.active { border-color: #337ab7; background: #f4f8fb; border-width: 2px; }
.status-icon { width: 32px; height: 32px; border-radius: 6px; display: flex; align-items: center; justify-content: center; margin-right: 10px; color: #fff; font-size: 14px; flex-shrink: 0; }
.bg-gray { background-color: #808b96; }
.bg-success { background-color: #27ae60; }
.bg-warning { background-color: #f39c12; }
.bg-danger { background-color: #e74c3c; }
.bg-info { background-color: #3498db; }
.status-info { display: flex; flex-direction: column; }
.status-label { font-size: 10px; color: #888; font-weight: 600; text-transform: uppercase; line-height: 1; margin-bottom: 4px; }
.status-count { font-size: 18px; font-weight: 700; color: #333; line-height: 1; }
.status-link.active .status-label { color: #337ab7; }
.select2-container { width: 100% !important; }
</style>
@endpush

@section('content')
<div class="row">
    <div class="col-md-12">
        {{-- Filter Card --}}
        <div class="panel panel-default">
            <div class="panel-body" style="padding:12px 15px">
                <div class="row">
                    <div class="col-md-3">
                        <label class="control-label" style="font-size:11px;color:#888;margin-bottom:4px">Divisi</label>
                        <select id="filter-division" class="form-control select2-division" {{ $isAdmin ? '' : 'disabled' }}>
                            <option value="">Semua Divisi</option>
                            @foreach($divisions as $div)
                                <option value="{{ $div->id }}" {{ $userDivisionId == $div->id ? 'selected' : '' }}>{{ $div->division_name }}</option>
                            @endforeach
                        </select>
                        @if (!$isAdmin)
                            <input type="hidden" name="division_id" value="{{ $userDivisionId }}">
                        @endif
                    </div>
                    <div class="col-md-2">
                        <label class="control-label" style="font-size:11px;color:#888;margin-bottom:4px">Tipe</label>
                        <select id="filter-flow" class="form-control">
                            <option value="">Semua</option>
                            <option value="debit">Debit (Masuk)</option>
                            <option value="credit">Kredit (Keluar)</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="control-label" style="font-size:11px;color:#888;margin-bottom:4px">Kategori</label>
                        <select id="filter-category" class="form-control">
                            <option value="">Semua</option>
                            <option value="debt">Utang</option>
                            <option value="payment">Pembayaran</option>
                            <option value="settlement">Pelunasan</option>
                            <option value="additional_cost">Biaya Tambahan</option>
                            <option value="return">Retur</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="control-label" style="font-size:11px;color:#888;margin-bottom:4px">Dari Tanggal</label>
                        <input type="date" id="filter-date-from" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <label class="control-label" style="font-size:11px;color:#888;margin-bottom:4px">Sampai Tanggal</label>
                        <input type="date" id="filter-date-to" class="form-control">
                    </div>
                    <div class="col-md-1">
                        <label class="control-label" style="font-size:11px;color:#888;margin-bottom:4px">&nbsp;</label>
                        <button type="button" id="btn-filter" class="btn btn-primary btn-block">
                            <i class="fa fa-search"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Main Panel --}}
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">

                @can('create cash flows')
                <div style="margin-bottom: 15px;">
                    <a href="{{ route('cash-flows.create') }}" class="btn btn-success">
                        <i class="fa fa-plus"></i> Tambah Cash Flow
                    </a>
                </div>
                @endcan

                {{-- Status Filter --}}
                <div class="status-nav-wrapper" style="margin-bottom:16px">
                    <ul class="status-nav">
                        @php
                            $navItems = [
                                ['status' => 'all',       'label' => 'Semua',    'icon' => 'fa-list',         'bg' => 'bg-gray'],
                                ['status' => 'pending',   'label' => 'Pending',  'icon' => 'fa-clock-o',      'bg' => 'bg-warning'],
                                ['status' => 'verified',  'label' => 'Verified', 'icon' => 'fa-check-circle', 'bg' => 'bg-success'],
                                ['status' => 'cancelled', 'label' => 'Cancelled','icon' => 'fa-ban',          'bg' => 'bg-danger'],
                            ];
                        @endphp
                        @foreach($navItems as $nav)
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter {{ $nav['status'] === 'all' ? 'active' : '' }}" data-status="{{ $nav['status'] }}">
                                <span class="status-icon {{ $nav['bg'] }}"><i class="fa {{ $nav['icon'] }}"></i></span>
                                <div class="status-info">
                                    <span class="status-label">{{ $nav['label'] }}</span>
                                    <span class="status-count" id="count-{{ $nav['status'] }}">{{ $counts[$nav['status']] ?? 0 }}</span>
                                </div>
                            </a>
                        </li>
                        @endforeach
                    </ul>
                </div>

                <table id="cf-table" class="table table-bordered table-hover" style="width:100%">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Tanggal</th>
                            <th>Ref</th>
                            <th>Divisi</th>
                            <th>Tipe</th>
                            <th>Kategori</th>
                            <th>Metode</th>
                            <th>Jumlah</th>
                            <th>Status</th>
                            <th>Dibuat Oleh</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                </table>

            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function () {
    let currentStatus = 'all';
    let currentDivision = '{{ $isAdmin ? '' : $userDivisionId }}';
    let currentFlow = '';
    let currentCategory = '';
    let currentDateFrom = '';
    let currentDateTo = '';

    @if ($isAdmin)
    $('.select2-division').select2({
        placeholder: 'Semua Divisi',
        allowClear: true
    });
    @endif

    const table = $('#cf-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('cash-flows.index') }}",
            data: function (d) {
                d.status = currentStatus;
                d.division_id = currentDivision;
                d.flow_type = currentFlow;
                d.category = currentCategory;
                d.date_from = currentDateFrom;
                d.date_to = currentDateTo;
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'transaction_date_fmt', name: 'transaction_date' },
            { data: 'ref_link', orderable: false, searchable: false },
            { data: 'division_name', name: 'division.division_name' },
            { data: 'flow_type_badge', orderable: false, searchable: false },
            { data: 'category_label', name: 'category' },
            { data: 'payment_method', orderable: false, searchable: false },
            { data: 'amount_fmt', name: 'amount', className: 'text-right' },
            { data: 'status_badge', orderable: false, searchable: false },
            { data: 'created_by_name', name: 'createdBy.name' },
            { data: 'action', orderable: false, searchable: false },
        ]
    });

    $('.status-filter').on('click', function () {
        $('.status-filter').removeClass('active');
        $(this).addClass('active');
        currentStatus = $(this).data('status');
        table.ajax.reload();
    });

    $('#btn-filter').on('click', function () {
        currentDivision = $('#filter-division').val();
        currentFlow = $('#filter-flow').val();
        currentCategory = $('#filter-category').val();
        currentDateFrom = $('#filter-date-from').val();
        currentDateTo = $('#filter-date-to').val();
        table.ajax.reload();
    });

    $(document).on('click', '.btn-verify-cf', function (e) {
        e.preventDefault();
        const id = $(this).data('id');
        Swal.fire({
            title: 'Verifikasi Cash Flow?',
            text: 'Data yang sudah diverifikasi tidak bisa diedit.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#27ae60',
            confirmButtonText: 'Ya, Verifikasi',
            cancelButtonText: 'Batal'
        }).then(r => {
            if (r.isConfirmed) {
                $.ajax({
                    url: "{{ url('portal/cash-flows') }}/" + id + "/verify",
                    type: 'PATCH',
                    data: { _token: "{{ csrf_token() }}" }
                })
                .done(res => {
                    table.ajax.reload();
                    Swal.fire({ icon: 'success', title: 'Terverifikasi', timer: 1500, showConfirmButton: false });
                })
                .fail(xhr => {
                    Swal.fire('Error', xhr.responseJSON?.message || 'Gagal verifikasi', 'error');
                });
            }
        });
    });

    $(document).on('click', '.btn-cancel-cf', function (e) {
        e.preventDefault();
        const id = $(this).data('id');
        Swal.fire({
            title: 'Batalkan Cash Flow?',
            text: 'Status akan berubah menjadi cancelled.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, Batalkan',
            cancelButtonText: 'Batal'
        }).then(r => {
            if (r.isConfirmed) {
                $.ajax({
                    url: "{{ url('portal/cash-flows') }}/" + id + "/cancel",
                    type: 'PATCH',
                    data: { _token: "{{ csrf_token() }}" }
                })
                .done(res => {
                    table.ajax.reload();
                    Swal.fire({ icon: 'success', title: 'Dibatalkan', timer: 1500, showConfirmButton: false });
                })
                .fail(xhr => {
                    Swal.fire('Error', xhr.responseJSON?.message || 'Gagal batalkan', 'error');
                });
            }
        });
    });
});
</script>
@endpush
