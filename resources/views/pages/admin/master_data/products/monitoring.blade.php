@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        @php
            $formula = $product->formulation;
            $steps = [
                'overview' => ['icon' => 'fa-home', 'title' => 'Overview'],
                'sample-request' => ['icon' => 'fa-file-text-o', 'title' => 'Sample Request'],
                'formulation' => ['icon' => 'fa-flask', 'title' => 'Formulasi'],
                'specification' => ['icon' => 'fa-list-alt', 'title' => 'Spesifikasi'],
                'procedures' => ['icon' => 'fa-cogs', 'title' => 'Prosedur'],
                'product-approval' => ['icon' => 'fa-check-circle', 'title' => 'Approval'],
                'bpom' => ['icon' => 'fa-tag', 'title' => 'BPOM'],
                'halal' => ['icon' => 'fa-certificate', 'title' => 'Halal'],
                'kemenkes' => ['icon' => 'fa-shield', 'title' => 'Kemenkes'],
                'purchase-order' => ['icon' => 'fa-shopping-cart', 'title' => 'PO Product'],
            ];
        @endphp

        <div class="row">
            <!-- KIRI: MENU (col-md-3) -->
            <div class="col-md-3">
                <div class="sidebar-menu" id="monitoring-menu">
                    <div class="sidebar-menu-title">Report Produk</div>
                    @foreach($steps as $key => $step)
                        <a href="javascript:void(0)" class="sidebar-menu-item" data-step="{{ $key }}">
                            <i class="fa {{ $step['icon'] }} sidebar-menu-icon"></i>
                            <span class="sidebar-menu-label">{{ $step['title'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            <!-- KANAN: DETAIL (col-md-9) -->
            <div class="col-md-9">
                <div id="monitoring-detail">
                    <div class="monitoring-detail-header" id="monitoring-detail-header" style="display:none;">
                        <i class="fa" id="detail-header-icon"></i>
                        <span id="detail-header-title"></span>
                        <div class="pull-right" style="margin-left:auto;">
                            <a href="javascript:void(0)" id="btn-print-detail" target="_blank" class="btn btn-danger btn-sm" style="display:none; color:#fff;">
                                <i class="fa fa-print" style="color:#fff;"></i> Print Approval
                            </a>
                        </div>
                    </div>
                    <div id="monitoring-detail-body">
                        <div class="monitoring-placeholder">
                            <i class="fa fa-hand-pointer-o"></i>
                            <p>Pilih menu di sidebar untuk melihat detail</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

@endsection

@push('styles')
<style>
.sidebar-menu {
    display: flex;
    flex-direction: column;
    gap: 2px;
    background: #424341;
    border-radius: 8px;
    padding: 10px;
    min-height: 100%;
}

.sidebar-menu-title {
    padding: 4px 10px 10px;
    font-size: 13px;
    font-weight: 700;
    color: #fff;
    border-bottom: 1px solid rgba(255, 255, 255, 0.15);
    margin-bottom: 8px;
}

.sidebar-menu-item {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 10px;
    border-radius: 6px;
    text-decoration: none;
    color: #cbd5e1;
    transition: all 0.15s;
    position: relative;
}

.sidebar-menu-item:hover {
    background: rgba(255, 255, 255, 0.08);
    color: #fff;
    text-decoration: none;
}

.sidebar-menu-icon {
    width: 16px;
    text-align: center;
    font-size: 13px;
    color: #94a3b8;
    flex-shrink: 0;
}

.sidebar-menu-label {
    flex: 1;
    font-size: 12px;
    font-weight: 500;
}

/* selected (clicked) active state */
.sidebar-menu-item.st-selected {
    background: #fff;
    color: #424341;
    font-weight: 600;
}
.sidebar-menu-item.st-selected .sidebar-menu-icon {
    color: #424341;
}

#monitoring-detail {
    background: #fff;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    padding: 16px;
    min-height: 300px;
}

.monitoring-detail-header {
    display: flex;
    align-items: center;
    gap: 10px;
    padding-bottom: 12px;
    margin-bottom: 14px;
    border-bottom: 1px solid #e9ecef;
    font-size: 16px;
    font-weight: 700;
    color: #424341;
}
.monitoring-detail-header i {
    color: #424341;
}
.monitoring-detail-header .pull-right {
    display: flex;
}

.monitoring-placeholder {
    text-align: center;
    padding: 60px 20px;
    color: #adb5bd;
}
.monitoring-placeholder i {
    font-size: 40px;
    display: block;
    margin-bottom: 12px;
}
.monitoring-placeholder p {
    font-size: 14px;
    margin: 0;
}

.monitoring-loading {
    text-align: center;
    padding: 40px;
    color: #8898aa;
}
.monitoring-loading i {
    font-size: 26px;
    display: block;
    margin-bottom: 8px;
}

/* Tabel history produk: kolom pendek nowrap, kolom panjang bisa wrap */
.ph-table {
    min-width: 1000px;
}
.ph-table th,
.ph-table td {
    vertical-align: middle;
}
.ph-nowrap {
    white-space: nowrap;
}
.ph-wrap {
    white-space: normal;
    word-break: break-word;
    min-width: 220px;
}
.ph-pagination {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 10px;
}
.ph-page-info {
    font-size: 12px;
    color: #6c757d;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    const productId = {{ $product->id }};
    const $detail = $('#monitoring-detail');
    const $detailBody = $('#monitoring-detail-body');

    let monitoringPoTable = null;

    function loadProductHistory(type, page) {
        const $box = $('#monitoring-' + type + '-history');
        if (!$box.length) return;

        $.get('{{ route("products.monitoring-product-history", [$product->id, ":type"]) }}'.replace(':type', type), { page: page || 1 })
            .done(function(html) {
                $box.html(html);
            })
            .fail(function() {
                $box.html('<div class="text-muted text-center">Gagal memuat history.</div>');
            });
    }

    $(document).on('click', '.ph-pagination a[data-page]', function(e) {
        e.preventDefault();
        const $li = $(this).closest('li');
        if ($li.hasClass('disabled') || $li.hasClass('active')) return;
        const type = $(this).closest('.ph-pagination').data('type');
        loadProductHistory(type, $(this).data('page'));
    });

    function initMonitoringPoTable() {
        if (monitoringPoTable) {
            monitoringPoTable.destroy();
            monitoringPoTable = null;
        }

        monitoringPoTable = $('#monitoring-po-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: '{{ route("products.monitoring-purchase-orders", $product->id) }}'
            },
            columns: [
                { data: 'expand',               name: 'expand',               orderable: false, searchable: false, className: 'text-center' },
                { data: 'DT_RowIndex',          name: 'DT_RowIndex',          orderable: false, searchable: false },
                { data: 'po_number',            name: 'po_number',            orderable: true },
                { data: 'po_category_display',  name: 'po_category_display',  orderable: false, searchable: false },
                { data: 'invoice_count_display', name: 'invoice_count_display', orderable: false, searchable: false, className: 'text-center' },
                { data: 'grand_total_display',  name: 'grand_total_display',  orderable: false, searchable: false, className: 'text-right' },
                { data: 'total_paid_display',   name: 'total_paid_display',   orderable: false, searchable: false, className: 'text-right' },
                { data: 'unpaid_display',       name: 'unpaid_display',       orderable: false, searchable: false, className: 'text-right' },
            ],
            order: [[2, 'asc']],
            scrollX: true,
            scrollCollapse: true,
            autoWidth: true,
            pageLength: 25,
            createdRow: function(row, data) {
                $(row).addClass('po-expandable').attr('data-po-id', data.id);
            },
            language: { processing: "Memuat...", zeroRecords: "Belum ada Purchase Order.", emptyTable: "Belum ada Purchase Order." }
        });

        $('#monitoring-po-table tbody').on('click', 'tr', function(e) {
            if ($(e.target).closest('a').length) return;
            const tr = $(this);
            if (tr.hasClass('child')) return;
            const row = monitoringPoTable.row(tr);
            if (!row.length) return;

            if (row.child.isShown()) {
                row.child.hide();
                tr.removeClass('shown');
                tr.find('.po-expand').html('<i class="fa fa-chevron-right" style="color:#2c3e50;"></i>');
                return;
            }

            const poId = tr.data('po-id');
            if (!poId) return;

            tr.find('.po-expand').html('<i class="fa fa-chevron-down" style="color:#16a34a;"></i>');

            $.get('{{ route("products.monitoring-po-invoices", [$product->id, ":po"]) }}'.replace(':po', poId))
                .done(function(html) {
                    row.child('<div style="padding:8px;background:#fbfdff;">' + html + '</div>').show();
                    tr.addClass('shown');
                })
                .fail(function() {
                    tr.find('.po-expand').html('<i class="fa fa-chevron-right" style="color:#2c3e50;"></i>');
                    alert('Gagal memuat invoice. Coba lagi.');
                });
        });
    }

    $('.sidebar-menu-item').on('click', function() {
        const step = $(this).data('step');

        if (monitoringPoTable) {
            monitoringPoTable.destroy();
            monitoringPoTable = null;
        }

        $('.sidebar-menu-item').removeClass('st-selected');
        $(this).addClass('st-selected');

        const iconClass = $(this).find('.sidebar-menu-icon').attr('class').replace('sidebar-menu-icon', '').trim();
        const title = $(this).find('.sidebar-menu-label').text().trim();
        $('#detail-header-icon').attr('class', 'fa ' + iconClass);
        $('#detail-header-title').text(title);
        $('#monitoring-detail-header').show();

        const $btnPrint = $('#btn-print-detail');
        $btnPrint.hide();

        $detailBody.html('<div class="monitoring-loading"><i class="fa fa-spinner fa-spin"></i>Memuat data...</div>');

        $.ajax({
            url: '{{ route("products.monitoring-detail", [":id", ":step"]) }}'
                .replace(':id', productId)
                .replace(':step', step),
            method: 'GET',
            success: function(response) {
                $detailBody.html(response.html);
                if (response.print_url) {
                    $btnPrint.attr('href', response.print_url).show();
                }
                if (step === 'purchase-order') {
                    initMonitoringPoTable();
                }
                if (['bpom', 'halal', 'kemenkes'].indexOf(step) !== -1) {
                    loadProductHistory(step);
                }
            },
            error: function() {
                $detailBody.html('<div class="alert alert-danger" style="margin:0;">Gagal memuat data.</div>');
            }
        });
    });

    $('.sidebar-menu-item[data-step="overview"]').trigger('click');
});
</script>
@endpush