@extends('layouts.admin.app')
@section('title', 'Penerimaan Gudang Produk Jadi')
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title" style="margin:0;"><i class="fa fa-inbox"></i> Penerimaan Gudang Produk Jadi</h3>
            </div>
            <div class="panel-body">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        {{ session('success') }}
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        {{ session('error') }}
                    </div>
                @endif

                @if(!$hasItems)
                    <div class="text-center" style="padding: 30px 0;">
                        <i class="fa fa-inbox" style="font-size: 48px; color: #c3cbd6;"></i>
                        <h4 style="margin-top: 15px; color: #7b8a9a;">Tidak ada barang yang menunggu penerimaan.</h4>
                        <p class="text-muted">Semua dus yang dikirim dari PPIC sudah diterima di Gudang Jadi.</p>
                        <a href="{{ route('warehouse.gudang-pj.index') }}" class="btn btn-default" style="margin-top: 10px;">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </a>
                    </div>
                @else
                    <div class="table-responsive">
                        <table id="receiving-table" class="table table-bordered table-hover table-striped" style="width:100%">
                            <thead>
                                <tr>
                                    <th width="40">No</th>
                                    <th>Batch No</th>
                                    <th>Nama Produk</th>
                                    <th width="120">Jumlah Dus</th>
                                    <th width="120">Total Qty</th>
                                    <th width="100">Aksi</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    @if($hasItems)
    $('#receiving-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('warehouse.gudang-pj.receiving') }}"
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'batch_no_display', name: 'batch_no', searchable: false },
            { data: 'produk_display', orderable: false, searchable: false },
            { data: 'jumlah_dus_display', orderable: false, searchable: false, className: 'text-center' },
            { data: 'total_qty_display', orderable: false, searchable: false, className: 'text-right' },
            { data: 'action', orderable: false, searchable: false, className: 'text-center' },
        ],
        order: [],
        pageLength: 15,
        lengthMenu: [[10, 15, 25, 50, -1], [10, 15, 25, 50, "Semua"]],
        language: {
            processing: "Memproses...",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Tidak ada barang yang menunggu penerimaan",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
            infoFiltered: "(disaring dari _MAX_ total data)",
            search: "Cari:",
            paginate: {
                first: "Pertama",
                last: "Terakhir",
                next: "Selanjutnya",
                previous: "Sebelumnya"
            }
        }
    });
    @endif
});
</script>
@endpush
