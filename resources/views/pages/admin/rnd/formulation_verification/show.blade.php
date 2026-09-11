@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-check-square-o"></i> Verifikasi Formulasi
                </h3>
            </div>
            <div class="panel-body">
                <div class="row">
                    <!-- Left Column: Information -->
                    <div class="col-md-7">
                        <h4 class="text-primary" style="margin-top: 0;">Informasi Purchase Order</h4>
                        <table class="table table-borderless table-condensed">
                            <tr>
                                <td width="35%"><strong>No. Purchase Order</strong></td>
                                <td width="5%">:</td>
                                <td>{{ $item->purchaseOrder->po_number ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Tanggal PO</strong></td>
                                <td>:</td>
                                <td>{{ $item->purchaseOrder && $item->purchaseOrder->po_date ? \Carbon\Carbon::parse($item->purchaseOrder->po_date)->format('d/m/Y') : '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Customer</strong></td>
                                <td>:</td>
                                <td>{{ $item->purchaseOrder && $item->purchaseOrder->customer ? $item->purchaseOrder->customer->full_name : '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Kategori</strong></td>
                                <td>:</td>
                                <td>
                                    @if($item->purchaseOrder && $item->purchaseOrder->category)
                                        <span class="badge badge-info">{{ $item->purchaseOrder->category->name }}</span>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Status PO</strong></td>
                                <td>:</td>
                                <td>
                                    @if($item->purchaseOrder && $item->purchaseOrder->statusOrder)
                                        <span class="badge badge-primary">{{ $item->purchaseOrder->statusOrder->name }}</span>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        </table>

                        <h4 class="text-primary" style="margin-top: 20px;">Informasi Formula & Produk</h4>
                        <table class="table table-borderless table-condensed">
                            <tr>
                                <td width="35%"><strong>No. Formula</strong></td>
                                <td width="5%">:</td>
                                <td>
                                    @php
                                        $formulaNo = '-';
                                        if ($item->formula_id && $item->formula) {
                                            $formulaNo = $item->formula->formula_no;
                                        }
                                    @endphp
                                    <strong class="text-primary">{{ $formulaNo }}</strong>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Nama Produk</strong></td>
                                <td>:</td>
                                <td>
                                    @php
                                        $productName = '-';
                                        $fromRnd = false;

                                        if ($item->product_id && $item->product) {
                                            $productName = $item->product->name;
                                        } elseif ($item->formula_id && $item->formula && $item->formula->product_name) {
                                            $productName = $item->formula->product_name;
                                            $fromRnd = true;
                                        } elseif ($item->description) {
                                            $productName = $item->description;
                                        }
                                    @endphp
                                    {{ $productName }} @if($fromRnd)<em><small class="text-muted"> RND</small></em>@endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Brand</strong></td>
                                <td>:</td>
                                <td>
                                    @php
                                        $brandName = '-';
                                        if ($item->formula_id && $item->formula) {
                                            $bpomProduct = DB::table('t_bpom_product')
                                                ->join('t_bpom', 't_bpom_product.bpom_id', '=', 't_bpom.id')
                                                ->join('m_brand', 't_bpom.brand_id', '=', 'm_brand.id')
                                                ->where('t_bpom_product.formula_id', $item->formula_id)
                                                ->select('m_brand.brand_name')
                                                ->first();

                                            if ($bpomProduct) {
                                                $brandName = $bpomProduct->brand_name;
                                            }
                                        }

                                        if ($brandName === '-' && $item->purchaseOrder && $item->purchaseOrder->brand) {
                                            $brandName = $item->purchaseOrder->brand->brand_name;
                                        }
                                    @endphp
                                    {{ $brandName }}
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Qty</strong></td>
                                <td>:</td>
                                <td>{{ number_format($item->qty, 0, ',', '.') }}</td>
                            </tr>
                            @if($item->netto && $item->uom)
                            <tr>
                                <td><strong>Netto</strong></td>
                                <td>:</td>
                                <td>
                                    @php
                                        $netto = floatval($item->netto);
                                        if ($netto == floor($netto)) {
                                            $nettoFormatted = number_format($netto, 0, ',', '');
                                        } else {
                                            $nettoFormatted = rtrim(rtrim(number_format($netto, 3, ',', ''), '0'), ',');
                                        }
                                    @endphp
                                    {{ $nettoFormatted }} {{ $item->uom->symbol ?? '' }}
                                </td>
                            </tr>
                            @endif
                        </table>
                    </div>

                    <!-- Right Column: Update Form -->
                    <div class="col-md-5">
                        <div class="panel panel-default" style="border: 2px solid #337ab7;">
                            <div class="panel-heading" style="background-color: #337ab7; color: white;">
                                <h4 class="panel-title" style="margin: 0;">
                                    <i class="fa fa-check-square-o"></i> Verifikasi Formulasi
                                </h4>
                            </div>
                            <div class="panel-body">
                                @can('update formulation verification')
                                    <form id="update-form">
                                        @csrf

                                        <div class="form-group">
                                            <label>Pilih Formula <small class="text-muted">(opsional — ganti formula)</small></label>
                                            <select name="formula_id" id="formula_id" class="form-control select2-formula">
                                                <option value="">-- Pilih Formula --</option>
                                                @if($item->formula_id && $item->formula)
                                                    <option value="{{ $item->formula_id }}" selected>
                                                        {{ $item->formula->formula_no }} — {{ $item->formula->product_name ?: '-' }}
                                                    </option>
                                                @endif
                                            </select>
                                            <small class="text-muted">Kosongkan jika tidak ada perubahan formula</small>
                                        </div>

                                        <div class="form-group">
                                            <label>Status Verifikasi <span class="text-danger">*</span></label>
                                            <select name="status_verif" id="status_verif" class="form-control" required>
                                                <option value="">-- Pilih Status --</option>
                                                <option value="PENDING_FORM" {{ $item->status_verif == 'PENDING_FORM' ? 'selected' : '' }}>Tertunda</option>
                                                <option value="VERIFIED_FORM" {{ $item->status_verif == 'VERIFIED_FORM' ? 'selected' : '' }}>Terverifikasi</option>
                                                <option value="CANCELED_FORM" {{ $item->status_verif == 'CANCELED_FORM' ? 'selected' : '' }}>Dibatalkan</option>
                                            </select>
                                        </div>

                                        <div class="form-group">
                                            <label>Keterangan</label>
                                            <textarea name="notes" id="notes" class="form-control" rows="3"
                                                      placeholder="Catatan atau keterangan tambahan...">{{ $item->notes }}</textarea>
                                        </div>

                                        <div class="form-group">
                                            <label>Scale Up <span class="text-danger">*</span></label>
                                            <select name="is_scaleup" id="is_scaleup" class="form-control" required>
                                                <option value="0" {{ !$item->is_scaleup ? 'selected' : '' }}>Tidak</option>
                                                <option value="1" {{ $item->is_scaleup ? 'selected' : '' }}>Ya</option>
                                            </select>
                                        </div>

                                        <div class="form-group" style="margin-top: 20px;">
                                            <button type="submit" class="btn btn-primary btn-block">
                                                <i class="fa fa-save"></i> Simpan Verifikasi
                                            </button>
                                        </div>
                                    </form>
                                @else
                                    <div class="form-group">
                                        <label>Status Verifikasi</label>
                                        <div class="form-control-static">
                                            @php
                                                $statusDisplay = 'Tertunda';
                                                $badgeClass = 'badge-warning';

                                                if ($item->status_verif == 'VERIFIED_FORM') {
                                                    $statusDisplay = 'Terverifikasi';
                                                    $badgeClass = 'badge-success';
                                                } elseif ($item->status_verif == 'CANCELED_FORM') {
                                                    $statusDisplay = 'Dibatalkan';
                                                    $badgeClass = 'badge-danger';
                                                } elseif ($item->status_verif == 'PENDING_FORM') {
                                                    $statusDisplay = 'Tertunda';
                                                    $badgeClass = 'badge-warning';
                                                }
                                            @endphp
                                            <span class="badge {{ $badgeClass }}" style="font-size: 14px; padding: 6px 12px;">
                                                {{ $statusDisplay }}
                                            </span>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label>Keterangan</label>
                                        <div class="form-control-static" style="min-height: 80px; padding: 10px; background-color: #f5f5f5; border-radius: 4px;">
                                            {{ $item->notes ?: '-' }}
                                        </div>
                                    </div>

                                    <div class="alert alert-info" style="margin-top: 20px; margin-bottom: 0;">
                                        <i class="fa fa-info-circle"></i> Anda tidak memiliki akses untuk mengubah verifikasi ini.
                                    </div>
                                @endcan
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Riwayat Perubahan Formula --}}
                @if($item->verificationLogs->isNotEmpty())
                <div class="row" style="margin-top: 24px;">
                    <div class="col-md-12">
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <h4 class="panel-title">
                                    <i class="fa fa-history"></i> Riwayat Perubahan Formula
                                </h4>
                            </div>
                            <div class="panel-body" style="padding:0;">
                                <table class="table table-bordered" style="margin-bottom:0;">
                                    <thead>
                                        <tr>
                                            <th width="5%">#</th>
                                            <th width="12%">Waktu</th>
                                            <th width="8%">Aksi</th>
                                            <th width="18%">Formula Lama</th>
                                            <th width="18%">Formula Baru</th>
                                            <th>Diubah Oleh</th>
                                            <th width="12%">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($item->verificationLogs as $i => $log)
                                        <tr>
                                            <td>{{ $i + 1 }}</td>
                                            <td>{{ $log->created_at->format('d/m/Y H:i') }}</td>
                                            <td>
                                                @php
                                                    $actionLabels = ['attach' => 'Taut', 'change' => 'Ganti', 'remove' => 'Hapus', 'rollback' => 'Rollback'];
                                                    $actionColors = ['attach' => 'success', 'change' => 'warning', 'remove' => 'danger', 'rollback' => 'info'];
                                                @endphp
                                                <span class="label label-{{ $actionColors[$log->action] ?? 'default' }}">
                                                    {{ $actionLabels[$log->action] ?? $log->action }}
                                                </span>
                                            </td>
                                            <td>
                                                @if($log->oldFormula)
                                                    <strong>{{ $log->oldFormula->formula_no }}</strong>
                                                    @if($log->oldFormula->product_name)
                                                        <br><small>{{ $log->oldFormula->product_name }}</small>
                                                    @endif
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($log->newFormula)
                                                    <strong>{{ $log->newFormula->formula_no }}</strong>
                                                    @if($log->newFormula->product_name)
                                                        <br><small>{{ $log->newFormula->product_name }}</small>
                                                    @endif
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td>{{ $log->changedBy ? $log->changedBy->name : '-' }}</td>
                                            <td>
                                                @can('update formulation verification')
                                                    @if($log->action !== 'rollback' && $log->old_formula_id)
                                                        <button type="button" class="btn btn-info btn-xs btn-rollback"
                                                                data-log-id="{{ $log->id }}">
                                                            <i class="fa fa-undo"></i> Rollback
                                                        </button>
                                                    @endif
                                                @endcan
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                {{-- Status Konfirmasi Pesan --}}
                <div class="row" style="margin-top: 24px;">
                    <div class="col-md-12" id="diskusi" style="display:flex;flex-direction:column;">
                        <h4 class="text-primary" style="margin:0;"><i class="fa fa-comments"></i> Diskusi</h4>
                        <hr style="margin-top:5px;">
                        <div style="margin-bottom:12px;border:1px solid #e0e0e0;border-radius:8px;overflow:hidden;">
                            <div style="background:#f8f9fa;padding:8px 14px;">
                                <strong style="font-size:13px;"><i class="fa fa-history text-info"></i> Status Konfirmasi Pesan</strong>
                            </div>
                            <div style="padding:12px;background:#fafafa;">
                                <div id="aksi-status-list"><div class="text-muted" style="font-size:12px;">Memuat...</div></div>
                            </div>
                        </div>

                        <div class="form-group" style="margin-top: 8px;">
                            <a href="{{ route('formulation-verification.index') }}" class="btn btn-default">
                                <i class="fa fa-arrow-left"></i> Kembali ke List
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
.table-borderless td {
    border: none !important;
    padding: 5px 8px !important;
}
.table-condensed td {
    padding: 5px 8px !important;
}
@media (max-width: 768px) {
    .col-md-7, .col-md-5 {
        margin-bottom: 20px;
    }
}
.bubble-wrap:hover .bubble-chevron { display: flex !important; }
#chat-box { background: #e5ddd5 !important; }
@media (max-width: 991px) {
    #chat-box { height: 350px !important; }
    .col-md-6 { width: 100% !important; }
}
.bubble-chevron { display:none;position:absolute;top:-8px;right:-8px;width:22px;height:22px;border-radius:50%;background:#fff;box-shadow:0 1px 4px rgba(0,0,0,0.25);align-items:center;justify-content:center;cursor:pointer;z-index:10;font-size:12px;color:#555;border:none;padding:0;line-height:1; }
.bubble-dropdown { position:absolute;top:26px;background:#fff;border-radius:6px;box-shadow:0 4px 16px rgba(0,0,0,0.18);min-width:130px;z-index:100;overflow:hidden; }
.bubble-dropdown a { display:flex;align-items:center;gap:10px;padding:9px 14px;font-size:13px;color:#333;text-decoration:none; }
.bubble-dropdown a:hover { background:#f5f5f5; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    $('.select2-formula').select2({
        placeholder: 'Cari formula...',
        allowClear: true,
        ajax: {
            url: '{{ route("formulation-verification.search-formulas") }}',
            dataType: 'json',
            delay: 250,
            data: function(params) {
                return { q: params.term };
            },
            processResults: function(data) {
                return data;
            },
            cache: true
        },
        minimumInputLength: 1,
    });

    $('#update-form').on('submit', function(e) {
        e.preventDefault();

        var statusVerif = $('#status_verif').val();
        var notes = $('#notes').val();
        var formulaId = $('#formula_id').val();
        var isScaleup = $('#is_scaleup').val();

        if (!statusVerif) {
            Swal.fire({
                icon: 'warning',
                title: 'Peringatan',
                text: 'Silakan pilih Status Verifikasi terlebih dahulu'
            });
            return;
        }

        var confirmText = 'Apakah Anda yakin ingin menyimpan verifikasi ini?';
        var oldFormulaId = '{{ $item->formula_id }}';

        if (formulaId && formulaId !== oldFormulaId) {
            confirmText = 'Formula akan diubah. Apakah Anda yakin?';
        }

        Swal.fire({
            title: 'Konfirmasi',
            text: confirmText,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya, Simpan!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Menyimpan...',
                    text: 'Mohon tunggu',
                    allowOutsideClick: false,
                    didOpen: () => { Swal.showLoading(); }
                });

                $.ajax({
                    url: '{{ route("formulation-verification.update-detail", $item->id) }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        status_verif: statusVerif,
                        notes: notes,
                        formula_id: formulaId || '',
                        is_scaleup: isScaleup,
                    },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil',
                                html: response.message,
                                timer: 2000,
                                showConfirmButton: true
                            }).then(() => { location.reload(); });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: response.message || 'Terjadi kesalahan'
                            });
                        }
                    },
                    error: function(xhr) {
                        let errorMessage = 'Terjadi kesalahan saat menyimpan data';
                        if (xhr.responseJSON && xhr.responseJSON.errors) {
                            errorMessage = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                        } else if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        }
                        Swal.fire({ icon: 'error', title: 'Error', html: errorMessage });
                    }
                });
            }
        });
    });

    $(document).on('click', '.btn-rollback', function() {
        var logId = $(this).data('log-id');

        Swal.fire({
            title: 'Rollback Formula?',
            text: 'PO item dan produk akan dikembalikan ke formula sebelumnya.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya, Rollback!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '{{ route("formulation-verification.rollback", $item->id) }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        log_id: logId,
                    },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil',
                                text: response.message,
                                timer: 2000,
                                showConfirmButton: true
                            }).then(() => { location.reload(); });
                        } else {
                            Swal.fire({ icon: 'error', title: 'Error', text: response.message });
                        }
                    },
                    error: function(xhr) {
                        Swal.fire({ icon: 'error', title: 'Error', text: 'Terjadi kesalahan' });
                    }
                });
            }
        });
    });
});
</script>
@endpush

@push('scripts')
<script>
(function() {
    var CONTEXT_TYPE = 'App\\Models\\PurchaseOrderItem';
    var CONTEXT_ID   = {{ $item->id }};

    function escHtml(str) { return $('<div>').text(str || '').html(); }

    function stripMd(s) { return (s || '').replace(/\*/g, '').trim(); }

    function formatNotes(notes) {
        if (!notes) return '';
        var lines = String(notes).split(/\r?\n/).map(function(l) { return l.trim(); }).filter(function(l) { return l; });
        if (!lines.length) return '';
        var plain = lines.map(function(l) { return stripMd(l); }).join('\n');
        return '<pre style="background:#f5f5f5;border:1px solid #e8e8e8;border-radius:4px;padding:8px;margin:6px 0 0;font-family:inherit;font-size:11px;line-height:1.6;color:#444;white-space:pre-wrap;">' + escHtml(plain) + '</pre>';
    }

    function statusBadge(s) {
        if (s === 'pending') return '<span class="label label-warning" style="font-size:11px;">⏳ Menunggu Konfirmasi</span>';
        if (s === 'approved') return '<span class="label label-success" style="font-size:11px;">✅ Sudah Dikonfirmasi</span>';
        if (s === 'rejected') return '<span class="label label-danger" style="font-size:11px;">❌ Tidak Dikonfirmasi</span>';
        if (s === 'cancelled') return '<span class="label label-default" style="font-size:11px;">🚫 Dibatalkan</span>';
        return '<span class="label label-default" style="font-size:11px;">' + (s || '-') + '</span>';
    }

    function loadAksiStatus() {
        var $list = $('#aksi-status-list');
        $list.html('<div class="text-muted" style="font-size:12px;">Memuat...</div>');
        $.get('{{ route("discussion.action-request.status") }}', {
            context_type: CONTEXT_TYPE,
            context_id: CONTEXT_ID
        }).done(function(res) {
            var actions = (res && res.actions) ? res.actions : [];
            if (!actions.length) {
                $list.html('<div class="text-muted" style="font-size:12px;">Belum ada pesan konfirmasi.</div>');
                return;
            }
            var rows = '';
            actions.forEach(function(a) {
                var resolved = a.resolved_by_name ? (a.status === 'approved'
                    ? '<span class="label label-success" style="font-size:10px;">✓ Dikonfirmasi</span>'
                    : escHtml(a.resolved_by_name)) : '';
                var note = a.notes ? formatNotes(a.notes) : '';
                var ket = (a.status === 'rejected' && a.keterangan) ? '<div style="font-size:11px;color:#c0392b;margin-top:4px;"><b>Keterangan:</b> ' + escHtml(a.keterangan) + '</div>' : '';
                rows += '<tr>'
                    + '<td style="vertical-align:top;white-space:nowrap;">' + statusBadge(a.status) + '</td>'
                    + '<td style="vertical-align:top;white-space:nowrap;">' + escHtml(a.requester_name||'-') + '</td>'
                    + '<td style="vertical-align:top;white-space:nowrap;">' + escHtml(a.created_at||'') + '</td>'
                    + '<td style="vertical-align:top;white-space:nowrap;">' + (a.resolved_at ? escHtml(a.resolved_at) : '') + (resolved ? '<div style="font-size:11px;color:#555;margin-top:2px;">' + resolved + '</div>' : '') + '</td>'
                    + '<td style="vertical-align:top;">' + note + ket + '</td>'
                    + '</tr>';
            });
            $list.html('<table class="table table-bordered table-condensed" style="margin:0;font-size:12px;">'
                + '<thead><tr>'
                + '<th style="width:14%;">Status</th>'
                + '<th style="width:18%;">Pengirim</th>'
                + '<th style="width:14%;">Waktu Kirim</th>'
                + '<th style="width:16%;">Waktu Respon</th>'
                + '<th>Detail Pesan</th>'
                + '</tr></thead><tbody>' + rows + '</tbody></table>');
        }).fail(function() {
            $list.html('<span class="text-danger" style="font-size:12px;">Gagal memuat status konfirmasi.</span>');
        });
    }

    loadAksiStatus();
})();
</script>
@endpush
