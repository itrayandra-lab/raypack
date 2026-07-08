@extends('layouts.admin.app')
@section('title', $page)

@push('styles')
<style>
.table-detail { width: 100%; border-collapse: collapse; }
.table-detail td { padding: 10px 16px; border: 1px solid #e0e0e0; font-size: 14px; }
.table-detail td:first-child { width: 200px; background: #f7f7f7; font-weight: 600; color: #555; }
.table-detail td:last-child { color: #333; }
.table-detail .section-header td { background: #337ab7; color: #fff; font-weight: 700; font-size: 13px; letter-spacing: 1px; text-transform: uppercase; }
.invoice-box { max-width: 800px; margin: 0 auto; background: #fff; border-radius: 6px; box-shadow: 0 1px 8px rgba(0,0,0,.06); }
.invoice-header { padding: 24px 30px 16px; border-bottom: 3px solid #337ab7; margin-bottom: 0; }
.invoice-header h2 { margin: 0; font-size: 22px; font-weight: 700; color: #222; }
.invoice-header .inv-sub { font-size: 12px; color: #999; text-transform: uppercase; letter-spacing: 2px; }
.invoice-header .status-right { float: right; text-align: right; }
</style>
@endpush

@section('content')
<div class="invoice-box">
    <div class="invoice-header clearfix">
        <div class="status-right">
            @if ($cashFlow->status === 'verified')
                <span class="badge badge-success" style="font-size:13px">Verified</span>
            @elseif ($cashFlow->status === 'cancelled')
                <span class="badge badge-danger" style="font-size:13px">Cancelled</span>
            @else
                <span class="badge badge-warning" style="font-size:13px">Pending</span>
            @endif
        </div>
        <div class="inv-sub">Cash Flow</div>
        <h2>#{{ str_pad($cashFlow->id, 5, '0', STR_PAD_LEFT) }}</h2>
    </div>

    <div style="padding:20px 30px 30px">
        <table class="table-detail">
            <tr class="section-header">
                <td colspan="2">Informasi Transaksi</td>
            </tr>
            <tr>
                <td>Tipe</td>
                <td>
                    @if ($cashFlow->flow_type === 'debit')
                        <span style="color:#27ae60">▼ Debit — Uang Masuk</span>
                    @else
                        <span style="color:#e74c3c">▲ Kredit — Uang Keluar</span>
                    @endif
                </td>
            </tr>
            <tr>
                <td>Kategori</td>
                <td>
                    @php
                        $catLabels = [
                            'debt' => 'Utang', 'payment' => 'Pembayaran',
                            'settlement' => 'Pelunasan', 'additional_cost' => 'Biaya Tambahan',
                            'return' => 'Retur',
                        ];
                    @endphp
                    {{ $catLabels[$cashFlow->category] ?? $cashFlow->category }}
                </td>
            </tr>
            <tr>
                <td>Divisi</td>
                <td>{{ $cashFlow->division?->division_name ?? '-' }}</td>
            </tr>
            <tr>
                <td>Tanggal Transaksi</td>
                <td>{{ Carbon\Carbon::parse($cashFlow->transaction_date)->format('d F Y') }}</td>
            </tr>

            <tr class="section-header">
                <td colspan="2">Detail Keuangan</td>
            </tr>
            <tr>
                <td>Jumlah</td>
                <td style="font-size:20px;font-weight:700">Rp{{ number_format($cashFlow->amount, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Metode Pembayaran</td>
                <td>{{ $cashFlow->payment_method ? str_replace('_', ' ', ucfirst($cashFlow->payment_method)) : '-' }}</td>
            </tr>
            <tr>
                <td>Rekening Bank</td>
                <td>
                    @if ($cashFlow->bankAccount)
                        {{ $cashFlow->bankAccount->bank?->bank_name }} - {{ $cashFlow->bankAccount->account_number }} ({{ $cashFlow->bankAccount->account_name }})
                    @else
                        -
                    @endif
                </td>
            </tr>

            <tr class="section-header">
                <td colspan="2">Referensi & Keterangan</td>
            </tr>
            <tr>
                <td>Referensi</td>
                <td>
                    @if ($cashFlow->cashflowable)
                        @php $modelName = class_basename($cashFlow->cashflowable_type); @endphp
                        @if ($modelName === 'ProcurementOrder')
                            <a href="{{ route('procurement-orders.show', $cashFlow->cashflowable_id) }}" target="_blank">{{ $cashFlow->cashflowable->po_number }}</a>
                        @else
                            {{ $modelName }} #{{ $cashFlow->cashflowable_id }}
                        @endif
                    @else
                        <span class="text-muted">Manual Entry</span>
                    @endif
                </td>
            </tr>
            <tr>
                <td>Keterangan</td>
                <td>{{ $cashFlow->description ?? '-' }}</td>
            </tr>

            @if ($cashFlow->evidence_file)
            <tr>
                <td>Bukti</td>
                <td>
                    <a href="{{ Storage::url($cashFlow->evidence_file) }}" target="_blank" class="btn btn-xs btn-info">
                        <i class="fa fa-file"></i> Lihat Bukti
                    </a>
                </td>
            </tr>
            @endif

            <tr class="section-header">
                <td colspan="2">Audit</td>
            </tr>
            <tr>
                <td>Dibuat Oleh</td>
                <td>{{ $cashFlow->createdBy?->name ?? '-' }} <small class="text-muted">({{ $cashFlow->created_at ? Carbon\Carbon::parse($cashFlow->created_at)->format('d/m/Y H:i') : '-' }})</small></td>
            </tr>
            <tr>
                <td>Terakhir Update</td>
                <td>{{ $cashFlow->updatedBy?->name ?? '-' }} <small class="text-muted">({{ $cashFlow->updated_at ? Carbon\Carbon::parse($cashFlow->updated_at)->format('d/m/Y H:i') : '-' }})</small></td>
            </tr>
            <tr>
                <td>Verifikasi</td>
                <td>
                    @if ($cashFlow->verified_at)
                        {{ $cashFlow->verifiedBy?->name ?? '-' }} <small class="text-muted">({{ Carbon\Carbon::parse($cashFlow->verified_at)->format('d/m/Y H:i') }})</small>
                    @else
                        <span class="text-muted">Belum diverifikasi</span>
                    @endif
                </td>
            </tr>
        </table>

        <div style="margin-top:24px; display:flex; gap:8px; flex-wrap:wrap">
            <a href="{{ route('cash-flows.index') }}" class="btn btn-default">
                <i class="fa fa-arrow-left"></i> Kembali
            </a>
            @can('edit cash flows')
            <a href="{{ route('cash-flows.edit', $cashFlow->id) }}" class="btn btn-primary">
                <i class="fa fa-pencil"></i> Edit
            </a>
            @endcan
            <div style="margin-left:auto; display:flex; gap:8px">
                @can('verify cash flows')
                @if ($cashFlow->status === 'pending')
                <button type="button" class="btn btn-success" id="btn-verify-detail">
                    <i class="fa fa-check-circle"></i> Verify
                </button>
                @endif
                @endcan
                @can('cancel cash flows')
                @if ($cashFlow->status !== 'cancelled')
                <button type="button" class="btn btn-danger" id="btn-cancel-detail">
                    <i class="fa fa-ban"></i> Cancel
                </button>
                @endif
                @endcan
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    const id = {{ $cashFlow->id }};

    $('#btn-verify-detail').on('click', function () {
        Swal.fire({
            title: 'Verifikasi Cash Flow?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#27ae60',
            confirmButtonText: 'Ya, Verifikasi',
            cancelButtonText: 'Batal'
        }).then(r => {
            if (r.isConfirmed) {
                $.ajax({
                    url: "{{ url('portal/cash-flows') }}/" + id + "/verify",
                    type: 'PATCH',
                    data: { _token: "{{ csrf_token() }}" }
                })
                .done(res => {
                    Swal.fire({ icon: 'success', title: 'Terverifikasi', timer: 1500, showConfirmButton: false })
                    .then(() => window.location.reload());
                })
                .fail(xhr => Swal.fire('Error', xhr.responseJSON?.message || 'Gagal', 'error'));
            }
        });
    });

    $('#btn-cancel-detail').on('click', function () {
        Swal.fire({
            title: 'Batalkan Cash Flow?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, Batalkan',
            cancelButtonText: 'Batal'
        }).then(r => {
            if (r.isConfirmed) {
                $.ajax({
                    url: "{{ url('portal/cash-flows') }}/" + id + "/cancel",
                    type: 'PATCH',
                    data: { _token: "{{ csrf_token() }}" }
                })
                .done(res => {
                    Swal.fire({ icon: 'success', title: 'Dibatalkan', timer: 1500, showConfirmButton: false })
                    .then(() => window.location.reload());
                })
                .fail(xhr => Swal.fire('Error', xhr.responseJSON?.message || 'Gagal', 'error'));
            }
        });
    });
});
</script>
@endpush
