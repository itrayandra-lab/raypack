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
                                        <td style="border:none;">{{ $invoice->po->supplier->supplier_name ?? '-' }}</td>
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
                            <tr><th>Supplier</th><td>{{ $invoice->po->supplier->name ?? $invoice->po->supplier->full_name ?? '-' }}</td></tr>
                            <tr><th>Tanggal Dibuat</th><td>{{ $invoice->created_at->format('d F Y') }}</td></tr>
                            @if($invoice->due_date)
                            <tr>
                                <th>Jatuh Tempo</th>
                                <td>
                                    {{ $invoice->due_date->format('d F Y') }}
                                    @if($invoice->due_date->isPast() && $invoice->unpaid_balance > 0)
                                        <span class="label label-danger">Lewat Jatuh Tempo</span>
                                    @elseif($invoice->due_date->diffInDays(now()) <= 7 && $invoice->unpaid_balance > 0)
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
                            <tr><th>DP</th><td><strong>{{ $invoice->dp_percentage }}%</strong> (Rp {{ number_format($invoice->dp_amount, 2, ',', '.') }})</td></tr>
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
                        @foreach($invoice->items as $item)
                        <tr>
                            <td>{{ $item->description }}</td>
                            <td class="text-center">{{ number_format($item->qty, 2) }}</td>
                            <td class="text-right">{{ number_format($item->price, 2) }}</td>
                            <td class="text-right">{{ number_format($item->subtotal, 2) }}</td>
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
                            <th class="text-right text-success">Rp {{ number_format($invoice->total_paid, 0, ',', '.') }}</th>
                        </tr>

                        {{-- Sisa Tagihan --}}
                        <tr>
                            <th colspan="3" class="text-right">Sisa Tagihan</th>
                            <th class="text-right {{ $invoice->unpaid_balance > 0 ? 'text-danger' : 'text-success' }}" style="font-size:15px;">
                                @if($invoice->unpaid_balance <= 0)
                                    <i class="fa fa-check-circle"></i> LUNAS
                                @else
                                    Rp {{ number_format($invoice->unpaid_balance, 0, ',', '.') }}
                                @endif
                            </th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        {{-- Payment Sidebar --}}
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Pembayaran</h3>
            </div>
            <div class="panel-body">
                @if($invoice->unpaid_balance > 0)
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
                        <div class="pull-right">
                            @if($log->verified_at)
                                <span class="label label-success"><i class="fa fa-check"></i> Verified</span>
                            @else
                                <button class="btn btn-xs btn-warning btn-verify" data-id="{{ $log->id }}">Verify</button>
                            @endif
                        </div>
                        <strong>Rp {{ number_format($log->amount_paid, 2) }}</strong><br>
                        <small class="text-muted">{{ $log->created_at->format('d/m/Y H:i') }}</small>
                        <br>
                        @if($log->evidence_file)
                            <a href="{{ Storage::url($log->evidence_file) }}" target="_blank" class="text-info">
                                <i class="fa fa-file-image-o"></i> Lihat Bukti
                            </a>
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
            </div>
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
                        <label>Nominal Pembayaran <span class="text-danger">*</span></label>
                        <input type="number" name="amount_paid" class="form-control" value="{{ $invoice->unpaid_balance }}" required>
                    </div>
                    <div class="form-group">
                        <label>File Bukti (JPG/PNG/PDF) <span class="text-danger">*</span></label>
                        <input type="file" name="evidence_file" class="form-control" required>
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
    });
</script>
@endpush
