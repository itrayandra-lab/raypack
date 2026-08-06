@extends('layouts.admin.app')
@section('title', $page)

@section('content')
<div class="row">
    <div class="col-md-12">
        @if(session('import_report'))
            @php $r = session('import_report'); @endphp
            <div class="panel panel-{{ $r['imported'] > 0 ? 'success' : 'warning' }}">
                <div class="panel-heading">
                    <h3 class="panel-title"><i class="fa fa-file-excel-o"></i> Laporan Import</h3>
                </div>
                <div class="panel-body">
                    <div class="row" style="margin-bottom:15px;">
                        <div class="col-md-3">
                            <div class="well text-center" style="margin-bottom:0;">
                                <h2 style="margin:0;color:#333;">{{ $r['total'] }}</h2>
                                <small>Total Baris</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="well text-center" style="margin-bottom:0;background:#dff0d8;border-color:#d6e9c6;">
                                <h2 style="margin:0;color:#3c763d;">{{ $r['imported'] }}</h2>
                                <small style="color:#3c763d;">Berhasil Import</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="well text-center" style="margin-bottom:0;background:#fcf8e3;border-color:#faebcc;">
                                <h2 style="margin:0;color:#8a6d3b;">{{ $r['rejected'] }}</h2>
                                <small style="color:#8a6d3b;">Ditolak</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="well text-center" style="margin-bottom:0;background:#f2dede;border-color:#ebccd1;">
                                <h2 style="margin:0;color:#a94442;">{{ count($r['errors']) }}</h2>
                                <small style="color:#a94442;">Detail Error</small>
                            </div>
                        </div>
                    </div>

                    @if($r['rejected'] > 0)
                    <table class="table table-bordered table-condensed" style="margin-bottom:10px;">
                        <thead>
                            <tr style="background:#f5f5f5;">
                                <th>Alasan Ditolak</th>
                                <th style="width:80px;text-align:right;">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if($r['rejectedNonFG'] > 0)
                            <tr><td>Bukan kategori Finish Good</td><td style="text-align:right;">{{ $r['rejectedNonFG'] }}</td></tr>
                            @endif
                            @if($r['rejectedIncomplete'] > 0)
                            <tr><td>Data tidak lengkap (produk/netto/price kosong)</td><td style="text-align:right;">{{ $r['rejectedIncomplete'] }}</td></tr>
                            @endif
                            @if($r['rejectedBrand'] > 0)
                            <tr><td>Brand tidak ditemukan</td><td style="text-align:right;">{{ $r['rejectedBrand'] }}</td></tr>
                            @endif
                            @if($r['rejectedProduct'] > 0)
                            <tr><td>Produk tidak ditemukan</td><td style="text-align:right;">{{ $r['rejectedProduct'] }}</td></tr>
                            @endif
                            @if($r['rejectedUom'] > 0)
                            <tr><td>UOM tidak ditemukan</td><td style="text-align:right;">{{ $r['rejectedUom'] }}</td></tr>
                            @endif
                            @if($r['rejectedVariant'] > 0)
                            <tr><td>Variant (netto+UOM) tidak ditemukan</td><td style="text-align:right;">{{ $r['rejectedVariant'] }}</td></tr>
                            @endif
                            @if($r['rejectedDuplicate'] > 0)
                            <tr><td>Sudah ada harga (duplikat)</td><td style="text-align:right;">{{ $r['rejectedDuplicate'] }}</td></tr>
                            @endif
                        </tbody>
                    </table>
                    @endif

                    @if(!empty($r['errors']))
                    <details>
                        <summary style="cursor:pointer;color:#337ab7;font-weight:600;">Lihat Detail Error ({{ count($r['errors']) }})</summary>
                        <ul style="margin-top:8px;max-height:200px;overflow-y:auto;background:#f9f9f9;padding:10px;border-radius:4px;">
                            @foreach($r['errors'] as $err)
                            <li style="font-size:12px;">{{ $err }}</li>
                            @endforeach
                        </ul>
                    </details>
                    @endif
                </div>
            </div>
        @endif

        @if(session('success'))
            <div class="alert alert-success alert-dismissible" role="alert">
                <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                <strong>Berhasil!</strong> {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible" role="alert">
                <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                <strong>Gagal!</strong> {{ session('error') }}
            </div>
        @endif

        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">

                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:15px;">
                    <ul class="nav nav-tabs" role="tablist" style="margin-bottom:0;border-bottom:none;">
                        <li role="presentation" class="{{ $activeTab === 'produk-jadi' ? 'active' : '' }}">
                            <a href="#tab-produk-jadi" data-toggle="tab" role="tab">Produk Jadi</a>
                        </li>
                        <li role="presentation" class="{{ $activeTab === 'bahan-pengemas' ? 'active' : '' }}">
                            <a href="#tab-bahan-pengemas" data-toggle="tab" role="tab">Bahan Pengemas</a>
                        </li>
                        <li role="presentation" class="{{ $activeTab === 'bahan-baku' ? 'active' : '' }}">
                            <a href="#tab-bahan-baku" data-toggle="tab" role="tab">Bahan Baku</a>
                        </li>
                    </ul>
                    @can('create raw hargas')
                    <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modalImport">
                        <i class="fa fa-upload"></i> Import Excel
                    </button>
                    @endcan
                </div>

                <div class="tab-content">
                    <div role="tabpanel" class="tab-pane {{ $activeTab === 'produk-jadi' ? 'active' : '' }}" id="tab-produk-jadi">
                        <table id="table-produk-jadi" class="table table-bordered table-hover" style="width:100%">
                            <thead>
                                <tr>
                                    <th style="width:50px">#</th>
                                    <th>Nama Produk</th>
                                    <th style="width:35%">MOQ</th>
                                    <th style="width:100px" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                        </table>
                    </div>

                    <div role="tabpanel" class="tab-pane {{ $activeTab === 'bahan-pengemas' ? 'active' : '' }}" id="tab-bahan-pengemas">
                        <table id="table-bahan-pengemas" class="table table-bordered table-hover" style="width:100%">
                            <thead>
                                <tr>
                                    <th style="width:50px">#</th>
                                    <th>Nama Produk</th>
                                    <th style="width:35%">MOQ</th>
                                    <th style="width:100px" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                        </table>
                    </div>

                    <div role="tabpanel" class="tab-pane {{ $activeTab === 'bahan-baku' ? 'active' : '' }}" id="tab-bahan-baku">
                        <table id="table-bahan-baku" class="table table-bordered table-hover" style="width:100%">
                            <thead>
                                <tr>
                                    <th style="width:50px">#</th>
                                    <th>Nama Produk</th>
                                    <th style="width:35%">MOQ</th>
                                    <th style="width:100px" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<!-- Modal Import Excel -->
<div class="modal fade" id="modalImport" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route('prices.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header bg-primary">
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    <h4 class="modal-title text-white"><i class="fa fa-upload"></i> Import Harga dari Excel</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>File Excel (.xlsx/.xls)</label>
                        <input type="file" name="file" class="form-control" accept=".xlsx,.xls,.csv" required>
                    </div>
                    <div class="alert alert-info" style="margin-bottom:0;">
                        <strong>Format kolom yang dibutuhkan:</strong>
                        <ul style="margin-top:5px;margin-bottom:0;">
                            <li><strong>Kolom C</strong> — Produk / Deskripsi</li>
                            <li><strong>Kolom F</strong> — Brand</li>
                            <li><strong>Kolom G</strong> — Category (hanya <code>Finish Good</code> / <code>FG</code>)</li>
                            <li><strong>Kolom I</strong> — Netto</li>
                            <li><strong>Kolom J</strong> — UOM</li>
                            <li><strong>Kolom L</strong> — Price</li>
                        </ul>
                        <small style="display:block;margin-top:5px;">Sumber: Export Excel dari menu Purchase Order In.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fa fa-upload"></i> Import</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    var getDataUrl = '{{ route("prices.get-data") }}';

    var tableProdukJadi = $('#table-produk-jadi').DataTable({
        processing: true,
        serverSide: true,
        ajax: { url: getDataUrl, data: { type: 'product_variant' } },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'name', orderable: false, searchable: false },
            { data: 'moq', orderable: false, searchable: false },
            { data: 'action', orderable: false, searchable: false },
        ],
        language: { processing: 'Memuat data...', emptyTable: 'Tidak ada data' }
    });

    var tableBahanPengemas = $('#table-bahan-pengemas').DataTable({
        processing: true,
        serverSide: true,
        ajax: { url: getDataUrl, data: { type: 'packaging_type' } },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'name', orderable: false, searchable: false },
            { data: 'moq', orderable: false, searchable: false },
            { data: 'action', orderable: false, searchable: false },
        ],
        language: { processing: 'Memuat data...', emptyTable: 'Tidak ada data' }
    });

    var tableBahanBaku = $('#table-bahan-baku').DataTable({
        processing: true,
        serverSide: true,
        ajax: { url: getDataUrl, data: { type: 'ingredients_technical' } },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'name', orderable: false, searchable: false },
            { data: 'moq', orderable: false, searchable: false },
            { data: 'action', orderable: false, searchable: false },
        ],
        language: { processing: 'Memuat data...', emptyTable: 'Tidak ada data' }
    });

    $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
        var target = $(e.target).attr('href');
        if (target === '#tab-produk-jadi') tableProdukJadi.draw();
        else if (target === '#tab-bahan-pengemas') tableBahanPengemas.draw();
        else if (target === '#tab-bahan-baku') tableBahanBaku.draw();
    });
});
</script>
@endpush
