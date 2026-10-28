@extends('layouts.admin.app')

@section('title', 'Detail Invoice')

@section('content')
<div class="row">
    <div class="col-md-9">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Detail Invoice: {{ $invoice->invoice_no }}</h3>
                <div class="pull-right" style="margin-top: -25px;">
                    <span class="label {{ $invoice->type == 'PROFORMA' ? 'label-info' : 'label-success' }}" style="font-size: 13px;">
                        {{ $invoice->type == 'PROFORMA' ? 'Proforma Invoice (DP)' : 'Invoice Final' }}
                    </span>
                </div>
            </div>
            <div class="panel-body">

                @php
                    // Alokasi DP dari Proforma ke FINAL (Opsi A: DP ke FINAL pertama dulu)
                    $poInvoices = $invoice->po ? $invoice->po->invoices()->with('paymentLogs')->get() : collect([]);
                    $verifiedProformaPaid = $poInvoices
                        ->where('type', 'PROFORMA')
                        ->flatMap->paymentLogs
                        ->whereNotNull('verified_at')
                        ->sum('amount_paid');

                    $remainingDp = $verifiedProformaPaid;
                    $finalPaidMap = [];
                    foreach ($poInvoices->sortBy('created_at') as $finalInv) {
                        if ($finalInv->type !== 'FINAL') continue;
                        $direct = $finalInv->paymentLogs->whereNotNull('verified_at')->sum('amount_paid');
                        $dpForThis = max(0, min($remainingDp, max(0, $finalInv->grand_total - $direct)));
                        $remainingDp -= $dpForThis;
                        $finalPaidMap[$finalInv->id] = $direct + $dpForThis;
                    }

                    if ($invoice->type === 'PROFORMA') {
                        $actualPaid = $invoice->paymentLogs->whereNotNull('verified_at')->sum('amount_paid');
                    } else {
                        $actualPaid = $finalPaidMap[$invoice->id] ?? 0;
                    }
                    $actualUnpaid = max(0, $invoice->grand_total - $actualPaid);
                @endphp

                {{-- Info Purchase Order --}}
                @if($invoice->po)
                <div class="panel panel-default" style="border-left: 4px solid #337ab7; margin-bottom: 15px;">
                    <div class="panel-heading" style="background:#f0f6ff; padding: 8px 15px;">
                        <strong><i class="fa fa-shopping-cart"></i> Informasi Purchase Order</strong>
                        <a href="{{ route('purchase-orders-in.show', $invoice->po->id) }}" class="pull-right text-primary" style="font-size:12px;">
                            <i class="fa fa-external-link"></i> Lihat PO
                        </a>
                    </div>
                    <div class="panel-body" style="padding: 10px 15px;">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-condensed" style="margin:0;">
                                    <tr>
                                        <th width="35%" class="text-muted" style="border:none;">No. PO</th>
                                        <td style="border:none;"><strong>{{ $invoice->po->po_number }}</strong></td>
                                    </tr>
                                    <tr>
                                        <th class="text-muted" style="border:none;">Tanggal PO</th>
                                        <td style="border:none;">
                                            {{ $invoice->po->po_date ? \Carbon\Carbon::parse($invoice->po->po_date)->format('d F Y') : '-' }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="text-muted" style="border:none;">Supplier</th>
                                        <td style="border:none;">{{ $invoice->po->supplier ? (($invoice->po->supplier->prefix ? $invoice->po->supplier->prefix . ' ' : '') . $invoice->po->supplier->supplier_name) : '-' }}</td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                @if($invoice->po->customer)
                                <table class="table table-condensed" style="margin:0;">
                                    <tr>
                                        <th width="35%" class="text-muted" style="border:none;">Customer</th>
                                        <td style="border:none;"><strong>{{ $invoice->po->customer->full_name ?? $invoice->po->customer->nama_customer }}</strong></td>
                                    </tr>
                                    <tr>
                                        <th class="text-muted" style="border:none;">Telepon</th>
                                        <td style="border:none;">{{ $invoice->po->customer->phone ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="text-muted" style="border:none;">Alamat</th>
                                        <td style="border:none;">{{ $invoice->po->customer->address ?? '-' }}</td>
                                    </tr>
                                </table>
                                @else
                                <p class="text-muted" style="margin:10px 0;"><i class="fa fa-info-circle"></i> Tidak ada data customer pada PO ini.</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr><th>PO Ref</th><td>{{ $invoice->po->po_number ?? '-' }}</td></tr>
                            <tr><th>Supplier</th><td>{{ $invoice->po->supplier ? (($invoice->po->supplier->prefix ? $invoice->po->supplier->prefix . ' ' : '') . $invoice->po->supplier->supplier_name) : '-' }}</td></tr>
                            <tr><th>Tanggal Dibuat</th><td>{{ $invoice->created_at->format('d F Y') }}</td></tr>
                            @if($invoice->due_date)
                            <tr>
                                <th>Jatuh Tempo</th>
                                <td>
                                    {{ $invoice->due_date->format('d F Y') }}
                                    @if($invoice->due_date->isPast() && $actualUnpaid > 0)
                                        <span class="label label-danger">Lewat Jatuh Tempo</span>
                                    @elseif($invoice->due_date->diffInDays(now()) <= 7 && $actualUnpaid > 0)
                                        <span class="label label-warning">Segera</span>
                                    @endif
                                </td>
                            </tr>
                            @endif
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr><th>Bank</th><td>{{ $invoice->bankAccount->bank->bank_name ?? '-' }} ({{ $invoice->bankAccount->account_number ?? '' }})</td></tr>
                            <tr><th>Atas Nama</th><td>{{ $invoice->bankAccount->account_name ?? '-' }}</td></tr>
                            <tr><th>PPN</th><td>{{ $invoice->is_ppn ? $invoice->tax_rate_value . '%' : 'Non PPN' }}</td></tr>
                            @if($invoice->type == 'PROFORMA' && $invoice->dp_percentage > 0)
                            <tr><th>DP</th><td><strong>{{ $invoice->dp_percentage }}%</strong> (Rp {{ number_format($invoice->dp_amount, 0, ',', '.') }})</td></tr>
                            @endif
                        </table>
                    </div>
                </div>

                @if($invoice->notes)
                <div class="alert alert-info" style="margin-top: 5px;">
                    <strong>Catatan:</strong> {{ $invoice->notes }}
                </div>
                @endif

                <h4 class="m-t-20">Items</h4>
                <table class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>Keterangan</th>
                            <th class="text-center">Qty</th>
                            <th class="text-right">Harga</th>
                            <th class="text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $itemsSubtotal = 0; @endphp
                        @php $itemLabels = $invoice->itemLabels(); @endphp
                        @foreach($invoice->items as $item)
                        <tr>
                            <td>{{ $itemLabels[$item->id] ?? ($item->display_description ?? $item->description) }}</td>
                            <td class="text-center">{{ $item->qty == floor($item->qty) ? number_format($item->qty, 0, ',', '.') : number_format($item->qty, 2, ',', '.') }}</td>
                            <td class="text-right">{{ number_format($item->price, 0, ',', '.') }}</td>
                            <td class="text-right">{{ number_format($item->subtotal, 0, ',', '.') }}</td>
                        </tr>
                        @php $itemsSubtotal += $item->subtotal; @endphp
                        @endforeach
                    </tbody>
                    <tfoot>
                        @php
                            $discountAmt   = (float)($invoice->discount_amount ?? 0);
                            $afterDiscount = $itemsSubtotal - $discountAmt;
                            $ppnAmt        = $invoice->is_ppn ? ($afterDiscount * (float)$invoice->tax_rate_value / 100) : 0;
                            $pph23Amt      = $invoice->is_pph23 ? (float)($invoice->pph23_amount ?? 0) : 0;
                        @endphp

                        {{-- Subtotal Item --}}
                        <tr>
                            <th colspan="3" class="text-right">Subtotal Item</th>
                            <th class="text-right">Rp {{ number_format($itemsSubtotal, 0, ',', '.') }}</th>
                        </tr>

                        {{-- Diskon --}}
                        @if($discountAmt > 0)
                        <tr>
                            <th colspan="3" class="text-right text-muted">
                                Diskon
                                @if($invoice->discount_percentage > 0)
                                    ({{ number_format($invoice->discount_percentage, 0) }}%)
                                @endif
                            </th>
                            <th class="text-right text-danger">- Rp {{ number_format($discountAmt, 0, ',', '.') }}</th>
                        </tr>
                        <tr>
                            <th colspan="3" class="text-right text-muted">Setelah Diskon</th>
                            <th class="text-right">Rp {{ number_format($afterDiscount, 0, ',', '.') }}</th>
                        </tr>
                        @endif

                        {{-- PPN --}}
                        @if($invoice->is_ppn)
                        <tr>
                            <th colspan="3" class="text-right text-muted">PPN {{ number_format($invoice->tax_rate_value, 0) }}%</th>
                            <th class="text-right text-muted">Rp {{ number_format($ppnAmt, 0, ',', '.') }}</th>
                        </tr>
                        @endif

                        {{-- PPh23 --}}
                        @if($invoice->is_pph23 && $pph23Amt > 0)
                        <tr>
                            <th colspan="3" class="text-right text-muted">PPh Pasal 23 ({{ number_format($invoice->pph23_rate, 0) }}%)</th>
                            <th class="text-right text-danger">- Rp {{ number_format($pph23Amt, 0, ',', '.') }}</th>
                        </tr>
                        @endif

                        {{-- Grand Total --}}
                        <tr style="border-top: 2px solid #333;">
                            <th colspan="3" class="text-right">Grand Total</th>
                            <th class="text-right text-primary" style="font-size:16px;">
                                Rp {{ number_format($invoice->grand_total, 0, ',', '.') }}
                            </th>
                        </tr>

                        {{-- DP untuk Proforma --}}
                        @if($invoice->type == 'PROFORMA' && $invoice->dp_amount > 0)
                        <tr>
                            <th colspan="3" class="text-right text-info">
                                Uang Muka (DP)
                                @if($invoice->dp_percentage > 0 && $invoice->dp_percentage < 100)
                                    {{ number_format($invoice->dp_percentage, 0) }}%
                                @endif
                            </th>
                            <th class="text-right text-info">Rp {{ number_format($invoice->dp_amount, 0, ',', '.') }}</th>
                        </tr>
                        @endif

                        {{-- Total Dibayar --}}
                        <tr>
                            <th colspan="3" class="text-right">Total Dibayar</th>
                            <th class="text-right text-success">Rp {{ number_format($actualPaid, 0, ',', '.') }}</th>
                        </tr>

                        {{-- Sisa Tagihan --}}
                        <tr>
                            <th colspan="3" class="text-right">Sisa Tagihan</th>
                            <th class="text-right {{ $actualUnpaid > 0 ? 'text-danger' : 'text-success' }}" style="font-size:15px;">
                                @if($actualUnpaid <= 0)
                                    <i class="fa fa-check-circle"></i> LUNAS
                                @else
                                    Rp {{ number_format($actualUnpaid, 0, ',', '.') }}
                                @endif
                            </th>
                        </tr>
                    </tfoot>
                    </table>
            </div>

            @if($invoice->type === 'PROFORMA' && $invoice->closed_at)
                <div class="alert" style="margin-top:10px;background:#f5f5f5;border:1px solid #ddd;border-left:4px solid #999;color:#444;">
                    <i class="fa fa-info-circle"></i>
                    Proforma ini sudah ditutup pada {{ \Carbon\Carbon::parse($invoice->closed_at)->locale('id')->translatedFormat('d F Y') }}.
                    Sisa tagihan yang belum dibayar sudah digabungkan ke invoice FINAL
                    @if($invoice->finalInvoice)
                        <a href="{{ route('invoices.show', $invoice->finalInvoice->id) }}"><strong>{{ $invoice->finalInvoice->invoice_no }}</strong></a>.
                    @else
                        terkait.
                    @endif
                </div>
            @endif

            @if($invoice->type === 'FINAL')
                @php
                    $closedProformas = \App\Models\Invoice::where('final_invoice_id', $invoice->id)->get();
                @endphp
                @if($closedProformas->isNotEmpty())
                    <div class="alert" style="margin-top:10px;background:#f5f5f5;border:1px solid #ddd;border-left:4px solid #999;color:#444;">
                        <i class="fa fa-info-circle"></i>
                        Invoice FINAL ini sudah mencakup sisa tagihan dari proforma:
                        @foreach($closedProformas as $cp)
                            <a href="{{ route('invoices.show', $cp->id) }}"><strong>{{ $cp->invoice_no }}</strong></a>{{ !$loop->last ? ', ' : '' }}
                        @endforeach
                    </div>
                @endif
            @endif
        </div>
    </div>

    <div class="col-md-3">
        {{-- Payment Sidebar --}}
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Pembayaran</h3>
            </div>
            <div class="panel-body">
                @if($actualUnpaid > 0)
                <button class="btn btn-info btn-block" data-toggle="modal" data-target="#modal-payment">
                    <i class="fa fa-upload"></i> Upload Bukti Bayar
                </button>
                @else
                <div class="alert alert-success text-center" style="margin-bottom:10px;">
                    <i class="fa fa-check-circle" style="font-size:24px;"></i><br>
                    <strong>Sudah Lunas</strong>
                </div>
                @endif

                <hr>
                <h5>Riwayat Pembayaran</h5>
                <ul class="list-group">
                    @forelse ($invoice->paymentLogs as $log)
                    <li class="list-group-item">
                        <div class="pull-right" style="display:flex;gap:4px;align-items:center;">
                            <button class="btn btn-xs btn-danger btn-delete-payment" data-id="{{ $log->id }}" title="Hapus">
                                <i class="fa fa-trash"></i>
                            </button>
                            <button class="btn btn-xs btn-info btn-edit-payment"
                                data-id="{{ $log->id }}"
                                data-amount="{{ $log->amount_paid }}"
                                data-file="{{ $log->evidence_file ? Storage::url($log->evidence_file) : '' }}"
                                data-verified="{{ $log->verified_at ? '1' : '0' }}"
                                data-created="{{ $log->created_at->format('Y-m-d\TH:i') }}"
                                data-notes="{{ $log->notes }}"
                                title="Edit">
                                <i class="fa fa-pencil"></i>
                            </button>
                            @if($log->verified_at)
                                <span class="label label-success"><i class="fa fa-check"></i> Verified</span>
                            @else
                                <button class="btn btn-xs btn-warning btn-verify" data-id="{{ $log->id }}">Verify</button>
                            @endif
                        </div>
                        <strong>Rp {{ number_format($log->amount_paid, 0, ',', '.') }}</strong><br>
                        <small class="text-muted">{{ $log->created_at->format('d/m/Y H:i') }}</small>
                        @if($log->verified_at)
                            <br><small class="text-success"><i class="fa fa-check-circle"></i> Diverifikasi: {{ $log->verified_at->format('d/m/Y H:i') }}</small>
                            @if($log->receipt)
                                <br><small class="text-primary"><i class="fa fa-ticket"></i> {{ $log->receipt->receipt_no }}</small>
                            @endif
                        @endif
                        @if($log->notes)
                            <br><small class="text-muted"><i class="fa fa-comment-o"></i> {{ $log->notes }}</small>
                        @endif
                        <br>
                        @if($log->evidence_file)
                            <a href="{{ Storage::url($log->evidence_file) }}" target="_blank" class="text-info">
                                <i class="fa fa-file-image-o"></i> Lihat Bukti
                            </a>
                        @endif
                        @if($log->verified_at)
                            <br>
                            <button type="button" class="btn btn-xs btn-success btn-print-receipt" style="margin-top:6px;" data-id="{{ $log->id }}">
                                <i class="fa fa-print"></i> Cetak Kuitansi
                            </button>
                        @endif
                    </li>
                    @empty
                    <li class="list-group-item text-muted">Belum ada pembayaran.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        {{-- Actions --}}
        <div class="panel panel-default">
            <div class="panel-heading"><h3 class="panel-title">Aksi</h3></div>
            <div class="panel-body">
                <a href="{{ route('invoices.index') }}" class="btn btn-default btn-block"><i class="fa fa-list"></i> Kembali ke Daftar</a>
                <a href="{{ route('invoices.export-pdf', $invoice->id) }}" target="_blank" class="btn btn-danger btn-block" style="margin-top:5px;">
                    <i class="fa fa-file-pdf-o"></i> Export PDF
                </a>
                @if($invoice->type === 'PROFORMA')
                <a href="{{ route('invoices.create', ['po_id' => $invoice->po_id]) }}" class="btn btn-primary btn-block" style="margin-top:5px;">
                    <i class="fa fa-file-text"></i> Buat Invoice Final
                </a>
                @endif

                <hr style="margin:10px 0;">

                @if($invoice->sign_token)
                @php
                    // QR lokal (QRGenerateHelper) — tanpa API remote, logo sudah ikut ter-composite
                    $qrDataUri = qr_generate_data_uri(url('/verify/' . $invoice->sign_token), ['size' => 360, 'ecc' => 'H', 'logo_ratio' => 0.25]);
                @endphp
                <div style="margin-top:8px;padding:10px;border:1px solid #e0e0e0;border-radius:6px;background:#fafafa;">
                    {{-- QR kiri + teks kanan --}}
                    <div style="display:flex;align-items:flex-start;gap:10px;">
                        <div style="flex-shrink:0;">
                            @if($qrDataUri)<img src="{{ $qrDataUri }}" alt="QR" style="width:72px;height:72px;display:block;">@endif
                        </div>
                        <div style="font-size:11px;line-height:1.6;padding-top:2px;">
                            <div style="color:#888;font-style:italic;">Ditandatangani elektronik:</div>
                            <div style="font-weight:700;color:#222;">{{ $invoice->signed_by }}</div>
                            <div style="color:#555;">{{ $invoice->signed_at?->format('d-m-Y') }}</div>
                            <div style="color:#555;">{{ $invoice->signed_at?->format('H:i:s') }} WIB</div>
                        </div>
                    </div>
                    {{-- Garis + nama --}}
                    <div style="border-top:2px solid #0054a6;margin-top:8px;padding-top:5px;">
                        <div style="font-weight:700;font-size:12px;color:#222;text-transform:uppercase;">{{ $invoice->signed_by }}</div>
                        <div style="font-size:11px;color:#666;">Finance</div>
                    </div>
                </div>
                @else
                <button type="button" class="btn btn-warning btn-block" id="btn-sign-invoice" style="margin-top:0;">
                    <i class="fa fa-pencil-square-o"></i> Tanda Tangan Invoice
                </button>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit Payment -->
<div id="modal-edit-payment" class="modal fade" role="dialog">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-pencil"></i> Edit Pembayaran</h4>
            </div>
            <form id="form-edit-payment" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <input type="hidden" id="edit-payment-id" value="">
                <div class="modal-body">
                    <div id="edit-verified-warning" class="alert alert-warning" style="display:none;font-size:12px;">
                        <i class="fa fa-exclamation-triangle"></i>
                        Pembayaran ini sudah <strong>Verified</strong>. Mengubah nominal akan memperbarui saldo invoice secara otomatis.
                    </div>
                    <div class="form-group">
                        <label>Tanggal Pembayaran</label>
                        <input type="datetime-local" name="payment_date" id="edit-payment-date" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Nominal Pembayaran <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-addon">Rp</span>
                            <input type="number" name="amount_paid" id="edit-amount-paid" class="form-control" required min="1">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>File Bukti Baru <small class="text-muted">(kosongkan jika tidak ingin mengganti)</small></label>
                        <input type="file" name="evidence_file" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                    </div>
                    <div class="form-group">
                        <label>Notes</label>
                        <textarea name="notes" id="edit-notes" class="form-control" rows="2"></textarea>
                    </div>
                    <div id="edit-current-file" style="display:none;margin-top:8px;">
                        <label class="text-muted" style="font-size:12px;">File saat ini:</label><br>
                        <a id="edit-file-link" href="#" target="_blank" class="text-info">
                            <i class="fa fa-file-image-o"></i> Lihat Bukti Saat Ini
                        </a>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btn-submit-edit-payment">
                        <i class="fa fa-save"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Payment -->
<div id="modal-payment" class="modal fade" role="dialog">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Upload Bukti Pembayaran</h4>
            </div>
            <form id="form-payment" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label>Tanggal Pembayaran</label>
                        <input type="datetime-local" name="payment_date" class="form-control" value="{{ date('Y-m-d\TH:i') }}">
                    </div>
                    <div class="form-group">
                        <label>Nominal Pembayaran <span class="text-danger">*</span></label>
                        <input type="number" name="amount_paid" class="form-control" value="{{ $actualUnpaid }}" required>
                    </div>
                    <div class="form-group">
                        <label>File Bukti (JPG/PNG/PDF) <small class="text-muted">(opsional)</small></label>
                        <input type="file" name="evidence_file" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Notes</label>
                        <textarea name="notes" class="form-control" rows="2"></textarea>
                    </div>
                    <hr style="margin: 12px 0;">
                    <div style="background:#f5faff;border:1px solid #d0e7ff;border-radius:6px;padding:12px 14px;">
                        <p style="margin:0 0 8px;font-size:13px;color:#555;"><i class="fa fa-share-alt"></i> <strong>Atau bagikan link upload ke supplier:</strong></p>
                        <button type="button" class="btn btn-default btn-sm btn-block" id="btn-gen-link">
                            <i class="fa fa-link"></i> Generate Link Uploader
                        </button>
                        <div id="gen-link-result" style="display:none;margin-top:10px;">
                            <input type="text" id="gen-link-url" class="form-control input-sm" readonly style="background:#fff;">
                            <button type="button" class="btn btn-xs btn-info" style="margin-top:6px;" id="btn-copy-link">
                                <i class="fa fa-copy"></i> Salin Link
                            </button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btn-submit-payment">Upload</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tanda Tangan Invoice -->
<div id="modal-sign" class="modal fade" role="dialog" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"> Konfirmasi Tanda Tangan</h4>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning">
                    <i class="fa fa-exclamation-triangle"></i>
                    Dengan menandatangani invoice ini, Anda menyatakan telah memeriksa dan menyetujui seluruh isi dokumen dengan <strong>penuh kesadaran</strong>.
                </div>
                <table class="table table-condensed table-bordered" style="margin-bottom:0;">
                    <tr>
                        <th width="35%" style="background:#f9f9f9;">Nama Akun</th>
                        <td><strong>{{ auth()->user()->name }}</strong></td>
                    </tr>
                    <tr>
                        <th style="background:#f9f9f9;">Email</th>
                        <td>{{ auth()->user()->email }}</td>
                    </tr>
                    <tr>
                        <th style="background:#f9f9f9;">Divisi</th>
                        <td>{{ auth()->user()->division_name ?? auth()->user()->employee?->division?->division_name ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th style="background:#f9f9f9;">No. Invoice</th>
                        <td><strong>{{ $invoice->invoice_no }}</strong></td>
                    </tr>
                    <tr>
                        <th style="background:#f9f9f9;">Grand Total</th>
                        <td><strong class="text-primary">Rp {{ number_format($invoice->grand_total, 0, ',', '.') }}</strong></td>
                    </tr>
                    <tr>
                        <th style="background:#f9f9f9;">Waktu</th>
                        <td id="sign-time-display">-</td>
                    </tr>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-warning" id="btn-confirm-sign">
                    <i class="fa fa-check"></i> Setuju & Tanda Tangan
                </button>
</div>
</div>
</div>
</div>
<!-- Modal Print Kuitansi (Create/Edit then Print) -->
<div id="modal-print-receipt" class="modal fade" role="dialog">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-ticket"></i> Kuitansi <small id="print-receipt-no" class="text-primary"></small></h4>
            </div>
            <form id="form-print-receipt">
                @csrf
                <input type="hidden" id="print-receipt-id" value="">
                <input type="hidden" id="print-receipt-log-id" value="">
                <div class="modal-body">
                    <div class="alert alert-info" style="font-size:12px;">
                        <i class="fa fa-info-circle"></i>
                        Nomor kuitansi per supplier per tahun (<strong id="print-receipt-no-info"></strong>).
                        Jika tanggal terbit pindah tahun, nomor urut dihitung ulang otomatis.
                    </div>
                    <div class="form-group">
                        <label>Telah Diterima Dari <span class="text-danger">*</span></label>
                        <input type="text" name="received_from" id="print-receipt-received" class="form-control" required maxlength="255">
                    </div>
                    <div class="form-group">
                        <label>Untuk Pembayaran</label>
                        <textarea name="for_payment" id="print-receipt-for" class="form-control" rows="2" placeholder="Item invoice..."></textarea>
                    </div>
                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Jumlah (Rp) <span class="text-danger">*</span></label>
                                <input type="number" name="amount" id="print-receipt-amount" class="form-control" required min="1">
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Tanggal Terbit <span class="text-danger">*</span></label>
                                <input type="date" name="issued_date" id="print-receipt-date" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Signed By</label>
                        <input type="text" name="signed_by" id="print-receipt-signed-by" class="form-control" maxlength="255" placeholder="Nama yang menandatangani">
                    </div>
                    <div class="form-group">
                        <label class="checkbox-inline">
                            <input type="checkbox" id="print-receipt-ttd" value="1" checked> Tanda Tangan Digital
                        </label>
                    </div>
                    <div class="form-group" style="background:#f8f9fa; padding:10px; border-radius:4px; font-size:12px; color:#666;">
                        <strong>Diperbarui oleh:</strong> <span id="print-receipt-updated-by" style="color:#333;">-</span>
                        <br><small class="text-muted">Field ini akan terisi otomatis saat menyimpan.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success" id="btn-submit-print-receipt">
                        <i class="fa fa-save"></i> <i class="fa fa-print"></i> Simpan & Cetak PDF
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection


@push('scripts')
<script>
    $(document).ready(function() {
        $('#form-payment').submit(function(e) {
            e.preventDefault();
            var formData = new FormData(this);
            var btn = $('#btn-submit-payment');
            btn.prop('disabled', true).text('Uploading...');

            $.ajax({
                url: "{{ route('invoices.upload-payment', $invoice->id) }}",
                type: "POST",
                data: formData,
                processData: false,
                contentType: false,
                success: function(res) {
                    Swal.fire("Berhasil!", res.message, "success");
                    location.reload();
                },
                error: function(err) {
                    Swal.fire("Gagal!", err.responseJSON.message || "Upload gagal", "error");
                    btn.prop('disabled', false).text('Upload');
                }
            });
        });

        // Edit payment log
        $(document).on('click', '.btn-edit-payment', function() {
            var id       = $(this).data('id');
            var amount   = $(this).data('amount');
            var file     = $(this).data('file');
            var verified = $(this).data('verified');
            var created  = $(this).data('created');

            $('#edit-payment-id').val(id);
            $('#edit-amount-paid').val(parseFloat(amount).toFixed(0));
            $('#edit-payment-date').val(created || '');
            $('#edit-notes').val($(this).data('notes') || '');

            // Tampilkan warning jika sudah verified
            var $warning = $('#edit-verified-warning');
            if (verified == '1') {
                $warning.show();
            } else {
                $warning.hide();
            }

            if (file) {
                $('#edit-file-link').attr('href', file);
                $('#edit-current-file').show();
            } else {
                $('#edit-current-file').hide();
            }

            $('#modal-edit-payment').modal('show');
        });

        // Submit edit payment
        $('#form-edit-payment').submit(function(e) {
            e.preventDefault();
            var id  = $('#edit-payment-id').val();
            var btn = $('#btn-submit-edit-payment');
            btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

            var formData = new FormData(this);
            formData.append('_method', 'PUT');

            $.ajax({
                url: "{{ url('portal/invoices/payment-logs') }}/" + id,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(res) {
                    $('#modal-edit-payment').modal('hide');
                    Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.message, timer: 1500, showConfirmButton: false })
                        .then(function() { location.reload(); });
                },
                error: function(xhr) {
                    btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan Perubahan');
                    var msg = xhr.responseJSON?.message || 'Gagal menyimpan perubahan.';
                    Swal.fire({ icon: 'error', title: 'Gagal!', text: msg });
                }
            });
        });

        // Delete payment log
        $(document).on('click', '.btn-delete-payment', function() {
            var id = $(this).data('id');
            Swal.fire({
                title: 'Hapus Pembayaran?',
                text: 'Data pembayaran akan dihapus.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then(function(result) {
                if (!result.isConfirmed) return;
                $.ajax({
                    url: "{{ url('portal/invoices/payment-logs') }}/" + id,
                    type: 'POST',
                    data: { _token: "{{ csrf_token() }}", _method: 'DELETE' },
                    success: function(res) {
                        Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.message, timer: 1500, showConfirmButton: false })
                            .then(function() { location.reload(); });
                    },
                    error: function(xhr) {
                        Swal.fire({ icon: 'error', title: 'Gagal!', text: xhr.responseJSON?.message || 'Gagal menghapus.' });
                    }
                });
            });
        });

        $('.btn-verify').click(function() {
            var id = $(this).data('id');
            Swal.fire({
                title: "Verifikasi Pembayaran?",
                text: "Saldo invoice akan diperbarui setelah verifikasi.",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#DD6B55",
                confirmButtonText: "Ya, Verifikasi!",
            }).then(function(result) {
                if (result.isConfirmed) {
                    $.post("{{ url('portal/invoices/payment-logs') }}/" + id + "/verify", {_token: "{{ csrf_token() }}"}, function(res) {
                        Swal.fire("Berhasil!", res.message, "success");
                        location.reload();
                    });
                }
            });
        });

        // Tanda tangan invoice
        $('#btn-sign-invoice').on('click', function() {
            var now = new Date();
            var formatted = now.toLocaleDateString('id-ID', {day:'2-digit',month:'long',year:'numeric'})
                          + ' ' + now.toLocaleTimeString('id-ID', {hour:'2-digit',minute:'2-digit'});
            $('#sign-time-display').text(formatted);
            $('#modal-sign').modal('show');
        });

        $('#btn-confirm-sign').on('click', function() {
            var btn = $(this);
            btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses...');
            $.post("{{ route('invoices.sign', $invoice->id) }}", {_token: "{{ csrf_token() }}"}, function(res) {
                if (res.success) {
                    $('#modal-sign').modal('hide');
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil Ditandatangani',
                        html: '<b>' + res.signed_by + '</b><br><small>' + res.signed_at + '</small>',
                        confirmButtonText: 'OK'
                    }).then(function() { location.reload(); });
                } else {
                    Swal.fire('Gagal', res.message, 'error');
                    btn.prop('disabled', false).html('<i class="fa fa-check"></i> Setuju & Tanda Tangan');
                }
            }).fail(function(xhr) {
                Swal.fire('Gagal', xhr.responseJSON?.message || 'Terjadi kesalahan', 'error');
                btn.prop('disabled', false).html('<i class="fa fa-check"></i> Setuju & Tanda Tangan');
            });
        });

        // Generate upload link
        $('#btn-gen-link').on('click', function() {
            var btn = $(this);
            btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Generating...');
            $.post("{{ route('invoices.generate-upload-link', $invoice->id) }}", {_token: "{{ csrf_token() }}"}, function(res) {
                if (res.success) {
                    $('#gen-link-url').val(res.link);
                    $('#gen-link-result').slideDown();
                    btn.html('<i class="fa fa-refresh"></i> Regenerate Link');
                }
                btn.prop('disabled', false);
            });
        });

        $('#btn-copy-link').on('click', function() {
            var url = $('#gen-link-url').val();
            navigator.clipboard.writeText(url).then(function() {
                $('#btn-copy-link').html('<i class="fa fa-check"></i> Tersalin!');
                setTimeout(function() { $('#btn-copy-link').html('<i class="fa fa-copy"></i> Salin Link'); }, 2000);
            });
        });

// Print kwitansi - create/get receipt via AJAX then show modal for edit before print
        $(document).on('click', '.btn-print-receipt', function() {
            var logId = $(this).data('id');
            var btn = $(this);
            btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses...');
            
            $.ajax({
                url: "{{ url('portal/invoices/payment-logs') }}/" + logId + "/receipt/create",
                type: 'POST',
                data: { _token: "{{ csrf_token() }}" },
                success: function(res) {
                    btn.prop('disabled', false).html('<i class="fa fa-print"></i> Cetak Kuitansi');
                    if (res.success && res.receipt) {
                        var r = res.receipt;
                        $('#print-receipt-id').val(r.id);
                        $('#print-receipt-log-id').val(logId);
                        $('#print-receipt-no').text(r.receipt_no);
                        $('#print-receipt-no-info').text(r.receipt_no);
                        $('#print-receipt-received').val(r.received_from || '');
                        $('#print-receipt-for').val(r.for_payment || '');
                        $('#print-receipt-amount').val(parseFloat(r.amount).toFixed(0));
                        $('#print-receipt-date').val(r.issued_date ? r.issued_date.split('T')[0] : '');
                        $('#print-receipt-signed-by').val(r.signed_by || '');
                        $('#print-receipt-updated-by').text(r.updatedBy ? r.updatedBy.name : '-');
                        $('#btn-print-receipt-pdf').prop('disabled', true); // Enable after save
                        $('#modal-print-receipt').modal('show');
                    } else {
                        Swal.fire('Gagal', res.message || 'Gagal membuat kuitansi', 'error');
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).html('<i class="fa fa-print"></i> Cetak Kuitansi');
                    var msg = xhr.responseJSON?.message || 'Gagal memproses kuitansi';
                    Swal.fire('Gagal', msg, 'error');
                }
            });
        });

        // Save print receipt (edit mode)
        $('#form-print-receipt').submit(function(e) {
            e.preventDefault();
            var id  = $('#print-receipt-id').val();
            var btn = $('#btn-submit-print-receipt');
            btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');
            $.ajax({
                url: "{{ url('portal/invoices/receipts') }}/" + id,
                type: 'POST',
                data: {
                    _token: "{{ csrf_token() }}",
                    _method: 'PUT',
                    received_from: $('#print-receipt-received').val(),
                    for_payment: $('#print-receipt-for').val(),
                    amount: $('#print-receipt-amount').val(),
                    issued_date: $('#print-receipt-date').val(),
                    signed_by: $('#print-receipt-signed-by').val(),
                },
                success: function(res) {
                    btn.prop('disabled', false).html('<i class="fa fa-save"></i> <i class="fa fa-print"></i> Simpan & Cetak PDF');
                    Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.message, timer: 1000, showConfirmButton: false });
                    // Auto open PDF after save
                    var logId = $('#print-receipt-log-id').val();
                    var useTtd = $('#print-receipt-ttd').is(':checked');
                    if (logId) {
                        var pdfUrl = "{{ url('portal/invoices/payment-logs') }}/" + logId + "/receipt/pdf";
                        if (useTtd) pdfUrl += '?ttd=true';
                        window.open(pdfUrl, '_blank');
                    }
                    $('#modal-print-receipt').modal('hide');
                },
                error: function(xhr) {
                    btn.prop('disabled', false).html('<i class="fa fa-save"></i> <i class="fa fa-print"></i> Simpan & Cetak PDF');
                    var msg = xhr.responseJSON?.message || 'Gagal menyimpan kuitansi.';
                    if (xhr.responseJSON?.errors) {
                        msg = Object.values(xhr.responseJSON.errors).flat().join('\n');
                    }
                    Swal.fire({ icon: 'error', title: 'Gagal!', text: msg });
                }
            });
        });
    });
</script>
@endpush
