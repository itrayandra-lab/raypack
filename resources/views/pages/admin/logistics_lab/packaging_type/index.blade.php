@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view packaging types')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-exclamation-triangle"></i> Akses Ditolak</h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-warning">
                    <h4><i class="fa fa-lock"></i> Anda tidak memiliki izin untuk mengakses halaman ini</h4>
                    <p>Silakan hubungi administrator untuk mendapatkan akses ke modul <strong>{{ $page }}</strong>.</p>
                    <hr>
                    <p class="mb-0">
                        <a href="{{ route('admin.dashboard') }}" class="btn btn-primary">
                            <i class="fa fa-home"></i> Kembali ke Dashboard
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
@else
<div class="row">
    <div class="col-md-12">
        @if(session('success'))
        <div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fa fa-check"></i> {{ session('success') }}
        </div>
        @endif

        <div class="alert alert-info alert-dismissible" role="alert">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            <h4><i class="fa fa-info-circle"></i> Informasi Master Kemasan</h4>
            <p><strong>Master Kemasan</strong> adalah data standar jenis kemasan yang digunakan untuk request sampel produk. Kemasan dibagi menjadi:</p>
            <ul class="mb-0">
                <li><strong>Primary</strong> - Kemasan yang langsung bersentuhan dengan produk (bottle, tube, jar)</li>
                <li><strong>Secondary</strong> - Kemasan pelindung atau pembungkus (box, pouch, label)</li>
                <li><strong>Tertiary</strong> - Kemasan pengiriman atau distribusi</li>
                <li><strong>Packaging Features</strong> - Fitur tambahan kemasan</li>
            </ul>
        </div>
        
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div class="panel-action mb-3">
                    @can('create packaging types')
                    <a href="{{ route('packaging-types.create') }}" class="btn btn-success btn-sm">
                        <i class="fa fa-plus"></i> Tambah Data
                    </a>
                    @endcan
                </div>

                <table id="packaging-table" class="table table-striped table-bordered dt-responsive" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Gambar</th>
                            <th>Nama Kemasan</th>
                            <th>Tipe Kemasan</th>
                            <th>Material</th>
                            <th>Produk</th>
                            <th>Item</th>
                            <th>Netto</th>
                            <th>Supplier</th>
                            <th>Status</th>
                            @canany(['edit packaging types', 'delete packaging types'])
                            <th>Aksi</th>
                            @endcanany
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>
@endcannot

@endsection

@push('styles')
<style>
#packaging-table td, #packaging-table th {
    white-space: nowrap;
    vertical-align: middle;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    @can('view packaging types')
    const table = $('#packaging-table').DataTable({
        processing: true,
        serverSide: true,
        scrollX: true,
        autoWidth: false,
        ajax: "{{ route('packaging-types.index') }}",
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'image_thumb', name: 'image', orderable: false, searchable: false },
            { data: 'full_name', name: 'full_name' },
            { data: 'type_badge', name: 'type_badge' },
            { data: 'material_name', name: 'material_name' },
            { data: 'product_name', name: 'product_name' },
            { data: 'item', name: 'item' },
            { data: 'capacity_display', name: 'capacity_display' },
            { data: 'supplier_name', name: 'supplier_name' },
            { data: 'status', name: 'is_active', searchable: false, orderable: false },
            @canany(['edit packaging types', 'delete packaging types'])
            { data: 'action', name: 'action', orderable: false, searchable: false }
            @endcanany
        ]
    });
    @endcan

    @can('delete packaging types')
    $(document).on('submit', '.delete-form', function(e) {
        e.preventDefault();
        const form = this;
        
        Swal.fire({
            title: 'Yakin ingin mengarsipkan?',
            text: 'Data akan diarsipkan dan tidak muncul di pilihan, tetapi referensi tetap aman.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Arsipkan!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
    });
    @endcan

    @can('edit packaging types')
    $(document).on('click', '.editable-type', function() {
        const $this = $(this);
        if ($this.find('select').length) return;

        const id = $this.data('id');
        const currentType = $this.data('type');
        const origHtml = $this.html();
        const types = ['Primary','Primary Master','Secondary','Secondary Master','Tertiary','Packaging Features'];

        const $select = $('<select class="form-control" style="min-width:130px;height:28px;padding:2px 6px;font-size:12px">');
        $.each(types, function(i, t) {
            $select.append($('<option>', { value: t, text: t, selected: t === currentType }));
        });

        $this.html($select);
        $select.focus();

        $select.on('change', function() {
            const newType = $(this).val();
            if (newType === currentType) {
                $this.html(origHtml);
                return;
            }

            $.ajax({
                url: '{{ url("portal/packaging-types") }}/' + id + '/update-type',
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    type: newType
                },
                success: function(res) {
                    if (res.success) {
                        const badgeHtml = '<span class="badge badge-' + res.badge + '">' + res.type + '</span>';
                        $this.data('type', res.type);
                        $this.html(badgeHtml);
                        Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 1500, showConfirmButton: false });
                    }
                },
                error: function(xhr) {
                    let msg = 'Gagal mengupdate tipe';
                    if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                    Swal.fire({ icon: 'error', title: 'Error', text: msg });
                    $this.html(origHtml);
                }
            });
        });

        $select.on('blur', function() {
            setTimeout(() => {
                if (!$select.is(':focus')) {
                    $this.html(origHtml);
                }
            }, 200);
        });
    });
    @endcan
});
</script>
@endpush
