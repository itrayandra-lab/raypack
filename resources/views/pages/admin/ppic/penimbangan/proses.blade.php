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

                <form method="POST" action="{{ route('ppic.produksi.penimbangan.store', $item->id) }}" id="main-form">
                    @csrf
                    <input type="hidden" name="pending_note" id="pending-note" value="">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover">
                            <thead>
                                <tr>
                                    <th style="width:30px;">No</th>
                                    <th>Nama Bahan</th>
                                    <th>No. Batch BB</th>
                                    <th>Stok Tersedia</th>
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
                                            <small class="text-muted"><i class="fa fa-building"></i> {{ $group->supplier_name }}</small>
                                        </td>
                                        @endif
                                        <td>{{ $batch->batch_no }}</td>
                                        <td class="text-left" style="vertical-align:middle;">
                                            @if($group->is_unlimited)
                                                <span class="label label-info" style="font-size:12px;padding:5px 12px;background:linear-gradient(135deg,#d6eaf8,#aed6f1);color:#1a5276;">Unlimited</span>
                                            @else
                                                @php
                                                    $avail = (float)$group->qty_available;
                                                    $needed = (float)$group->qty_required_total;
                                                    $deficit = $needed - $avail;
                                                @endphp
                                                @if($deficit > 0)
                                                    <span class="stok-badge stok-danger">
                                                        <i class="fa fa-exclamation-triangle"></i> {{ fmt_qty($avail) }} {{ $group->uom }}<br>
                                                        <small style="font-weight:400;opacity:.85;">Kurang {{ fmt_qty($deficit) }}</small>
                                                    </span>
                                                @elseif($avail > 0)
                                                    <span class="stok-badge stok-ok">
                                                        <i class="fa fa-check-circle"></i> {{ fmt_qty($avail) }} {{ $group->uom }}
                                                    </span>
                                                @else
                                                    <span class="stok-badge stok-danger">
                                                        <i class="fa fa-times-circle"></i> 0 {{ $group->uom }}
                                                    </span>
                                                @endif
                                            @endif
                                        </td>
                                        <td>{{ fmt_qty($batch->qty_required) }} {{ $batch->uom }}</td>
                                        <td>
                                            <input type="hidden" name="stock_id[]" value="{{ $batch->stock_id }}">
                                            @php
                                                $defaultQty = $batch->qty_required;
                                                if ($batch->existing_id && $batch->qty_actual > 0) {
                                                    $defaultQty = $batch->qty_actual;
                                                }
                                                $raw = rtrim(rtrim(number_format($defaultQty, 10, '.', ''), '0'), '.');
                                                $parts = explode('.', $raw);
                                                $intPart = number_format((int)$parts[0], 0, '', '.');
                                                $qtyVal = isset($parts[1]) ? $intPart . ',' . $parts[1] : $intPart;
                                            @endphp
                                            <input type="text" name="qty_actual[]" value="{{ $qtyVal }}" class="form-control input-sm input-qty" style="width:150px;text-align:right;" placeholder="0" inputmode="decimal">
                                        </td>
                                        <td class="penimbangan-status" data-stock="{{ $batch->stock_id }}">
                                            @php $weighed = $batch->status === 'SudahDitimbang'; @endphp
                                            <button type="button" class="btn btn-sm btn-weigh {{ $weighed ? 'btn-success' : 'btn-default' }}" data-stock="{{ $batch->stock_id }}" data-weighed="{{ $weighed ? '1' : '0' }}">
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
                                    <td colspan="7" class="text-center text-muted">Tidak ada data bahan baku untuk batch ini.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($daftarTimbang->isNotEmpty())
                    <div class="form-group">
                        <button type="submit" formaction="{{ route('ppic.produksi.penimbangan.finish', $item->id) }}" class="btn btn-primary" id="finish-btn"><i class="fa fa-check-circle"></i> Selesai Penimbangan</button>
                        <button type="submit" class="btn btn-success" id="save-btn"><i class="fa fa-save"></i> Simpan Penimbangan</button>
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
    .stok-badge{display:inline-block;padding:4px 10px;border-radius:6px;font-size:12px;font-weight:600;line-height:1.3}
    .stok-ok{background:linear-gradient(135deg,#d4efdf,#a9dfbf);color:#1e8449}
    .stok-warn{background:linear-gradient(135deg,#fdebd0,#f5cba7);color:#b9770e}
    .stok-danger{background:linear-gradient(135deg,#fadbd8,#f1948a);color:#c0392b;animation:pulse 1.5s infinite}
    @keyframes pulse{0%,100%{opacity:1}50%{opacity:.7}}
    .btn-weigh.loading{pointer-events:none;opacity:.75}
    .btn-weigh.loading i.fa{animation:spin .8s linear infinite}
    @keyframes spin{0%{transform:rotate(0deg)}100%{transform:rotate(360deg)}}
</style>
@endpush

@push('scripts')
<script>
function parseIdNumber(str) {
    if (!str) return NaN;
    var s = String(str).replace(/\./g, '').replace(',', '.');
    return parseFloat(s);
}

function formatIdNumber(val) {
    if (isNaN(val) || val === 0) return '';
    var s = val.toFixed(10).replace(/\.?0+$/, '');
    var parts = s.split('.');
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    return parts.length > 1 ? parts.join(',') : parts[0];
}

$(document).ready(function() {
    var $form = $('#main-form');
    var $btnSave = $form.find('#finish-btn, #save-btn');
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

    $inputs.on('input', checkAllFilled);

    $inputs.on('blur', function() {
        var val = parseIdNumber($(this).val());
        if (!isNaN(val) && val > 0) {
            $(this).val(formatIdNumber(val));
        }
    });

    $form.on('submit', function() {
        $inputs.each(function() {
            var val = parseIdNumber($(this).val());
            $(this).val(isNaN(val) ? '' : val);
        });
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

        var oldHtml = $btn.html();
        $btn.addClass('loading').html('<i class="fa fa-spinner"></i> Memproses...').prop('disabled', true);
        $.ajax({
            url: tandaiUrl,
            method: 'POST',
            data: {
                _token: csrfToken,
                stock_id: $btn.data('stock'),
                qty_actual: newVal === 1 ? parseIdNumber($input.val()) : 0,
                is_weighed: newVal
            },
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
                    $input.val('');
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

    if ($pendingBtn.length) {
        $pendingBtn.on('click', function() {
            $('#pending-modal').modal('show');
        });
        $('#pending-confirm').on('click', function() {
            var note = $('#pending-note-input').val();
            $('#pending-note').val(note);
            $form.attr('action', '{{ route('ppic.produksi.penimbangan.pending', $item->id) }}');
            $form.submit();
        });
    }
});
</script>
@endpush
