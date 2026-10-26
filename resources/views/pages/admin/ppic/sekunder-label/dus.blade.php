@extends('layouts.admin.app')
@section('title', 'Detail Box ' . ($box->box_code ?? 'Dus'))
@section('content')
@php
    $pi = $box->productionItem;
    $prod = $pi?->production ?? null;
    $product = $prod?->product ?? null;
    $brand = $product?->brand ?? null;
    $uom = $prod?->uom ?? null;
    $netto = $prod?->netto ?? 0;
    $nettoFmt = $netto ? ((float)$netto == (int)$netto ? number_format((float)$netto, 0, ',', '.') : rtrim(rtrim(number_format((float)$netto, 3, ',', '.'), '0'), ',')) : null;
    $expDate = $pi?->expired_date ?? null;
    $expStr = $expDate ? date('my', strtotime($expDate)) : '-';
    $productLabel = trim(($brand->brand_name ?? '') . ' ' . ($product->name ?? $box->product_name));

    $statusQcMap = [
        'check_qc'  => ['label' => 'Check QC',     'class' => 'label-warning'],
        'qc_pass'   => ['label' => 'QC Release',    'class' => 'label-success'],
        'qc_fail'   => ['label' => 'Ditolak',       'class' => 'label-danger'],
        'karantina' => ['label' => 'Karantina',     'class' => 'label-info'],
    ];
    $statusGudangMap = [
        'draft'       => ['label' => 'Draft',        'class' => 'label-default'],
        'dikirim'     => ['label' => 'Dikirim',      'class' => 'label-primary'],
        'diterima'     => ['label' => 'Diterima',     'class' => 'label-success'],
        'dikeluarkan'  => ['label' => 'Dikeluarkan',  'class' => 'label-danger'],
        'dikembalikan' => ['label' => 'Return',       'class' => 'label-warning'],
    ];
    $sql = $statusQcMap[$box->qc_status] ?? ['label' => '-', 'class' => 'label-default'];
    $sgl = $statusGudangMap[$box->warehouse_status] ?? ['label' => '-', 'class' => 'label-default'];
@endphp
<div class="row">
    <div class="col-md-8 col-md-offset-2">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-qrcode"></i> Detail Box - {{ $box->box_code }}</h3>
                <div style="float:right;margin-top:-22px;">
                    <a href="{{ route('ppic.sekunder-label.index') }}" class="btn btn-default btn-xs"><i class="fa fa-arrow-left"></i> Kembali</a>
                </div>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered table-striped">
                            <tr><th style="width:150px;">ID Dus</th><td>{{ $box->box_code }}</td></tr>
                            <tr><th>No Dus</th><td>{{ $box->box_number }}</td></tr>
                            <tr><th>Produk</th><td>{{ $productLabel }}</td></tr>
                            @if($nettoFmt)
                            <tr><th>Berat Bersih</th><td>{{ $nettoFmt }} {{ $uom->symbol ?? 'gr' }}</td></tr>
                            @endif
                            <tr><th>No Batch</th><td>{{ $box->batch_number }}</td></tr>
                            <tr><th>Qty / Dus</th><td>{{ number_format((float)$box->total_units, 0, ',', '.') }} pcs</td></tr>
                            <tr>
                                <th>Packaging</th>
                                <td>
                                    @if($box->packaging_type === 'inner_box')
                                    <span class="label label-info">Inner Box</span>
                                    @else
                                    <span class="label label-default">Direct</span>
                                    @endif
                                    <div class="text-muted" style="font-size:11px;margin-top:3px;">{{ $box->packaging_summary }}</div>
                                </td>
                            </tr>
                            <tr><th>Expired</th><td>{{ $expStr }}</td></tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-bordered table-striped">
                            <tr><th style="width:150px;">Status QC</th><td><span class="label {{ $sql['class'] }}">{{ $sql['label'] }}</span></td></tr>
                            <tr>
                                <th>Status Gudang</th>
                                <td>
                                    <span class="label {{ $sgl['class'] }}" id="current-status-gudang">{{ $sgl['label'] }}</span>
                                    @if($box->updated_at)
                                    <div><small class="text-muted">terakhir berubah: {{ $box->updated_at->format('d/m/Y H:i') }}</small></div>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Posisi Batch</th>
                                <td>
                                    Dus <strong>{{ $box->box_number }}</strong> dari <strong>{{ $batchTotal }}</strong>
                                    <div style="margin-top:3px;">
                                        <span class="label label-success">Terkirim: {{ $batchTerkirim }} dus</span>
                                        <span class="label label-warning">Belum: {{ $batchDraft }} dus</span>
                                        @if($batchReturned > 0)
                                        <span class="label label-warning">Return: {{ $batchReturned }} dus</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @if($stocks->isNotEmpty())
                            <tr><th>Stok Gudang PJ</th><td>
                                @foreach($stocks as $st)
                                    <div>{{ $st->batch_number }}: {{ number_format((float)$st->qty_available, 0, ',', '.') }} pcs <small class="text-muted">({{ $st->status_qc }})</small></div>
                                @endforeach
                            </td></tr>
                            @endif
                            <tr><th>Dibuat oleh</th><td>{{ $box->creator?->name ?? '-' }}</td></tr>
                            <tr><th>Keterangan</th><td style="white-space:pre-wrap;">{{ $box->remarks ?? '-' }}</td></tr>
                        </table>
                    </div>
                </div>

                @if($canQc && $box->warehouse_status !== 'dikeluarkan')
                <hr>
                <h4><i class="fa fa-flask"></i> Aksi QC</h4>
                <div class="form-group">
                    <label>Catatan (opsional)</label>
                    <textarea id="qc-note" class="form-control" rows="2" placeholder="Catatan untuk aksi QC..."></textarea>
                </div>
                <p>
                    <button type="button" class="btn btn-success btn-qc" data-status="qc_pass"><i class="fa fa-check"></i> QC Release</button>
                    <button type="button" class="btn btn-info btn-qc" data-status="karantina"><i class="fa fa-exclamation-triangle"></i> Dikarantina</button>
                    <button type="button" class="btn btn-danger btn-qc" data-status="qc_fail"><i class="fa fa-times"></i> Ditolak</button>
                </p>
                @endif

                @if($canGudang || $canPpicEdit)
                <hr>
                <h4><i class="fa fa-archive"></i> Aksi Gudang Produk Jadi</h4>
                @if($box->warehouse_status === 'draft')
                <div class="alert alert-info" style="margin-bottom:0;">
                    <i class="fa fa-info-circle"></i> Dus ini <strong>belum dikirim</strong> oleh PPIC ke Gudang Produk Jadi. Tombol aksi akan muncul setelah dus dikirim.
                </div>
                @elseif($box->warehouse_status === 'dikirim')
                <p class="text-muted" style="margin-bottom:8px;"><i class="fa fa-paper-plane"></i> Dikirim PPIC pada <strong>{{ $box->updated_at ? $box->updated_at->format('d/m/Y H:i') : '-' }}</strong> — menunggu diterima Gudang Produk Jadi.</p>
                @if($canGudangTerima || $canPpicEdit)
                <p>
                    @if($canGudangTerima)
                    <button type="button" class="btn btn-success" id="btn-terima"><i class="fa fa-check-circle"></i> Diterima</button>
                    @endif
                    @if($canPpicEdit && !$box->stock_id && !($stockForBox && (float) $stockForBox->qty_available > 0))
                    <button type="button" class="btn btn-warning" id="btn-tarik-kembali"><i class="fa fa-reply"></i> Tarik Kembali</button>
                    @elseif($canPpicEdit && !$box->stock_id)
                    <span class="text-muted" style="font-size:12px;">Stok batch ini sudah ada di GPJ — gunakan Retur dari Gudang Produk Jadi.</span>
                    @endif
                </p>
                @endif
                @elseif($box->warehouse_status === 'diterima')
                <p class="text-muted" style="margin-bottom:8px;"><i class="fa fa-check-circle"></i> Diterima Gudang Produk Jadi pada <strong>{{ $box->updated_at ? $box->updated_at->format('d/m/Y H:i') : '-' }}</strong>.</p>
                @if($box->needs_reprint)
                <div class="alert alert-danger" style="margin-bottom:10px;">
                    <i class="fa fa-exclamation-triangle"></i> Qty dus ini sudah berubah. Label lama tidak valid —
                    minta PPIC <strong>print ulang</strong> sebelum dus dikirim/diretur lagi.
                </div>
                @endif
                @if($canGudangKeluar)
                <div class="row">
                    <div class="col-sm-4">
                        <div class="form-group">
                            <label>Qty Keluar (pcs)</label>
                            <input type="number" id="keluar-qty" class="form-control" min="0.001" step="any" value="{{ rtrim(rtrim(number_format((float) $box->qty_sisa, 3, '.', ''), '0'), '.') }}">
                            <small class="text-muted">Sisa dus: {{ fmt_qty($box->qty_sisa) }} pcs.</small>
                        </div>
                    </div>
                    <div class="col-sm-8">
                        <div class="form-group">
                            <label>Catatan (opsional)</label>
                            <textarea id="keluar-note" class="form-control" rows="2" placeholder="Catatan untuk pengeluaran..."></textarea>
                        </div>
                    </div>
                </div>
                @endif

                @if($canGudangKeluar && (float) $box->outgoing_quantity <= 0)
                <hr>
                <h5><i class="fa fa-undo"></i> Retur ke Sekunder</h5>
                <div class="row">
                    <div class="col-sm-4">
                        <div class="form-group">
                            <label>Qty Retur (pcs)</label>
                            <input type="number" id="retur-qty" class="form-control" min="0.01" step="any" max="{{ (float) $box->qty_sisa }}" value="{{ rtrim(rtrim(number_format((float) $box->qty_sisa, 3, '.', ''), '0'), '.') }}">
                            <small class="text-muted">Boleh sebagian dari qty sisa.</small>
                        </div>
                    </div>
                    <div class="col-sm-8">
                        <div class="form-group">
                            <label>Alasan Retur</label>
                            <input type="text" id="retur-reason" class="form-control" maxlength="500" placeholder="Contoh: salah kirim / retur produksi">
                        </div>
                    </div>
                </div>
                @elseif($canGudangKeluar && (float) $box->outgoing_quantity > 0)
                <div class="alert alert-warning" style="margin-bottom:10px;">
                    <i class="fa fa-exclamation-triangle"></i> Dus ini tidak bisa diretur karena sudah ada qty keluar
                    <strong>{{ fmt_qty($box->outgoing_quantity) }} pcs</strong>.
                </div>
                @endif

                @if($canGudangKeluar)
                <p>
                    <button type="button" class="btn btn-danger" id="btn-keluarkan"><i class="fa fa-sign-out"></i> Keluarkan Stok</button>
                    @if((float) $box->outgoing_quantity <= 0)
                    <button type="button" class="btn btn-warning" id="btn-retur"><i class="fa fa-undo"></i> Retur ke Sekunder</button>
                    @endif
                </p>
                @endif
                @elseif($box->warehouse_status === 'dikembalikan')
                <div class="alert alert-warning" style="margin-bottom:0;">
                    <i class="fa fa-undo"></i> Dus ini <strong>sudah diretur ke sekunder</strong>
                    {{ $box->returned_at ? ' pada ' . $box->returned_at->format('d/m/Y H:i') : '' }}.
                    @if($box->return_reason)
                    <div style="margin-top:4px;">Alasan: {{ $box->return_reason }}</div>
                    @endif
                    <div style="margin-top:6px;">Menunggu PPIC edit / print ulang / kirim kembali.</div>
                    @if($box->needs_reprint)
                    <div style="margin-top:4px;"><span class="label label-danger">Wajib print ulang sebelum dikirim</span></div>
                    @endif
                    @if($canPpicEdit)
                    <a href="{{ route('ppic.sekunder-label.edit', $box->production_item_id) }}" class="btn btn-warning btn-sm" style="margin-top:8px;">
                        <i class="fa fa-edit"></i> Edit Label
                    </a>
                    @endif
                </div>
                @elseif($box->warehouse_status === 'dikeluarkan')
                <div class="alert alert-success" style="margin-bottom:0;">
                    <i class="fa fa-check-circle"></i> Dus ini <strong>sudah dikeluarkan</strong> dari stok Gudang Produk Jadi{{ $box->updated_at ? ' pada ' . $box->updated_at->format('d/m/Y H:i') : '' }}. Tidak ada aksi lanjutan.
                </div>
                @endif
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    var uuid = '{{ $box->uuid }}';

    // QC Actions
    $('.btn-qc').on('click', function () {
        var btn = $(this);
        var status = btn.data('status');
        var note = $('#qc-note').val();

        Swal.fire({
            title: 'Konfirmasi Aksi QC',
            text: 'Yakin ingin ' + btn.text().trim() + '?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Lanjutkan',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (result.isConfirmed) {
                $.ajax({
                    url: '{{ route('ppic.scan.qc', $box->uuid) }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        qc_status: status,
                        note: note
                    },
                    dataType: 'json',
                    success: function (res) {
                        Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.message, showConfirmButton: false, timer: 1500 });
                        setTimeout(function () { location.reload(); }, 1500);
                    },
                    error: function (xhr) {
                        var msg = 'Gagal';
                        if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                        Swal.fire({ icon: 'error', title: 'Gagal!', text: msg, confirmButtonText: 'OK' });
                    }
                });
            }
        });
    });

    // Gudang Terima
    $('#btn-terima').on('click', function () {
        Swal.fire({
            title: 'Terima Barang?',
            text: 'Konfirmasi penerimaan barang ini di gudang.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Terima',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (result.isConfirmed) {
                $.ajax({
                    url: '{{ route('ppic.scan.gudang.terima', $box->uuid) }}',
                    method: 'POST',
                    data: { _token: '{{ csrf_token() }}' },
                    dataType: 'json',
                    success: function (res) {
                        Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.message, showConfirmButton: false, timer: 1500 });
                        setTimeout(function () { location.reload(); }, 1500);
                    },
                    error: function (xhr) {
                        var msg = 'Gagal';
                        if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                        Swal.fire({ icon: 'error', title: 'Gagal!', text: msg, confirmButtonText: 'OK' });
                    }
                });
            }
        });
    });

    // PPIC Tarik Kembali (dus masih dikirim, belum diterima gudang)
    $('#btn-tarik-kembali').on('click', function () {
        Swal.fire({
            title: 'Tarik Kembali Dus?',
            text: 'Dus akan kembali ke Draft dan tidak bisa diterima Gudang Produk Jadi.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Tarik Kembali',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (!result.isConfirmed) return;
            $.ajax({
                url: '{{ route('ppic.sekunder-label.tarik-kembali', $box->id) }}',
                method: 'POST',
                data: { _token: '{{ csrf_token() }}' },
                dataType: 'json',
                success: function (res) {
                    Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.message, showConfirmButton: false, timer: 1500 });
                    setTimeout(function () { location.reload(); }, 1500);
                },
                error: function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Gagal menarik dus.';
                    Swal.fire({ icon: 'error', title: 'Gagal!', text: msg, confirmButtonText: 'OK' });
                }
            });
        });
    });

    // Retur ke sekunder
    $('#btn-retur').on('click', function () {
        var qty = parseFloat($('#retur-qty').val());
        var max = parseFloat($('#retur-qty').attr('max'));
        var reason = $('#retur-reason').val();

        if (isNaN(qty) || qty <= 0) {
            Swal.fire({ icon: 'warning', title: 'Qty tidak valid!', text: 'Masukkan qty retur lebih dari 0.', confirmButtonText: 'OK' });
            return;
        }
        if (!isNaN(max) && qty > max + 0.0001) {
            Swal.fire({ icon: 'warning', title: 'Qty melebihi sisa!', text: 'Maksimal retur ' + max + ' pcs.', confirmButtonText: 'OK' });
            return;
        }

        Swal.fire({
            title: 'Retur ke Sekunder?',
            html: '<strong>' + qty + ' pcs</strong> dari dus ini akan diretur ke sekunder.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Retur',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (!result.isConfirmed) return;
            $.ajax({
                url: '{{ route('warehouse.gudang-pj.retur-dus') }}',
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    box_id: {{ $box->id }},
                    qty: qty,
                    reason: reason
                },
                dataType: 'json',
                success: function (res) {
                    Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.message, showConfirmButton: false, timer: 1800 });
                    setTimeout(function () { location.reload(); }, 1800);
                },
                error: function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Gagal memproses retur.';
                    Swal.fire({ icon: 'error', title: 'Gagal!', text: msg, confirmButtonText: 'OK' });
                }
            });
        });
    });

    // Gudang Keluarkan
    $('#btn-keluarkan').on('click', function () {
        var qty = $('#keluar-qty').val();
        var note = $('#keluar-note').val();

        if (!qty || parseFloat(qty) <= 0) {
            Swal.fire({ icon: 'warning', title: 'Qty tidak valid!', text: 'Masukkan jumlah qty yang akan dikeluarkan.', confirmButtonText: 'OK' });
            return;
        }

        Swal.fire({
            title: 'Keluarkan Stok?',
            text: 'Stok ' + qty + ' pcs akan dikeluarkan dari gudang.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Keluarkan',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (result.isConfirmed) {
                $.ajax({
                    url: '{{ route('ppic.scan.gudang.keluarkan', $box->uuid) }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        qty: qty,
                        note: note
                    },
                    dataType: 'json',
                    success: function (res) {
                        Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.message, showConfirmButton: false, timer: 1500 });
                        setTimeout(function () { location.reload(); }, 1500);
                    },
                    error: function (xhr) {
                        var msg = 'Gagal';
                        if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                        Swal.fire({ icon: 'error', title: 'Gagal!', text: msg, confirmButtonText: 'OK' });
                    }
                });
            }
        });
    });
});
</script>
@endpush