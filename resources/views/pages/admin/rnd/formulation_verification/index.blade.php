@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-bell"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i>
                    <strong>Informasi:</strong> Halaman ini menampilkan Purchase Order kategori Finish Good yang sedang dalam proses. Klik tombol Detail untuk melihat dan mengubah status verifikasi.
                </div>

                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="status-nav-wrapper">
                            <ul class="status-nav">
                                <li class="status-item">
                                    <a href="javascript:void(0)" class="status-link status-filter active" data-status="all">
                                        <span class="status-icon bg-gray">
                                            <i class="fa fa-list"></i>
                                        </span>
                                        <div class="status-info">
                                            <span class="status-label">Semua</span>
                                            <span class="status-count">{{ $totalCount }}</span>
                                        </div>
                                    </a>
                                </li>
                                <li class="status-item">
                                    <a href="javascript:void(0)" class="status-link status-filter" data-status="pending">
                                        <span class="status-icon bg-warning">
                                            <i class="fa fa-clock-o"></i>
                                        </span>
                                        <div class="status-info">
                                            <span class="status-label">Tertunda</span>
                                            <span class="status-count">{{ $statusCounts['pending'] ?? 0 }}</span>
                                        </div>
                                    </a>
                                </li>
                                <li class="status-item">
                                    <a href="javascript:void(0)" class="status-link status-filter" data-status="VERIFIED_FORM">
                                        <span class="status-icon bg-success">
                                            <i class="fa fa-check-circle"></i>
                                        </span>
                                        <div class="status-info">
                                            <span class="status-label">Terverifikasi</span>
                                            <span class="status-count">{{ $statusCounts['verified'] ?? 0 }}</span>
                                        </div>
                                    </a>
                                </li>
                                <li class="status-item">
                                    <a href="javascript:void(0)" class="status-link status-filter" data-status="CANCELED_FORM">
                                        <span class="status-icon bg-danger">
                                            <i class="fa fa-times-circle"></i>
                                        </span>
                                        <div class="status-info">
                                            <span class="status-label">Dibatalkan</span>
                                            <span class="status-count">{{ $statusCounts['canceled'] ?? 0 }}</span>
                                        </div>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div style="margin-bottom: 100px;">
                    <table id="tracking-table" class="table table-striped table-bordered dt-responsive" style="width:100%">
                        <thead>
                            <tr>
                                <th width="3%">No</th>
                                <th width="20%">Info SO</th>
                                <th width="30%">Formula & Produk</th>
                                <th width="12%">Status</th>
                                <th width="20%">Keterangan</th>
                                <th width="15%">Aksi</th>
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
.status-nav-wrapper {
    overflow-x: auto;
    padding-bottom: 10px;
    margin-bottom: 15px;
}
.status-nav {
    display: flex;
    list-style: none;
    padding: 0;
    margin: 0;
    gap: 10px;
    min-width: max-content;
}
.status-item {
    flex: 1;
}
.status-link {
    display: flex;
    align-items: center;
    padding: 10px 15px;
    background: #fff;
    border: 1px solid #e0e0e0;
    border-radius: 6px;
    text-decoration: none !important;
    transition: all 0.2s;
}
.status-link:hover {
    background: #f9f9f9;
    border-color: #ccc;
}
.status-link.active {
    border-color: #337ab7;
    background: #f4f8fb;
    border-width: 2px;
}
.status-icon {
    width: 32px;
    height: 32px;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 10px;
    color: #fff;
}
.bg-gray { background-color: #808b96; }
.bg-warning { background-color: #f39c12; }
.bg-success { background-color: #27ae60; }
.bg-info { background-color: #3498db; }
.bg-danger { background-color: #e74c3c; }
.bg-primary { background-color: #337ab7; }
.bg-default { background-color: #95a5a6; }
.status-info {
    display: flex;
    flex-direction: column;
}
.status-label {
    font-size: 10px;
    color: #888;
    font-weight: 600;
    text-transform: uppercase;
    line-height: 1;
    margin-bottom: 4px;
}
.status-count {
    font-size: 16px;
    font-weight: 700;
    color: #333;
    line-height: 1;
}
.panel-body {
    padding-bottom: 120px !important;
}
.dataTables_wrapper {
    padding-bottom: 80px;
}
.notes-container {
    max-width: 250px;
    word-wrap: break-word;
    word-break: break-word;
    white-space: normal !important;
}
.notes-short, .notes-full {
    display: inline-block;
    width: 100%;
    white-space: normal !important;
    word-wrap: break-word;
    word-break: break-word;
}
.read-more-link {
    cursor: pointer;
    font-weight: 600;
    display: inline-block;
    margin-top: 3px;
}
.read-more-link:hover {
    text-decoration: underline;
}
/* Force table cells to wrap text */
#tracking-table td {
    white-space: normal !important;
    word-wrap: break-word;
    word-break: break-word;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    let currentStatus = 'all';
    
    const table = $('#tracking-table').DataTable({
        processing: true,
        serverSide: true,
        autoWidth: false,
        ajax: {
            url: "{{ route('formulation-verification.index') }}",
            data: function(d) {
                d.status = currentStatus;
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'po_info', name: 'purchaseOrder.po_number', searchable: true },
            { data: 'formula_info', name: 'formula.formula_no', searchable: true },
            { data: 'status_info', name: 'status_verif', searchable: false },
            { data: 'notes_info', name: 'notes', searchable: true },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ],
        columnDefs: [
            { 
                targets: [1, 2, 4], // po_info, formula_info, notes_info columns
                className: 'text-wrap'
            }
        ],
        order: [[1, 'desc']],
        pageLength: 5,
        lengthMenu: [[5, 10, 25, 50, -1], [5, 10, 25, 50, "Semua"]],
        drawCallback: function(settings) {
            var api = this.api();
            var rows = api.rows({page:'current'}).nodes();
            var soGroups = {};
            
            $(rows).each(function(i) {
                var soId = $(this).find('.so-id').data('so-id');
                if (!soGroups[soId]) {
                    soGroups[soId] = [];
                }
                soGroups[soId].push(i);
            });
            
            Object.keys(soGroups).forEach(function(soId) {
                var indices = soGroups[soId];
                if (indices.length > 1) {
                    var firstRow = $(rows).eq(indices[0]);
                    firstRow.find('td:eq(1)').attr('rowspan', indices.length).css({
                        'vertical-align': 'middle',
                        'border-bottom': '2px solid #ddd'
                    });
                    
                    for (var j = 1; j < indices.length; j++) {
                        var row = $(rows).eq(indices[j]);
                        row.find('td:eq(1)').remove();
                        
                        if (j === indices.length - 1) {
                            row.find('td').css('border-bottom', '2px solid #ddd');
                        }
                    }
                }
            });
        }
    });

    $('.status-filter').on('click', function(e) {
        e.preventDefault();
        currentStatus = $(this).data('status');
        $('.status-filter').removeClass('active');
        $(this).addClass('active');
        table.ajax.reload();
    });

    function updateStatusCounts() {
        $.get("{{ route('formulation-verification.index') }}", { get_counts: true })
            .done(function(data) {
                $('.status-filter[data-status="pending"]').find('.status-count').text(data.pending || 0);
                $('.status-filter[data-status="VERIFIED_FORM"]').find('.status-count').text(data.verified || 0);
                $('.status-filter[data-status="CANCELED_FORM"]').find('.status-count').text(data.canceled || 0);
                const total = (data.pending || 0) + (data.verified || 0) + (data.canceled || 0);
                $('.status-filter[data-status="all"]').find('.status-count').text(total);
            });
    }
    
    // Handle read more/less for notes
    $(document).on('click', '.read-more-link', function(e) {
        e.preventDefault();
        var container = $(this).closest('.notes-container');
        var shortText = container.find('.notes-short');
        var fullText = container.find('.notes-full');
        var link = $(this);
        
        if (fullText.is(':visible')) {
            fullText.hide();
            shortText.show();
            link.html('<i class="fa fa-angle-down"></i> Selengkapnya');
        } else {
            shortText.hide();
            fullText.show();
            link.html('<i class="fa fa-angle-up"></i> Sembunyikan');
        }
    });
});
</script>
@endpush
