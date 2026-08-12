@extends('layouts.admin.app')
@section('title', $page)
@section('content')
 @php
    $prod = $item->production;
    $check = $prod?->check;
    $poItem = $check?->poItem;
    $uom = $check?->uom?->symbol ?? 'gr';

    $activities = $item->penimbangan?->activities ?? collect();
    $pendingCount = $activities->where('activity', 'PENDING')->count();
    $elapsedSeconds = 0;
    if ($item->penimbangan?->started_at) {
        $start = $item->penimbangan->started_at;
        $finish = $item->penimbangan->completed_at ?? now();
        $totalPendingSeconds = 0;
        $pendingTime = null;
        foreach ($activities as $act) {
            if ($act->activity === 'PENDING') {
                $pendingTime = $act->started_at;
            } elseif ($act->activity === 'RESUME' && $pendingTime) {
                $totalPendingSeconds += $act->started_at->diffInSeconds($pendingTime, true);
                $pendingTime = null;
            }
        }
        $elapsedSeconds = $finish->diffInSeconds($start, true) - $totalPendingSeconds;
    }
    $dm = (int) ($item->penimbangan?->durasi_menit ?? 0);
@endphp
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">

                <div class="panel panel-info">
                    <div class="panel-heading">
                        <h4 class="panel-title"><i class="fa fa-info-circle"></i> Info Produksi &amp; Produk</h4>
                    </div>
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr><th style="width:160px;">No. Batch</th><td><strong>{{ $item->batch_no }}</strong></td></tr>
                                    <tr><th>Produk</th><td>
                                        @php
                                            $productName = null;
                                            if ($poItem && $poItem->product) {
                                                $productName = ($poItem->product->brand->brand_name ?? '') . ' ' . $poItem->product->name;
                                            } elseif ($prod && $prod->product) {
                                                $productName = ($prod->product->brand->brand_name ?? '') . ' ' . $prod->product->name;
                                            }
                                        @endphp
                                        {{ $productName ?? '-' }}
                                    </td></tr>
                                    <tr><th>No. Formula</th><td>{{ $check?->formula?->formula_no ?? $prod?->formula?->formula_no ?? '-' }}</td></tr>
                                    <tr><th>Netto</th><td>{{ $fmt($prod?->netto ?? 0) }} {{ $uom }}</td></tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr><th style="width:160px;">Total Produksi</th><td>{{ $fmt($prod?->total_production ?? 0) }} {{ $uom }}</td></tr>
                                    <tr><th>Qty Produksi</th><td>{{ $fmt($prod?->qty_production ?? 0) }} pcs</td></tr>
                                    <tr><th>Tanggal Produksi</th><td>{{ $item->production_date ? date('d/m/Y', strtotime($item->production_date)) : '-' }}</td></tr>
                                    <tr><th>Waktu Mulai</th><td>{{ $item->penimbangan?->started_at ? date('d/m/Y H:i', strtotime($item->penimbangan->started_at)) : '-' }}</td></tr>
                                    <tr><th>Waktu Selesai</th><td>{{ $item->penimbangan?->completed_at ? date('d/m/Y H:i', strtotime($item->penimbangan->completed_at)) : '-' }}</td></tr>
                                    <tr><th>Durasi Efektif</th>
                                        <td>
                                            @if($dm > 0)
                                                @php
                                                    $d = intdiv($dm, 1440);
                                                    $sisa = $dm % 1440;
                                                    $h = intdiv($sisa, 60);
                                                    $m = $sisa % 60;
                                                @endphp
                                                @if($d > 0){{ $d }} hari @endif{{ $h }} jam {{ $m }} menit
                                                @if($pendingCount > 0) <small class="text-muted">({{ $pendingCount }}x tunda)</small> @endif
                                            @elseif($elapsedSeconds > 0)
                                                @php $h = floor($elapsedSeconds / 3600); $m = floor(($elapsedSeconds % 3600) / 60); @endphp
                                                {{ $h }} jam {{ $m }} menit
                                                @if($pendingCount > 0) <small class="text-muted">({{ $pendingCount }}x tunda)</small> @endif
                                            @else
                                                -
                                            @endif
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="panel panel-info" id="keterangan-panel">
                    <div class="panel-heading">
                        <h4 class="panel-title"><i class="fa fa-sticky-note"></i> Keterangan
                            <small class="text-muted pull-right" id="keterangan-status" style="font-size:11px;margin-top:4px;"></small>
                        </h4>
                    </div>
                    <div class="panel-body">
                        <textarea class="form-control" id="keterangan-input" rows="3" placeholder="Tulis catatan/keterangan penimbangan..." style="resize:vertical;">{{ $item->penimbangan?->notes ?? '' }}</textarea>
                    </div>
                </div>

                <form method="POST" action="{{ route('ppic.produksi.penimbangan.finish', $item->id) }}" id="main-form">
                    @csrf
                    <input type="hidden" name="pending_note" id="pending-note" value="">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover">
                            <thead>
                                <tr>
                                    <th style="width:30px;">No</th>
                                    <th>Nama Bahan</th>
                                    <th>No. Batch BB</th>
                                    <th>Qty Dibutuhkan</th>
                                    <th>Qty Ditimbang</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $no = 0; @endphp
                                @forelse($daftarTimbang as $i => $group)
                                    @php $batchCount = count($group->batches); @endphp
                                    @foreach($group->batches as $bi => $batch)
                                    @php $no++; @endphp
                                    <tr>
                                        @if($bi === 0)
                                        <td class="text-center" rowspan="{{ $batchCount }}">{{ $i + 1 }}</td>
                                        <td rowspan="{{ $batchCount }}">
                                            <strong>{{ $group->nama_bahan }}</strong><br>
                                            <small class="text-muted"><i class="fa fa-building"></i> {{ $group->supplier_display }}</small>
                                        </td>
                                        @endif
                                        <td>
                                            @if(($batch->reserve_id ?? null) && ($batch->reserve_status ?? '') === 'Pending' && ($group->available_stocks ?? collect())->isNotEmpty())
                                            <select class="form-control input-sm batch-select" data-reserve-id="{{ $batch->reserve_id }}" style="min-width:180px;">
                                                @foreach($group->available_stocks as $s)
                                                @php
                                                    $sFactor = (float) $s->qty_total > 0 ? (float) $s->original_qty / (float) $s->qty_total : 0;
                                                    $sOrigAvail = $sFactor > 0 ? round($sFactor * (float) $s->qty_available, 3) : 0;
                                                @endphp
                                                <option value="{{ $s->id }}" {{ (int) $s->id === (int) $batch->stock_id ? 'selected' : '' }}>
                                                    {{ $s->batch_number }} ({{ fmt_qty($s->qty_available) }} gr)
                                                </option>
                                                @endforeach
                                            </select>
                                            @else
                                                @if($batch->batch_no === '-')
                                                    <span class="text-muted"><i class="fa fa-minus"></i> -</span>
                                                @else
                                                    <span class="batch-label">{{ $batch->batch_no }}</span>
                                                @endif
                                            @endif
                                        </td>
                                        <td class="text-right">{{ fmt_qty($batch->qty_required) }} gr</td>
                                        <td>
                                            <input type="hidden" name="stock_id[]" value="{{ $batch->stock_id }}">
                                            <input type="hidden" name="ingredient_master_id[]" value="{{ $batch->ingredient_master_id }}">
                                            <input type="hidden" name="supplier_name[]" value="{{ $batch->supplier_name }}">
                                            <input type="hidden" name="nama_bahan[]" value="{{ $group->nama_bahan }}">
                                            <input type="hidden" name="qty_required[]" value="{{ $batch->qty_required }}">
                                            @php
                                                $defaultQty = $batch->qty_required;
                                                if ($batch->existing_id && $batch->qty_actual > 0) {
                                                    $defaultQty = $batch->qty_actual;
                                                }
                                                $qtyVal = fmt_qty($defaultQty);
                                            @endphp
                                            <input type="text" name="qty_actual[]" value="{{ $qtyVal }}" class="form-control input-sm input-qty" style="width:150px;text-align:right;" placeholder="0" inputmode="decimal">
                                        </td>
                                        <td class="penimbangan-status" data-stock="{{ $batch->stock_id }}">
                                            @php $weighed = $batch->status === 'SudahDitimbang'; @endphp
                                            <button type="button" class="btn btn-sm btn-weigh {{ $weighed ? 'btn-success' : 'btn-default' }}" data-stock="{{ $batch->stock_id }}" data-ingredient="{{ $batch->ingredient_master_id }}" data-supplier="{{ $batch->supplier_name }}" data-bahan="{{ $group->nama_bahan }}" data-qty-required="{{ $batch->qty_required }}" data-weighed="{{ $weighed ? '1' : '0' }}">
                                                <i class="fa {{ $weighed ? 'fa-check-circle' : 'fa-circle-o' }}"></i>
                                                {{ $weighed ? 'Sudah Ditimbang' : 'Belum Ditimbang' }}
                                            </button>
                                            @if($weighed && $batch->operator_name)
                                                <br><small class="text-muted"><i class="fa fa-user"></i> {{ $batch->operator_name }}</small>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted">Tidak ada data bahan baku untuk batch ini.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($daftarTimbang->isNotEmpty())
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary" id="finish-btn"><i class="fa fa-check-circle"></i> Selesai Penimbangan</button>
                        @if($item->penimbangan?->started_at && !$item->penimbangan?->completed_at)
                            @if($item->penimbangan->status === 'diproses')
                                <button type="button" class="btn btn-warning" id="pending-btn"><i class="fa fa-pause"></i> Tunda</button>
                            @elseif($item->penimbangan->status === 'pending')
                                <a href="{{ route('ppic.produksi.penimbangan.lanjut-proses', $item->id) }}" class="btn btn-success" onclick="event.preventDefault(); document.getElementById('lanjut-form').submit();"><i class="fa fa-play"></i> Lanjutkan Proses</a>
                            @endif
                        @endif
                        <a href="{{ route('ppic.penimbangan.index') }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> Kembali</a>
                    </div>
                    @endif
                </form>

                @if($item->penimbangan?->status === 'pending')
                <form id="lanjut-form" method="POST" action="{{ route('ppic.produksi.penimbangan.lanjut-proses', $item->id) }}" style="display:none;">
                    @csrf
                </form>
                @endif

                <div class="modal fade" id="pending-modal" tabindex="-1">
                    <div class="modal-dialog modal-sm" style="margin-top:20vh;">
                        <div class="modal-content">
                            <div class="modal-header" style="border-bottom:1px solid #e0e0e0;padding:12px 15px;">
                                <button type="button" class="close" data-dismiss="modal" style="margin-top:-2px;">&times;</button>
                                <h4 class="modal-title" style="font-size:14px;"><i class="fa fa-pause"></i> Tunda Penimbangan</h4>
                            </div>
                            <div class="modal-body" style="padding:15px;">
                                <div class="form-group" style="margin-bottom:10px;">
                                    <label style="font-size:12px;font-weight:600;">Alasan</label>
                                    <textarea class="form-control" id="pending-note-input" rows="2" placeholder="Opsional" style="resize:vertical;font-size:13px;"></textarea>
                                </div>
                                <p class="text-muted small" style="font-size:11px;margin-bottom:0;"><i class="fa fa-info-circle"></i> Data yang sudah diisi akan tersimpan.</p>
                            </div>
                            <div class="modal-footer" style="border-top:1px solid #e0e0e0;padding:10px 15px;text-align:right;">
                                <button type="button" class="btn btn-default btn-sm" data-dismiss="modal" style="margin-right:5px;">Batal</button>
                                <button type="button" class="btn btn-warning btn-sm" id="pending-confirm"><i class="fa fa-pause"></i> Tunda & Simpan</button>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .btn-weigh.loading{pointer-events:none;opacity:.75}
    .btn-weigh.loading i.fa{animation:spin .8s linear infinite}
    @keyframes spin{0%{transform:rotate(0deg)}100%{transform:rotate(360deg)}}
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function parseIdNumber(str) {
    if (!str) return NaN;
    var s = String(str).replace(/\./g, '').replace(',', '.');
    return parseFloat(s);
}

function formatIdNumber(val) {
    if (isNaN(val) || val === 0) return '';
    var r = Math.round(val * 100) / 100;
    var rounded = Math.abs(val - r) < 0.00001 ? r : Math.ceil(val * 100) / 100;
    if (rounded === Math.floor(rounded)) {
        return String(Math.floor(rounded)).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }
    var s = rounded.toFixed(2).replace(/0+$/, '').replace(/\.$/, '');
    var parts = s.split('.');
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    return parts.length > 1 ? parts.join(',') : parts[0];
}

$(document).ready(function() {
    var $form = $('#main-form');
    var $btnSave = $form.find('#finish-btn');
    var $inputs = $form.find('input.input-qty');
    var $pendingBtn = $('#pending-btn');

    function checkAllFilled() {
        var allFilled = true;
        $inputs.each(function() {
            var val = parseIdNumber($(this).val());
            if (isNaN(val) || val <= 0) {
                allFilled = false;
                return false;
            }
        });
        $btnSave.prop('disabled', !allFilled);
    }

    var tandaiUrl = '{{ route('ppic.produksi.penimbangan.tandai', $item->id) }}';
    var csrfToken = '{{ csrf_token() }}';

    $inputs.on('input', checkAllFilled);

    $inputs.on('blur', function() {
        var val = parseIdNumber($(this).val());
        if (!isNaN(val) && val > 0) {
            $(this).val(formatIdNumber(val));
        }
    });

    var finishUrl = '{{ route('ppic.produksi.penimbangan.finish', $item->id) }}';
    var pendingUrl = '{{ route('ppic.produksi.penimbangan.pending', $item->id) }}';
    var indexUrl = '{{ route('ppic.penimbangan.index') }}';

    function ajaxSubmitForm(url, successMsg, convertQty) {
        if (convertQty) {
            $inputs.each(function() {
                var val = parseIdNumber($(this).val());
                $(this).val(isNaN(val) ? '' : val);
            });
        }

        Swal.fire({
            title: 'Memproses...',
            text: 'Mohon tunggu, data sedang disimpan.',
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false,
            didOpen: function() {
                Swal.showLoading();
            }
        });

        $.ajax({
            url: url,
            method: 'POST',
            data: $form.serialize(),
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            success: function(res) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: res && res.message ? res.message : successMsg,
                    confirmButtonColor: '#00a65a'
                }).then(function() {
                    window.location.href = indexUrl;
                });
            },
            error: function(xhr) {
                var msg = 'Terjadi kesalahan saat menyimpan.';
                if (xhr.responseJSON) {
                    if (xhr.responseJSON.message) msg = xhr.responseJSON.message;
                    else if (xhr.responseJSON.errors) {
                        msg = $.map(xhr.responseJSON.errors, function(v) { return v[0]; }).join('<br>');
                    }
                }
                Swal.fire({ icon: 'error', title: 'Gagal!', html: msg, confirmButtonColor: '#d33' });
            }
        });
    }

    $form.on('submit', function(e) {
        var isFinish = ($form.attr('action') || '').indexOf('/selesai') !== -1;
        if (!isFinish) {
            return;
        }

        e.preventDefault();
        ajaxSubmitForm(finishUrl, 'Penimbangan selesai, menunggu QC.', true);
    });

    $('.btn-weigh').on('click', function() {
        var $btn = $(this);
        var $row = $btn.closest('tr');
        var $input = $row.find('input.input-qty');
        var isWeighed = $btn.data('weighed') == 1;
        var newVal = isWeighed ? 0 : 1;

        if (newVal === 1) {
            var qty = parseIdNumber($input.val());
            if (isNaN(qty) || qty <= 0) {
                alert('Isi qty ditimbang terlebih dahulu.');
                $input.focus();
                return;
            }
        }

        var stockId = $btn.data('stock') || '';
        var payload = {
            _token: csrfToken,
            stock_id: stockId,
            qty_actual: newVal === 1 ? parseIdNumber($input.val()) : 0,
            qty_required: $btn.data('qty-required') || 0,
            is_weighed: newVal
        };
        if (!stockId) {
            payload.ingredient_master_id = $btn.data('ingredient') || '';
            payload.supplier_name = $btn.data('supplier') || '';
            payload.nama_bahan = $btn.data('bahan') || '';
        }

        var oldHtml = $btn.html();
        $btn.addClass('loading').html('<i class="fa fa-spinner"></i> Memproses...').prop('disabled', true);
        $.ajax({
            url: tandaiUrl,
            method: 'POST',
            data: payload,
            success: function(res) {
                $btn.data('weighed', newVal)
                    .toggleClass('btn-success', newVal === 1)
                    .toggleClass('btn-default', newVal !== 1);
                $btn.empty().append(
                    '<i class="fa ' + (newVal === 1 ? 'fa-check-circle' : 'fa-circle-o') + '"></i> ' +
                    (newVal === 1 ? 'Sudah Ditimbang' : 'Belum Ditimbang')
                );
                var $cell = $btn.closest('td');
                $cell.find('small.text-muted').remove();
                if (newVal === 1 && res.operator_name) {
                    $cell.append('<br><small class="text-muted"><i class="fa fa-user"></i> ' + res.operator_name + '</small>');
                }
                if (newVal === 0) {
                    var req = parseIdNumber($btn.data('qty-required'));
                    $input.val(formatIdNumber(isNaN(req) ? 0 : req));
                }
                checkAllFilled();
            },
            error: function(xhr) {
                var msg = 'Gagal menyimpan status.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }
                alert(msg);
            },
            complete: function() {
                $btn.removeClass('loading').prop('disabled', false);
            }
        });
    });

    checkAllFilled();

    // ===== UPDATE BATCH (pindah batch bahan) =====
    var updateBatchUrl = '{{ route('ppic.produksi.penimbangan.update-batch', $item->id) }}';
    $(document).on('change', '.batch-select', function() {
        var $select = $(this);
        var $row = $select.closest('tr');
        var reserveId = $select.data('reserve-id');
        var stockId = $select.val();

        $select.prop('disabled', true);
        $.ajax({
            url: updateBatchUrl,
            method: 'POST',
            data: { _token: csrfToken, reserve_id: reserveId, stock_id: stockId },
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            success: function(res) {
                $row.find('input[name="stock_id[]"]').val(res.data.stock_id);
                var $btn = $row.find('.btn-weigh');
                if ($btn.length) {
                    $btn.data('stock', res.data.stock_id);
                }
                Swal.fire({
                    icon: 'success',
                    title: 'Batch Diubah',
                    text: 'Batch menjadi: ' + res.data.batch_number + (res.data.weighed_updated ? '. Data penimbangan ikut diperbarui.' : '.'),
                    timer: 1500,
                    showConfirmButton: false
                });
            },
            error: function(xhr) {
                var msg = 'Gagal mengubah batch.';
                if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                Swal.fire({ icon: 'error', title: 'Gagal!', text: msg, confirmButtonColor: '#d33' });
            },
            complete: function() {
                $select.prop('disabled', false);
            }
        });
    });

    var notesUrl = '{{ route('ppic.produksi.penimbangan.update-notes', $item->id) }}';
    var $notesInput = $('#keterangan-input');
    var $notesStatus = $('#keterangan-status');
    var notesTimer = null;
    var notesSaved = true;

    function saveKeterangan() {
        clearTimeout(notesTimer);
        $notesStatus.removeClass('text-success text-danger').addClass('text-warning').text('Menyimpan...');
        $.ajax({
            url: notesUrl,
            method: 'POST',
            data: { _token: csrfToken, notes: $notesInput.val() },
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            success: function() {
                notesSaved = true;
                $notesStatus.removeClass('text-warning text-danger').addClass('text-success').text('Tersimpan');
            },
            error: function() {
                notesSaved = false;
                $notesStatus.removeClass('text-warning text-success').addClass('text-danger').text('Gagal menyimpan');
            }
        });
    }

    $notesInput.on('input', function() {
        notesSaved = false;
        $notesStatus.removeClass('text-success text-danger').addClass('text-warning').text('Mengetik...');
        clearTimeout(notesTimer);
        notesTimer = setTimeout(saveKeterangan, 800);
    });

    $notesInput.on('blur', function() {
        if (!notesSaved) saveKeterangan();
    });

    if ($pendingBtn.length) {
        $pendingBtn.on('click', function() {
            $('#pending-modal').modal('show');
        });
        $('#pending-confirm').on('click', function() {
            var note = $('#pending-note-input').val();
            $('#pending-note').val(note);
            $form.attr('action', pendingUrl);
            $('#pending-modal').modal('hide');
            ajaxSubmitForm(pendingUrl, 'Penimbangan di-pending. Data telah tersimpan.', true);
        });
    }
});
</script>
@endpush
