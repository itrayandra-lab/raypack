@extends('layouts.admin.app')

@section('title', 'Detail HPP')

@push('styles')
<style>
    #hpp-detail .hpp-header-content,
    #hpp-detail .hpp-actions,
    #hpp-detail .hpp-action-group {
        display: flex;
        align-items: center;
    }

    #hpp-detail .hpp-header-content {
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
    }

    #hpp-detail .hpp-heading {
        min-width: 220px;
    }

    #hpp-detail .hpp-heading h3 {
        margin: 0;
        line-height: 1.4;
    }

    #hpp-detail .hpp-heading small {
        display: block;
        margin-top: 5px;
        opacity: .85;
    }

    #hpp-detail .hpp-actions,
    #hpp-detail .hpp-action-group {
        gap: 6px;
        flex-wrap: wrap;
    }

    #hpp-detail .hpp-action-group form {
        display: inline-flex;
        margin: 0;
    }

    #hpp-detail .hpp-section {
        margin-bottom: 20px;
    }

    #hpp-detail .hpp-section > .panel-heading {
        padding: 13px 16px;
    }

    #hpp-detail .hpp-section > .panel-body {
        padding: 16px;
    }

    #hpp-detail .hpp-info-item {
        min-height: 62px;
        margin-bottom: 12px;
    }

    #hpp-detail .hpp-info-label {
        display: block;
        margin-bottom: 6px;
        color: #777;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: .04em;
    }

    #hpp-detail .hpp-info-value {
        color: #333;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    #hpp-detail .hpp-table {
        margin-bottom: 0;
    }

    #hpp-detail .hpp-table thead th {
        white-space: nowrap;
        vertical-align: middle;
        background: #f7f8fa;
    }

    #hpp-detail .hpp-table tbody td {
        vertical-align: middle;
    }

    #hpp-detail .hpp-number {
        text-align: right;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    #hpp-detail .hpp-summary-row {
        display: flex;
        justify-content: flex-end;
    }

    #hpp-detail .hpp-summary {
        width: 100%;
        max-width: 520px;
    }

    #hpp-detail .hpp-summary th,
    #hpp-detail .hpp-summary td {
        padding: 10px 12px;
        vertical-align: middle;
    }

    #hpp-detail .hpp-final-price th {
        color: #155724;
        font-size: 16px;
    }

    #hpp-detail .hpp-final-price .hpp-number {
        font-size: 20px;
    }

    /* Header gradient: hijau di kiri -> putih di kanan */
    #hpp-detail .hpp-section.panel-primary > .panel-heading {
        background: linear-gradient(90deg, #00a995 0%, #00a995 50%, #7fd8cb 75%, #ffffff 100%) !important;
        color: #ffffff;
    }

    #hpp-detail .hpp-heading h3 {
        color: #ffffff;
    }

    #hpp-detail .hpp-heading strong {
        color: #ffffff;
    }

    #hpp-detail .hpp-heading small {
        color: rgba(255, 255, 255, .85);
        opacity: 1;
    }

    /* Kapsul putih transparan agar tombol tetap kontras di atas gradient */
    #hpp-detail .hpp-actions {
        background: rgba(255, 255, 255, .92);
        border-radius: 8px;
        padding: 6px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, .08);
    }

    @media (max-width: 767px) {
        #hpp-detail .hpp-header-content {
            align-items: flex-start;
        }

        #hpp-detail .hpp-actions {
            width: 100%;
        }

        #hpp-detail .hpp-actions > a,
        #hpp-detail .hpp-action-group > a,
        #hpp-detail .hpp-action-group button {
            flex: 1 1 auto;
        }

        #hpp-detail .hpp-section > .panel-body {
            padding: 12px;
        }

        #hpp-detail .hpp-summary-row {
            justify-content: stretch;
        }
    }
</style>
@endpush

@section('content')
@php
    $formatNumber = fn ($value) => rtrim(rtrim(number_format((float) $value, 4, ',', '.'), '0'), ',');
@endphp
<div class="row" id="hpp-detail">
    <div class="col-md-12">
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <div class="panel panel-primary hpp-section">
            <div class="panel-heading">
                <div class="hpp-header-content">
                    <div class="hpp-heading">
                        <h3 class="panel-title">Detail HPP — {{ $calculation->formula_number }}{{ $calculation->hpp_no ? ' · '.$calculation->hpp_no : '' }}</h3>
                        <div><strong>Produk:</strong> {{ $calculation->formula?->product_name ?: '-' }}</div>
                        <small>Revisi {{ $calculation->revision_no }} · Dibuat {{ $calculation->created_at->format('d/m/Y H:i') }}</small>
                    </div>
                    <div class="hpp-actions">
                        <a class="btn btn-default btn-sm" href="{{ route('costing.hpp-calculations.index') }}">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </a>
                        @can('edit hpp calculations')
                            <a class="btn btn-warning btn-sm" href="{{ route('costing.hpp-calculations.edit', $calculation) }}">
                                <i class="fa fa-edit"></i> Edit HPP
                            </a>
                        @endcan
                        <div class="hpp-action-group">
                            <a class="btn btn-success btn-sm" href="{{ route('costing.hpp-calculations.export', [$calculation, 'xlsx']) }}">
                                <i class="fa fa-file-excel-o"></i> Excel
                            </a>
                            <a class="btn btn-danger btn-sm" href="{{ route('costing.hpp-calculations.export', [$calculation, 'pdf']) }}" target="_blank" rel="noopener">
                                <i class="fa fa-file-pdf-o"></i> PDF
                            </a>
                        </div>
                        @can('approve hpp calculations')
                            @if($calculation->status !== 'approved')
                                <form method="POST" action="{{ route('costing.hpp-calculations.approve', $calculation) }}" onsubmit="return confirm('Setujui perhitungan HPP ini?')">
                                    @csrf
                                    <button class="btn btn-info btn-sm" type="submit"><i class="fa fa-check"></i> Setujui HPP</button>
                                </form>
                            @endif
                        @endcan
                        @can('delete hpp calculations')
                            <form method="POST" action="{{ route('costing.hpp-calculations.destroy', $calculation) }}" class="hpp-delete-form">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-danger btn-sm" type="submit"><i class="fa fa-trash"></i> Hapus</button>
                            </form>
                        @endcan
                    </div>
                </div>
            </div>
        </div>

        <div class="panel panel-default hpp-section">
            <div class="panel-heading">
                <h4 class="panel-title">Informasi Perhitungan</h4>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-sm-3 col-xs-6">
                        <div class="hpp-info-item">
                            <span class="hpp-info-label">Status</span>
                            <span class="label {{ $calculation->status === 'approved' ? 'label-success' : 'label-warning' }}">{{ ucfirst($calculation->status) }}</span>
                        </div>
                    </div>
                    <div class="col-sm-3 col-xs-6">
                        <div class="hpp-info-item">
                            <span class="hpp-info-label">PPN</span>
                            <span class="hpp-info-value">{{ $calculation->vat_status === 'vat' ? $formatNumber($calculation->vat_percentage).'%' : 'Non-PPN' }}</span>
                        </div>
                    </div>
                    <div class="col-sm-3 col-xs-6">
                        <div class="hpp-info-item">
                            <span class="hpp-info-label">Faktor Pertambahan</span>
                            <span class="hpp-info-value">{{ $calculation->addition_input }}</span>
                        </div>
                    </div>
                    <div class="col-sm-3 col-xs-6">
                        <div class="hpp-info-item">
                            <span class="hpp-info-label">Dibuat Oleh</span>
                            <span class="hpp-info-value">{{ $calculation->creator?->name ?? '-' }}</span>
                        </div>
                    </div>
                    @if($calculation->approved_at)
                        <div class="col-sm-12">
                            <div class="hpp-info-item">
                                <span class="hpp-info-label">Disetujui</span>
                                <span class="hpp-info-value">{{ $calculation->approved_at->format('d/m/Y H:i') }} — {{ $calculation->approver?->name ?? '-' }}</span>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="panel panel-default hpp-section">
            <div class="panel-heading">
                <h4 class="panel-title">Rincian Bahan Baku <span class="text-muted">({{ $calculation->items->count() }} bahan)</span></h4>
            </div>
            <div class="panel-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover hpp-table">
                        <thead>
                            <tr>
                                <th class="text-center">No</th>
                                <th>Bahan Baku</th>
                                <th>Supplier</th>
                                <th class="hpp-number">Persentase</th>
                                <th class="hpp-number">Harga/kg</th>
                                <th class="hpp-number">Harga/g</th>
                                <th class="hpp-number">Total Harga</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($calculation->items as $item)
                                <tr>
                                    <td class="text-center">{{ $loop->iteration }}</td>
                                    <td>{{ $item->raw_material_name }}</td>
                                    <td>{{ $item->supplier_name ?? '-' }}</td>
                                    <td class="hpp-number">{{ $formatNumber($item->percentage) }}%</td>
                                    <td class="hpp-number">Rp {{ $formatNumber($item->price_per_kg) }}</td>
                                    <td class="hpp-number">Rp {{ $formatNumber($item->price_per_gram) }}</td>
                                    <td class="hpp-number">Rp {{ $formatNumber($item->total_price) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted">Belum ada rincian bahan baku.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="hpp-summary-row" style="margin-top: 16px;">
                    <table class="table table-bordered hpp-summary">
                        <tbody>
                            <tr>
                                <th>Total Biaya Bahan</th>
                                <td class="hpp-number">Rp {{ $formatNumber($calculation->total_materials_cost) }}</td>
                            </tr>
                            <tr>
                                <th>Total PPN</th>
                                <td class="hpp-number">Rp {{ $formatNumber($calculation->total_vat_amount) }}</td>
                            </tr>
                            <tr>
                                <th>Pertambahan ({{ $calculation->addition_input }})</th>
                                <td class="hpp-number">Rp {{ $formatNumber($calculation->addition_amount) }}</td>
                            </tr>
                            <tr class="success hpp-final-price">
                                <th>HPP per gram</th>
                                <th class="hpp-number">Rp {{ $formatNumber($calculation->final_price_per_gram) }}</th>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @php
            $rupiah = fn ($value) => number_format(ceil((float) $value - 1e-9), 0, ',', '.');
            $quotationRows = $calculation->quotationRows;
            $quotationCostNames = $quotationRows->flatMap(fn ($row) => array_keys($row->costs ?? []))->unique()->values();
            $quotationExtraNames = $calculation->quotationExtraCosts->pluck('name')->unique()->values();
            $showVat = $calculation->quotation_vat_status === 'vat';
        @endphp
        <div class="panel panel-default hpp-section">
            <div class="panel-heading">
                <h4 class="panel-title">Rincian Harga per MOQ
                    <span class="text-muted">({{ $showVat ? 'VAT '.$formatNumber($calculation->quotation_vat_percentage).'%' : 'Non-VAT' }})</span>
                </h4>
            </div>
            <div class="panel-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover hpp-table">
                        <thead>
                            <tr>
                                <th class="text-center">No</th>
                                <th class="hpp-number">MOQ (pcs)</th>
                                <th class="hpp-number">Netto (mL)</th>
                                <th class="hpp-number">Harga/gr</th>
                                <th class="hpp-number">Jumlah Netto</th>
                                @foreach($quotationCostNames as $name)
                                    <th class="hpp-number">{{ $name }}</th>
                                @endforeach
                                <th class="hpp-number">Harga</th>
                                @foreach($quotationExtraNames as $name)
                                    <th class="hpp-number">{{ $name }}</th>
                                @endforeach
                                <th class="hpp-number">Total Price</th>
                                <th class="hpp-number">Offer Price</th>
                                @if($showVat)
                                    <th class="hpp-number">VAT</th>
                                    <th class="hpp-number">Inc VAT</th>
                                @endif
                                <th class="hpp-number" style="text-align:left;">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($quotationRows as $row)
                                <tr>
                                    <td class="text-center">{{ $loop->iteration }}</td>
                                    <td class="hpp-number">{{ $rupiah($row->moq) }}</td>
                                    <td class="hpp-number">{{ $rupiah($row->netto_ml) }}</td>
                                    <td class="hpp-number">{{ $formatNumber($row->hpp_per_gram) }}</td>
                                    <td class="hpp-number">{{ $rupiah($row->jumlah_netto) }}</td>
                                    @foreach($quotationCostNames as $name)
                                        <td class="hpp-number">{{ isset($row->costs[$name]) ? $rupiah($row->costs[$name]) : '-' }}</td>
                                    @endforeach
                                    <td class="hpp-number"><strong>{{ $rupiah($row->harga) }}</strong></td>
                                    @foreach($quotationExtraNames as $name)
                                        @php
                                            $extra = $calculation->quotationExtraCosts->first(fn ($e) => $e->name === $name && abs((float) $e->netto_ml - (float) $row->netto_ml) < 0.0001);
                                        @endphp
                                        <td class="hpp-number">{{ $extra ? $rupiah($extra->price) : '-' }}</td>
                                    @endforeach
                                    <td class="hpp-number">{{ $rupiah($row->total_price) }}</td>
                                    <td class="hpp-number"><strong>{{ $rupiah($row->offer_price) }}</strong></td>
                                    @if($showVat)
                                        <td class="hpp-number">{{ $rupiah($row->vat_amount) }}</td>
                                        <td class="hpp-number"><strong>{{ $rupiah($row->offer_price_with_vat) }}</strong></td>
                                    @endif
                                    <td class="hpp-number" style="text-align:left;white-space:normal;min-width:200px;">{{ $row->keterangan ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="20" class="text-center text-muted">Belum ada rincian harga per MOQ.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).on('submit', '.hpp-delete-form', function (e) {
        e.preventDefault();

        const form = this;

        Swal.fire({
            title: 'Hapus HPP?',
            text: 'Perhitungan HPP ini akan dihapus permanen.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (result.isConfirmed) {
                form.submit();
            }
        });
    });
</script>
@endpush
