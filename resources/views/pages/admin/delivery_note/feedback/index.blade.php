@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view sample feedback')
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
<div class="panel panel-info">
    <div class="panel-heading">
        <h3 class="panel-title"><i class="fa fa-filter"></i> Filter Pencarian</h3>
    </div>
    <div class="panel-body">
        <div class="row">
            <div class="col-md-2 col-sm-6">
                <div class="form-group">
                    <label>Brand</label>
                    <select id="brand_id" class="form-control select2" style="width:100%;">
                        <option value="">Semua Brand</option>
                        @foreach ($brands as $b)
                            @php
                                $allCustomerIds = $b->customers->pluck('id')->toArray();
                                if ($b->customer_id && !in_array($b->customer_id, $allCustomerIds)) {
                                    $allCustomerIds[] = $b->customer_id;
                                }
                            @endphp
                            <option value="{{ $b->id }}"
                                data-customer-id="{{ $b->customer_id }}"
                                data-customer-ids="{{ implode(',', $allCustomerIds) }}">
                                {{ $b->brand_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="form-group">
                    <label>Customer</label>
                    <select id="customer_id" class="form-control select2" style="width:100%;">
                        <option value="">Semua Customer</option>
                        @foreach ($customers as $c)
                            <option value="{{ $c->id }}">{{ $c->full_name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="col-md-2 col-sm-6">
                <div class="form-group">
                    <label>Dari Tanggal</label>
                    <input type="date" id="date_from" class="form-control">
                </div>
            </div>
            <div class="col-md-2 col-sm-6">
                <div class="form-group">
                    <label>Sampai Tanggal</label>
                    <input type="date" id="date_to" class="form-control">
                </div>
            </div>
            <div class="col-md-1 col-sm-6">
                <div class="form-group">
                    <label>SJ No</label>
                    <input type="text" id="sj_no" class="form-control" placeholder="Cari...">
                </div>
            </div>
            <div class="col-md-2 col-sm-12">
                <div class="form-group">
                    <label>&nbsp;</label>
                    <div style="display:flex;gap:6px;">
                        <button type="button" id="btn-filter" class="btn btn-info"><i class="fa fa-filter"></i> Filter</button>
                        <button type="button" id="btn-reset" class="btn btn-default"><i class="fa fa-refresh"></i> Reset</button>
                        @can('export sample feedback')
                            <a href="{{ route('delivery-note.feedback.export-excel') }}" id="btn-export-excel" class="btn btn-primary disabled"><i class="fa fa-file-excel-o"></i> Export</a>
                        @endcan
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-comments"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i>
                    <strong>Informasi:</strong> Klik tombol Feedback untuk masuk ke detail dan memberikan feedback per formula.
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
                                            <span class="status-label">Menunggu</span>
                                            <span class="status-count">{{ $statusCounts['pending'] ?? 0 }}</span>
                                        </div>
                                    </a>
                                </li>
                                <li class="status-item">
                                    <a href="javascript:void(0)" class="status-link status-filter" data-status="received">
                                        <span class="status-icon bg-success">
                                            <i class="fa fa-check"></i>
                                        </span>
                                        <div class="status-info">
                                            <span class="status-label">Diterima</span>
                                            <span class="status-count">{{ $statusCounts['received'] ?? 0 }}</span>
                                        </div>
                                    </a>
                                </li>
                                <li class="status-item">
                                    <a href="javascript:void(0)" class="status-link status-filter" data-status="revision">
                                        <span class="status-icon bg-info">
                                            <i class="fa fa-refresh"></i>
                                        </span>
                                        <div class="status-info">
                                            <span class="status-label">Revisi</span>
                                            <span class="status-count" style="font-size: 11px; line-height: 1.2;">{{ $statusCounts['revision'] ?? '0 baru, 0 dikerjakan' }}</span>
                                        </div>
                                    </a>
                                </li>
                                <li class="status-item">
                                    <a href="javascript:void(0)" class="status-link status-filter" data-status="cancelled">
                                        <span class="status-icon bg-danger">
                                            <i class="fa fa-times"></i>
                                        </span>
                                        <div class="status-info">
                                            <span class="status-label">Ditolak</span>
                                            <span class="status-count">{{ $statusCounts['cancelled'] ?? 0 }}</span>
                                        </div>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div style="margin-bottom: 100px;">
                    <table id="feedback-table" class="table table-striped table-bordered" style="width:100%; table-layout:fixed;">
                        <thead>
                            <tr>
                                <th style="width:40px;">No</th>
                                <th style="width:18%;">Info Pengiriman</th>
                                <th style="width:20%;">Formula & Produk</th>
                                <th style="width:80px;">Qty</th>
                                <th style="width:120px;">Status</th>
                                <th style="width:22%;">Action</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endcannot

<!-- Modal Feedback -->
<div class="modal fade" id="feedbackModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-comments"></i> Feedback Formula: <span id="modal-formula"></span></h4>
            </div>
            <form id="feedback-form">
                @csrf
                <input type="hidden" id="item-id" name="item_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Status <span class="text-danger">*</span></label>
                        <select name="status" id="status" class="form-control" required>
                            <option value="">-- Pilih Status --</option>
                            <option value="received">✅ Diterima</option>
                            <option value="revision">🔄 Perlu Revisi</option>
                            <option value="cancelled">❌ Ditolak</option>
                        </select>
                    </div>

                    {{-- Riwayat catatan sebelumnya (read-only) --}}
                    <div id="notes-history" style="display:none; margin-bottom:12px;">
                        <label><i class="fa fa-history"></i> Riwayat Catatan</label>
                        <div id="notes-history-list" style="max-height:160px; overflow-y:auto; border:1px solid #ddd; border-radius:4px; padding:8px; background:#f9f9f9;"></div>
                    </div>

                    <div class="form-group">
                        <label>Tambah Catatan Baru</label>
                        <textarea name="feedback_notes" id="feedback_notes" class="form-control" rows="3" placeholder="Tulis catatan baru..."></textarea>
                        <small class="text-muted">Catatan sebelumnya tetap tersimpan dan tidak dapat dihapus.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-save"></i> Simpan Feedback
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- Modal Ganti Formulasi Trial -->
<div class="modal fade" id="gantiFormulaModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-exchange"></i> Ganti Formulasi Trial</h4>
            </div>
            <form id="ganti-formula-form">
                @csrf
                <input type="hidden" id="ganti-formula-item-id" name="item_id">
                <input type="hidden" id="ganti-formula-selected-id" name="formula_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Cari Formulasi <span class="text-danger">*</span></label>
                        <select id="ganti-formula-select" class="form-control" style="width:100%;"></select>
                        <small class="text-muted">Cari berdasarkan nomor formula atau nama produk. Hanya formula dengan status Release yang ditampilkan.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- Modal Riwayat Catatan -->
<div class="modal fade" id="notesHistoryModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-comments"></i> Riwayat Catatan</h4>
            </div>
            <div class="modal-body" id="notes-history-modal-body" style="max-height:400px; overflow-y:auto;">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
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

.dataTables_wrapper {
    padding-bottom: 80px;
}
.feedback-notes-wrapper {
    max-width: 100%;
}
.feedback-notes-short,
.feedback-notes-full {
    max-width: 100%;
    overflow-wrap: break-word;
}
.toggle-notes {
    color: #337ab7;
    cursor: pointer;
    text-decoration: underline;
}
.toggle-notes:hover {
    color: #23527c;
}

#btn-export-excel.disabled {
    opacity: 0.5;
    cursor: not-allowed !important;
}

/* Fix kolom tabel agar tidak berantakan */
#feedback-table td {
    font-size: 18px;
    vertical-align: top;
    white-space: normal !important;
    word-break: break-word;
}
#feedback-table th {
    font-size: 18px;
    font-weight: 600;
    text-align: center;
    vertical-align: middle;
    white-space: nowrap;
}
/* Kolom No - sempit */
#feedback-table td:nth-child(1),
#feedback-table th:nth-child(1) { width: 35px !important; min-width: 35px; max-width: 35px; }
/* Info Pengiriman */
#feedback-table td:nth-child(2),
#feedback-table th:nth-child(2) { min-width: 160px; max-width: 200px; }
/* Formula */
#feedback-table td:nth-child(3),
#feedback-table th:nth-child(3) { min-width: 160px; max-width: 200px; }
/* Qty */
#feedback-table td:nth-child(4),
#feedback-table th:nth-child(4) { width: 70px !important; min-width: 70px; max-width: 80px; white-space: nowrap !important; }
/* Status - hanya badge + tanggal */
#feedback-table td:nth-child(5),
#feedback-table th:nth-child(5) { min-width: 100px; max-width: 130px; }
/* Action */
#feedback-table td:nth-child(6),
#feedback-table th:nth-child(6) { min-width: 150px; max-width: 200px; }
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    @can('view sample feedback')
    let currentStatus = 'all';
    let filterApplied = false;
    
    $('.select2').select2({
        placeholder: 'Pilih...',
        allowClear: true,
        width: '100%',
        theme: 'bootstrap'
    });

    window.allCustomerOptions = $('#customer_id').find('option').clone();

    function filterCustomersByBrand() {
        let brandOption = $('#brand_id option:selected');
        let customerSelect = $('#customer_id');
        let currentCustomerId = customerSelect.val();

        let brandId = brandOption.val();
        let customerIds = brandOption.data('customer-ids');
        let allowedIds = customerIds ? customerIds.toString().split(',').map(s => s.trim()) : [];

        if (customerSelect.hasClass('select2-hidden-accessible')) {
            customerSelect.select2('destroy');
        }

        customerSelect.empty();
        window.allCustomerOptions.each(function() {
            let option = $(this).clone();
            if (option.val() === '') {
                customerSelect.append(option);
                return;
            }
            if (!brandId || allowedIds.length === 0) {
                customerSelect.append(option);
                return;
            }
            if (allowedIds.includes(option.val().toString())) {
                customerSelect.append(option);
            }
        });

        customerSelect.select2({ placeholder: 'Pilih...', allowClear: true, width: '100%', theme: 'bootstrap' });

        if (currentCustomerId && customerSelect.find('option[value="' + currentCustomerId + '"]').length) {
            customerSelect.val(currentCustomerId).trigger('change');
        } else {
            customerSelect.val('').trigger('change');
        }
    }

    $('#brand_id').on('change', function() {
        filterCustomersByBrand();
    });

    const table = $('#feedback-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('delivery-note.feedback.index') }}",
            data: function(d) {
                d.status = currentStatus;
                d.date_from = $('#date_from').val();
                d.date_to = $('#date_to').val();
                d.customer_id = $('#customer_id').val();
                d.brand_id = $('#brand_id').val();
                d.sj_no = $('#sj_no').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'delivery_info', name: 'delivery_info', orderable: false },
            { data: 'formula_info', name: 'formula_info', orderable: false },
            { data: 'qty_info', name: 'qty_info', orderable: false, searchable: false },
            { data: 'status_info', name: 'status_info' },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ],
        order: [[1, 'desc']],
        responsive: false,
        pageLength: 5,
        lengthMenu: [[5, 10, 25, 50, -1], [5, 10, 25, 50, "Semua"]],
    });

    $(document).on('click', '.toggle-notes', function(e) {
        e.preventDefault();
        var wrapper = $(this).closest('.feedback-notes-wrapper');
        var shortText = wrapper.find('.feedback-notes-short');
        var fullText = wrapper.find('.feedback-notes-full');
        
        if (fullText.is(':visible')) {
            fullText.hide();
            shortText.show();
            $(this).text('Lihat Selengkapnya');
        } else {
            shortText.hide();
            fullText.show();
            $(this).text('Sembunyikan');
        }
    });

    $('.status-filter').on('click', function(e) {
        e.preventDefault();
        currentStatus = $(this).data('status');
        $('.status-filter').removeClass('active');
        $(this).addClass('active');
        filterApplied = true;
        $('#btn-export-excel').removeClass('disabled');
        table.ajax.reload(function() { updateStatusCounts(); });
    });

    $('#btn-filter').on('click', function() {
        filterApplied = true;
        $('#btn-export-excel').removeClass('disabled');
        table.ajax.reload(function() { updateStatusCounts(); });
    });

    $('#btn-reset').on('click', function() {
        $('#date_from').val('');
        $('#date_to').val('');
        $('#sj_no').val('');
        $('#customer_id').val('').trigger('change.select2');
        $('#brand_id').val('').trigger('change.select2');
        // Restore all customer options
        setTimeout(function() {
            let cs = $('#customer_id');
            if (cs.hasClass('select2-hidden-accessible')) cs.select2('destroy');
            cs.empty();
            window.allCustomerOptions.each(function() { cs.append($(this).clone()); });
            cs.select2({ placeholder: 'Pilih...', allowClear: true, width: '100%', theme: 'bootstrap' });
            cs.val('').trigger('change');
        }, 100);
        currentStatus = 'all';
        $('.status-filter').removeClass('active');
        $('.status-filter[data-status="all"]').addClass('active');
        filterApplied = true;
        $('#btn-export-excel').removeClass('disabled');
        table.ajax.reload(function() { updateStatusCounts(); });
    });

    $('#date_from, #date_to, #customer_id, #brand_id, #sj_no').on('change keyup', function() {
        filterApplied = false;
        $('#btn-export-excel').addClass('disabled');
    });

    $('#btn-export-excel').on('click', function(e) {
        if ($(this).hasClass('disabled')) {
            e.preventDefault();
            Swal.fire({
                icon: 'warning',
                title: 'Filter Belum Diterapkan',
                text: 'Silakan klik tombol Filter / Reset / status terlebih dahulu sebelum export.'
            });
            return;
        }
        let url = $(this).attr('href').split('?')[0];
        let params = new URLSearchParams();
        if ($('#date_from').val()) params.set('date_from', $('#date_from').val());
        if ($('#date_to').val()) params.set('date_to', $('#date_to').val());
        if ($('#customer_id').val()) params.set('customer_id', $('#customer_id').val());
        if ($('#brand_id').val()) params.set('brand_id', $('#brand_id').val());
        if ($('#sj_no').val()) params.set('sj_no', $('#sj_no').val());
        if (currentStatus !== 'all') params.set('status', currentStatus);
        let qs = params.toString();
        window.location.href = qs ? url + '?' + qs : url;
        e.preventDefault();
    });

    function updateStatusCounts() {
        $.get("{{ route('delivery-note.feedback.index') }}", {
            get_counts: true,
            date_from: $('#date_from').val(),
            date_to: $('#date_to').val(),
            customer_id: $('#customer_id').val(),
            brand_id: $('#brand_id').val(),
            sj_no: $('#sj_no').val(),
        }).done(function(data) {
                $('.status-filter[data-status="pending"]').find('.status-count').text(data.pending || 0);
                $('.status-filter[data-status="received"]').find('.status-count').text(data.received || 0);
                $('.status-filter[data-status="revision"]').find('.status-count').text(data.revision || '0 baru, 0 dikerjakan');
                $('.status-filter[data-status="cancelled"]').find('.status-count').text(data.cancelled || 0);
                const total = (data.pending || 0) + (data.received || 0) + (data.revision_total || 0) + (data.cancelled || 0);
                $('.status-filter[data-status="all"]').find('.status-count').text(total);
            });
    }
    
    // Permission per status (dari server)
    const allowedStatuses = {
        received:  {{ auth()->user()->can('feedback received sample')  ? 'true' : 'false' }},
        revision:  {{ auth()->user()->can('feedback revision sample')  ? 'true' : 'false' }},
        cancelled: {{ auth()->user()->can('feedback cancelled sample') ? 'true' : 'false' }},
    };

    $(document).on('click', '.btn-feedback', function() {
        const itemId   = $(this).data('item-id');
        const formula  = $(this).data('formula');
        const status   = $(this).data('status');
        const notesRaw = $(this).data('notes');

        $('#item-id').val(itemId);
        $('#modal-formula').text(formula);
        $('#status').val(status || '');
        $('#feedback_notes').val('');

        // Render riwayat catatan
        const historyList = $('#notes-history-list');
        historyList.empty();

        let notes = [];
        try { notes = JSON.parse(notesRaw || '[]'); } catch(e) {}

        if (notes.length > 0) {
            notes.forEach(function(entry, i) {
                const isLast = (i === notes.length - 1);
                const borderColor = isLast ? '#5bc0de' : '#ddd';
                const opacity = isLast ? '1' : '0.7';
                historyList.append(
                    `<div style="border-left:3px solid ${borderColor}; padding:4px 8px; margin-bottom:6px; opacity:${opacity};">
                        <small class="text-muted">${entry.name || '-'} &middot; ${entry.at || '-'}</small><br>
                        <span style="font-style:italic;">"${$('<div>').text(entry.note || '').html()}"</span>
                    </div>`
                );
            });
            $('#notes-history').show();
        } else {
            $('#notes-history').hide();
        }

        // Filter dropdown sesuai permission
        $('#status option[value="received"]').toggle(allowedStatuses.received);
        $('#status option[value="revision"]').toggle(allowedStatuses.revision);
        $('#status option[value="cancelled"]').toggle(allowedStatuses.cancelled);

        $('#feedbackModal').modal('show');
    });

    $('#feedback-form').on('submit', function(e) {
        e.preventDefault();
        
        const itemId = $('#item-id').val();
        const status = $('#status').val();
        const feedbackNotes = $('#feedback_notes').val();
        
        if (!status) {
            Swal.fire({
                icon: 'warning',
                title: 'Peringatan',
                text: 'Silakan pilih status terlebih dahulu'
            });
            return;
        }
        
        $.ajax({
            url: "{{ route('delivery-note.feedback.update-item-status', ':id') }}".replace(':id', itemId),
            type: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                status: status,
                feedback_notes: feedbackNotes
            },
            success: function(response) {
                if (response.success) {
                    $('#feedbackModal').modal('hide');
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: response.message,
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        table.ajax.reload();
                        updateStatusCounts();
                    });
                }
            },
            error: function(xhr) {
                let errorMessage = 'Terjadi kesalahan saat menyimpan feedback';
                
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    const errors = xhr.responseJSON.errors;
                    errorMessage = Object.values(errors).flat().join('\n');
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                }
                
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: errorMessage
                });
            }
        });
    });
    @endcan

    // Ganti Formulasi Trial
    $(document).on('click', '.btn-ganti-formula', function() {
        const itemId = $(this).data('item-id');
        $('#ganti-formula-item-id').val(itemId);
        $('#gantiFormulaModal').modal('show');
    });

    $('#gantiFormulaModal').on('shown.bs.modal', function() {
        if (!$('#ganti-formula-select').hasClass('select2-hidden-accessible')) {
            $('#ganti-formula-select').select2({
                placeholder: 'Cari formulasi...',
                allowClear: true,
                theme: 'bootstrap',
                dropdownParent: $('#gantiFormulaModal'),
                ajax: {
                    url: "{{ route('delivery-note.feedback.search-formulas-release') }}",
                    dataType: 'json',
                    delay: 300,
                    data: function(params) {
                        return {
                            q: params.term,
                            page: params.page || 1
                        };
                    },
                    processResults: function(data) {
                        return {
                            results: data.results,
                            pagination: data.pagination
                        };
                    },
                    cache: true
                },
                minimumInputLength: 0
            });
        }
    });

    $('#ganti-formula-select').on('change', function() {
        $('#ganti-formula-selected-id').val($(this).val());
    });

    $('#ganti-formula-form').on('submit', function(e) {
        e.preventDefault();

        const formulaId = $('#ganti-formula-selected-id').val();
        if (!formulaId) {
            Swal.fire({ icon: 'warning', title: 'Peringatan', text: 'Silakan pilih formulasi terlebih dahulu' });
            return;
        }

        $.ajax({
            url: "{{ route('delivery-note.feedback.replace-formula') }}",
            method: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                item_id: $('#ganti-formula-item-id').val(),
                formula_id: formulaId,
            },
            success: function(response) {
                if (response.success) {
                    $('#gantiFormulaModal').modal('hide');
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: response.message,
                        timer: 1500,
                        showConfirmButton: false
                    }).then(function() {
                        table.ajax.reload();
                        updateStatusCounts();
                    });
                }
            },
            error: function(xhr) {
                let msg = 'Terjadi kesalahan';
                if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                Swal.fire({ icon: 'error', title: 'Error', text: msg });
            }
        });
    });

    $('#gantiFormulaModal').on('hidden.bs.modal', function() {
        $('#ganti-formula-select').val(null).trigger('change');
        $('#ganti-formula-selected-id').val('');
    });

    // Init tooltip untuk badge catatan
    $(document).on('mouseenter', '.btn-show-notes', function() {
        $(this).tooltip('show');
    });

    // Klik badge → buka modal riwayat
    $(document).on('click', '.btn-show-notes', function() {
        let notes = [];
        try {
            const b64 = $(this).data('notes-b64');
            notes = JSON.parse(atob(b64));
        } catch(e) {}

        const body = $('#notes-history-modal-body');
        body.empty();

        if (notes.length === 0) {
            body.html('<p class="text-muted text-center">Tidak ada catatan.</p>');
        } else {
            // Tampilkan dari terbaru ke terlama
            [...notes].reverse().forEach(function(entry, i) {
                const isFirst = (i === 0); // terbaru
                const border  = isFirst ? '#5bc0de' : '#ddd';
                const opacity = isFirst ? '1' : '0.7';
                const label   = isFirst ? '<span class="badge badge-info" style="font-size:9px;margin-left:4px;">Terbaru</span>' : '';
                const text    = $('<div>').text(entry.note || '').html();
                const name    = $('<div>').text(entry.name || '-').html();
                const at      = entry.at ? entry.at.substring(0, 16).replace('T', ' ') : '-';
                body.append(
                    `<div style="border-left:3px solid ${border}; padding:6px 10px; margin-bottom:8px; opacity:${opacity}; background:#fafafa; border-radius:0 4px 4px 0;">
                        <small class="text-muted"><i class="fa fa-user"></i> ${name} ${label} &nbsp;·&nbsp; <i class="fa fa-clock-o"></i> ${at}</small>
                        <div style="margin-top:4px; font-style:italic;">"${text}"</div>
                    </div>`
                );
            });
        }

        $('#notesHistoryModal').modal('show');
    });
});
</script>
@include('pages.admin.rnd.formula.partials.trial-action-script')
@endpush
