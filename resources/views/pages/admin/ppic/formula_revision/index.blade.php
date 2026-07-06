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

                @if(session('success'))
                    <script>Swal.fire('Berhasil', '{{ session('success') }}', 'success');</script>
                @endif
                @if(session('warning'))
                    <script>Swal.fire('Perhatian', '{{ session('warning') }}', 'warning');</script>
                @endif
                @if(session('info'))
                    <script>Swal.fire({icon:'info',title:'Info',html:'{!! session('info') !!}'});</script>
                @endif

                @can('ppic.formula-revision.create')
                <div style="margin-bottom:10px;">
                    <button type="button" class="btn btn-success btn-sm" data-toggle="modal" data-target="#modal-buat-revisi">
                        <i class="fa fa-plus"></i> Buat Revisi Baru
                    </button>
                </div>
                @endcan

                {{-- Status Filter --}}
                <div class="row" style="margin-bottom:12px;">
                    <div class="col-md-12">
                        <div class="status-filter-container">
                            <div class="status-nav-wrapper">
                                <ul class="status-nav">
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter active" data-status="all">
                                            <span class="status-icon bg-gray"><i class="fa fa-list"></i></span>
                                            <div class="status-info">
                                                <span class="status-label">Semua</span>
                                                <span class="status-count">{{ $statusCounts['all'] ?? 0 }}</span>
                                            </div>
                                        </a>
                                    </li>
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter" data-status="pending">
                                            <span class="status-icon bg-warning"><i class="fa fa-clock-o"></i></span>
                                            <div class="status-info">
                                                <span class="status-label">Menunggu R&D</span>
                                                <span class="status-count">{{ $statusCounts['pending'] ?? 0 }}</span>
                                            </div>
                                        </a>
                                    </li>
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter" data-status="in_progress">
                                            <span class="status-icon bg-info"><i class="fa fa-refresh"></i></span>
                                            <div class="status-info">
                                                <span class="status-label">Sedang Diproses</span>
                                                <span class="status-count">{{ $statusCounts['in_progress'] ?? 0 }}</span>
                                            </div>
                                        </a>
                                    </li>
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter" data-status="selesai">
                                            <span class="status-icon bg-success"><i class="fa fa-check"></i></span>
                                            <div class="status-info">
                                                <span class="status-label">Selesai</span>
                                                <span class="status-count">{{ $statusCounts['selesai'] ?? 0 }}</span>
                                            </div>
                                        </a>
                                    </li>
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter" data-status="ditolak">
                                            <span class="status-icon bg-danger"><i class="fa fa-times"></i></span>
                                            <div class="status-info">
                                                <span class="status-label">Ditolak</span>
                                                <span class="status-count">{{ $statusCounts['ditolak'] ?? 0 }}</span>
                                            </div>
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table id="revision-table" class="table table-bordered table-striped" style="width:100%;">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Tanggal</th>
                                <th>PO</th>
                                <th>Formulasi</th>
                                <th>Produk</th>
                                <th>Perubahan</th>
                                <th>Alasan</th>
                                <th>Pengaju</th>
                                <th>Status</th>
                                <th>Formula Baru</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                    </table>
                </div>

            </div>
        </div>
    </div>
</div>



{{-- Modal Buat Revisi Baru --}}
@can('ppic.formula-revision.create')
<div class="modal fade" id="modal-buat-revisi" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-plus"></i> Buat Revisi Formulasi</h4>
            </div>
            <form id="form-buat-revisi">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label>Material Check <span class="text-danger">*</span></label>
                        <select name="check_id" id="check-select" class="form-control" required style="width:100%;">
                            <option value="">-- Cari PO / Formula --</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Alasan Revisi <span class="text-danger">*</span></label>
                        <textarea name="alasan" class="form-control" rows="2" required minlength="10" placeholder="Jelaskan alasan revisi..."></textarea>
                    </div>
                    <hr>
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                        <h5 style="margin:0;"><i class="fa fa-list"></i> Daftar Perubahan</h5>
                        <button type="button" class="btn btn-info btn-sm" id="btn-add-item"><i class="fa fa-plus"></i> Tambah Perubahan</button>
                    </div>
                    <div id="revision-items-container">
                        <div class="revision-item panel panel-default" style="padding:10px;margin-bottom:8px;">
                            <div class="row">
                                <div class="col-md-2">
                                    <label>Tipe <span class="text-danger">*</span></label>
                                    <select name="items[0][type]" class="form-control item-type" required>
                                        <option value="replace">Ganti</option>
                                        <option value="add">Tambah</option>
                                    </select>
                                </div>
                                <div class="col-md-4 col-old-wrap">
                                    <label>Bahan Lama</label>
                                    <select name="items[0][old_ingredient_master_id]" class="form-control old-ingredient">
                                        <option value="">-- Pilih dulu material check --</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label>Bahan Baru <span class="text-danger">*</span></label>
                                    <select name="items[0][new_ingredient_master_id]" class="form-control new-ingredient ingredient-ajax" required>
                                        <option value="">-- Pilih --</option>
                                    </select>
                                </div>
                                <div class="col-md-2" style="padding-top:24px;">
                                    <button type="button" class="btn btn-danger btn-xs btn-remove-item" disabled><i class="fa fa-times"></i></button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success" id="btn-submit-revisi"><i class="fa fa-paper-plane"></i> Ajukan Revisi</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .select2-container--default .select2-selection--single { height:34px; border:1px solid #ccc; border-radius:4px; }
    .select2-container--default .select2-selection--single .select2-selection__rendered { line-height:34px; }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height:34px; }
    .select2-dropdown { z-index: 9999; }
    .status-nav-wrapper {
        overflow-x: auto;
        padding-bottom: 10px;
    }
    .status-nav-wrapper::-webkit-scrollbar { display: none; }
    .status-nav {
        display: flex;
        list-style: none;
        padding: 0;
        margin: 0;
        gap: 12px;
        min-width: max-content;
    }
    .status-item { flex: 1; }
    .status-link {
        display: flex;
        align-items: center;
        padding: 10px 15px;
        background: #fff;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        text-decoration: none !important;
        transition: all 0.2s ease-in-out;
    }
    .status-link:hover {
        background: #fcfcfc;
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
        margin-right: 12px;
        color: #fff;
        font-size: 14px;
    }
    .bg-gray { background-color: #808b96; }
    .bg-warning { background-color: #f39c12; }
    .bg-info { background-color: #3498db; }
    .bg-success { background-color: #27ae60; }
    .bg-danger { background-color: #e74c3c; }
    .status-info {
        display: flex;
        flex-direction: column;
    }
    .status-label {
        font-size: 11px;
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
    .status-link.active .status-label { color: #337ab7; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function () {
    let currentStatusFilter = 'all';

    const table = $('#revision-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('ppic.formula-revision.index') }}",
            data: function(d) {
                d.status = currentStatusFilter === 'all' ? '' : currentStatusFilter;
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'tanggal', name: 'created_at', searchable: false },
            { data: 'po', name: 'po', orderable: false, searchable: false },
            { data: 'formula_no', name: 'formula_no', orderable: false, searchable: false },
            { data: 'produk', name: 'produk', orderable: false, searchable: false },
            { data: 'perubahan', name: 'perubahan', orderable: false, searchable: false },
            { data: 'alasan', name: 'alasan', orderable: false, searchable: false },
            { data: 'pengaju', name: 'pengaju', orderable: false, searchable: false },
            { data: 'status_badge', name: 'status', orderable: false, searchable: false },
            { data: 'formula_baru', name: 'formula_baru', orderable: false, searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false },
        ],
        order: [[1, 'desc']],
        pageLength: 10,
    });

    $('.status-filter').on('click', function() {
        const status = $(this).data('status');
        $('.status-filter').removeClass('active');
        $(this).addClass('active');
        currentStatusFilter = status;
        table.ajax.reload();
    });

    // ── Buat Trial Baru (via Swal) ──
    $(document).on('click', '.btn-proses', function () {
        const id = $(this).data('id');
        Swal.fire({
            title: 'Buat Trial Baru?',
            text: 'Revisi ini akan diproses dan Anda akan diarahkan ke halaman formulasi untuk membuat trial baru.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#337ab7',
            confirmButtonText: '<i class="fa fa-flask"></i> Ya, Buat Trial',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '{{ route("ppic.formula-revision.process", ":id") }}'.replace(':id', id),
                    type: 'POST',
                    data: { _token: '{{ csrf_token() }}' },
                    success: function (res) {
                        if (res.redirect) { window.location.href = res.redirect; }
                        else { Swal.fire('Berhasil', 'Revisi sedang diproses.', 'success'); table.ajax.reload(); }
                    },
                    error: function (xhr) {
                        const msg = xhr.responseJSON?.message || 'Gagal memproses revisi.';
                        Swal.fire('Error', msg, 'error');
                    }
                });
            }
        });
    });

    // ── Tolak Revisi (via Swal) ──
    $(document).on('click', '.btn-tolak', function () {
        const id = $(this).data('id');
        const formula = $(this).data('formula');
        const po = $(this).data('po');
        Swal.fire({
            title: 'Tolak Pengajuan Revisi',
            html: '<p>Tolak pengajuan revisi formulasi <strong>' + formula + '</strong> dari PO <strong>' + po + '</strong>.</p>' +
                  '<textarea id="alasan-tolak" class="form-control" rows="3" placeholder="Jelaskan alasan penolakan..."></textarea>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: '<i class="fa fa-times"></i> Tolak',
            cancelButtonText: 'Batal',
            preConfirm: function () {
                const note = Swal.getPopup().querySelector('#alasan-tolak').value;
                if (!note || note.trim() === '') { Swal.showValidationMessage('Alasan penolakan wajib diisi'); return false; }
                if (note.length < 5) { Swal.showValidationMessage('Alasan minimal 5 karakter'); return false; }
                return note;
            }
        }).then(function (result) {
            if (result.isConfirmed) {
                $.ajax({
                    url: '{{ route("ppic.formula-revision.reject", ":id") }}'.replace(':id', id),
                    type: 'POST',
                    data: { _token: '{{ csrf_token() }}', rnd_note: result.value },
                    success: function (res) {
                        Swal.fire('Ditolak', 'Pengajuan revisi ditolak.', 'success');
                        table.ajax.reload();
                    },
                    error: function (xhr) {
                        const msg = xhr.responseJSON?.message || xhr.responseJSON?.error || 'Gagal menolak revisi.';
                        Swal.fire('Error', msg, 'error');
                    }
                });
            }
        });
    });

    // ── Selesai Revisi (via Swal) ──
    $(document).on('click', '.btn-selesai', function () {
        const id = $(this).data('id');
        Swal.fire({
            title: 'Selesaikan Revisi Formulasi',
            html: '<div class="alert alert-info" style="font-size:12px;">Masukkan nomor formulasi baru (hasil trial) yang sudah di-release.</div>' +
                  '<div class="form-group"><label>Nomor Formula Baru <span class="text-danger">*</span></label>' +
                  '<input id="formula-no-input" class="form-control" placeholder="Cth: LCA/0286/002/290626" autofocus></div>' +
                  '<div class="form-group"><label>Catatan R&D</label><textarea id="catatan-selesai" class="form-control" rows="2" placeholder="Catatan tambahan (opsional)"></textarea></div>',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#27ae60',
            confirmButtonText: '<i class="fa fa-check"></i> Cari & Konfirmasi',
            cancelButtonText: 'Batal',
            preConfirm: function () {
                const formulaNo = $('#formula-no-input').val().trim();
                if (!formulaNo) { Swal.showValidationMessage('Masukkan nomor formula baru'); return false; }
                return formulaNo;
            }
        }).then(function (result) {
            if (result.isConfirmed && result.value) {
                $.ajax({
                    url: '{{ route("ppic.formula-revision.complete", ":id") }}'.replace(':id', id),
                    type: 'POST',
                    data: { _token: '{{ csrf_token() }}', formula_no: result.value, rnd_note: $('#catatan-selesai').val() },
                    success: function (res) {
                        Swal.fire('Berhasil', 'Revisi formulasi selesai.', 'success');
                        table.ajax.reload();
                    },
                    error: function (xhr) {
                        const msg = xhr.responseJSON?.message || 'Gagal menyelesaikan revisi.';
                        Swal.fire('Error', msg, 'error');
                    }
                });
            }
        });
    });

    // ── Buat Revisi Baru ──
    var itemIdx = 1;

    $('#modal-buat-revisi').on('shown.bs.modal', function () {
        var $modal = $(this);
        $modal.find('#check-select').select2({
            dropdownParent: $modal,
            placeholder: '-- Cari PO / Formula --',
            allowClear: true,
            width: '100%',
            ajax: {
                url: '{{ route("ppic.formula-revision.checks") }}',
                dataType: 'json',
                delay: 300,
                data: function (params) { return { q: params.term }; },
                processResults: function (data) { return { results: data.results }; },
            },
        }).on('change', function () {
            loadIngredients($modal);
        });

        initAllIngredientSelects($modal);
    });

    function initAllIngredientSelects($modal) {
        $modal.find('.old-ingredient').each(function () { initLocalSelect2($(this), $modal); });
        $modal.find('.new-ingredient').each(function () { initAjaxSelect2($(this), $modal); });
    }

    function initLocalSelect2($el, $modal) {
        if ($el.data('select2')) $el.select2('destroy');
        $el.select2({ dropdownParent: $modal, placeholder: '-- Pilih Bahan --', allowClear: true, width: '100%' });
    }

    function initAjaxSelect2($el, $modal) {
        if ($el.data('select2')) $el.select2('destroy');
        $el.select2({
            dropdownParent: $modal,
            placeholder: '-- Pilih Bahan --',
            allowClear: true,
            width: '100%',
            ajax: {
                url: '{{ route("ppic.material-check.get-ingredient-masters") }}',
                dataType: 'json',
                delay: 300,
                data: function (p) { return { search: p.term, page: p.page || 1 }; },
                processResults: function (data) {
                    return { results: data.results, pagination: { more: data.pagination.more } };
                },
                cache: true,
            },
            minimumInputLength: 0,
        });
    }

    function loadIngredients($modal) {
        var checkId = $modal.find('#check-select').val();
        if (!checkId) {
            $modal.find('.old-ingredient, .new-ingredient').each(function () {
                $(this).empty().append('<option value="">-- Pilih dulu material check --</option>');
            });
            return;
        }
        $.get('{{ route("ppic.formula-revision.checks.ingredients", ":id") }}'.replace(':id', checkId), function (res) {
            var opts = '<option value="">-- Pilih --</option>';
            res.ingredients.forEach(function (ing) {
                opts += '<option value="' + ing.id + '">' + ing.text + '</option>';
            });
            $modal.find('.old-ingredient').each(function () {
                $(this).empty().append(opts).val(null).trigger('change');
            });
            $modal.find('.new-ingredient').each(function () {
                $(this).empty().append(opts).val(null).trigger('change');
            });
        });
    }

    $(document).on('click', '#btn-add-item', function () {
        var $container = $('#revision-items-container');
        var $first = $container.find('.revision-item').first();

        $first.find('select').each(function () { if ($(this).data('select2')) $(this).select2('destroy'); });
        var rawHtml = $first.prop('outerHTML');
        var $modal = $('#modal-buat-revisi');
        initAllIngredientSelects($modal);

        var $raw = $(rawHtml);
        $raw.find('select').each(function () {
            $(this).attr('name', $(this).attr('name').replace(/\[\d+\]/, '[' + itemIdx + ']'));
        });
        $raw.find('select').val(null);
        $raw.find('.btn-remove-item').prop('disabled', false);

        $container.append($raw);
        initAllIngredientSelects($modal);

        itemIdx++;
    });

    $(document).on('click', '.btn-remove-item', function () {
        if ($(this).prop('disabled')) return;
        $(this).closest('.revision-item').remove();
    });

    $(document).on('change', '.item-type', function () {
        var $row = $(this).closest('.revision-item');
        var isAdd = $(this).val() === 'add';
        $row.find('.col-old-wrap').toggle(!isAdd);
        $row.find('.old-ingredient').prop('required', !isAdd);
    });

    // Submit via AJAX
    $('#form-buat-revisi').on('submit', function (e) {
        e.preventDefault();
        var $btn = $('#btn-submit-revisi').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Mengirim...');

        $.ajax({
            url: '{{ route("ppic.formula-revision.store") }}',
            type: 'POST',
            data: $(this).serialize(),
            success: function (res) {
                $('#modal-buat-revisi').modal('hide');
                Swal.fire('Berhasil', res.message, 'success');
                table.ajax.reload();
            },
            error: function (xhr) {
                var msg = xhr.responseJSON?.message || 'Gagal mengirim pengajuan.';
                if (xhr.responseJSON?.errors) {
                    var errs = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                    msg = errs;
                }
                Swal.fire('Error', msg, 'error');
            },
            complete: function () {
                $btn.prop('disabled', false).html('<i class="fa fa-paper-plane"></i> Ajukan Revisi');
            }
        });
    });

    $('#modal-buat-revisi').on('hidden.bs.modal', function () {
        $('#check-select').val(null).trigger('change');
        if ($('#check-select').data('select2')) $('#check-select').select2('destroy');
        $('#revision-items-container select').each(function () {
            if ($(this).data('select2')) $(this).select2('destroy');
        });
        var rawFirst = $('#revision-items-container .revision-item').first().prop('outerHTML');
        $('#revision-items-container').html(rawFirst);
        $('#revision-items-container .old-ingredient').empty().append('<option value="">-- Pilih dulu material check --</option>');
        $('#revision-items-container .new-ingredient').empty().append('<option value="">-- Pilih --</option>');
        itemIdx = 1;
    });
});
</script>
@endpush