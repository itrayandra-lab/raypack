@extends('layouts.admin.app')
@section('title', $page)

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">

                <ul class="nav nav-tabs" role="tablist" style="margin-bottom: 15px;">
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
