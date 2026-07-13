@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-flask"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i>
                    <strong>Informasi:</strong> Halaman ini menampilkan formulasi yang memerlukan update Inciname.
                </div>

                <div style="margin-bottom: 15px;">
                    <a href="{{ route('registration.formulation-inciname.simulasi') }}" class="btn btn-success">
                        <i class="fa fa-play"></i> Cek Inciname Manual
                    </a>
                </div>

                <div style="margin-bottom: 100px;">
                    <table id="inciname-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                        <thead>
                            <tr>
                                <th width="5%">No</th>
                                <th width="30%">Informasi Formula</th>
                                <th width="25%">Nama Produk (PO)</th>
                                <th width="30%">Penamaan BPOM</th>
                                <th width="10%">Aksi</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.panel-body {
    padding-bottom: 120px !important;
}
.dataTables_wrapper {
    padding-bottom: 80px;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    const table = $('#inciname-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('registration.formulation-inciname.index') }}"
        },
        columns: [
            { data: 'DT_RowIndex',     name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'formula_info',    name: 'formula_info', searchable: true },
            { data: 'nama_produk',     name: 'nama_produk', searchable: false },
            { data: 'penamaan_bpom',   name: 'penamaan_bpom', searchable: true },
            { data: 'action',          name: 'action', orderable: false, searchable: false }
        ],
        order: [[1, 'desc']],
        pageLength: 10,
        lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "Semua"]]
    });
});
</script>
@endpush
