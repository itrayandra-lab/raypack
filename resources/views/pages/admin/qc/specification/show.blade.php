@extends('layouts.admin.app')
@section('title', $page)
@section('content')
@php
    $perm = $cfg['permission'];
    $info = match ($type) {
        'RAW_MATERIAL' => [
            'Nama Bahan Baku' => $spec->subjectName(),
            'Suplier' => $spec->supplierName(),
            'Bentuk Sediaan' => $spec->physical_form ?: ($spec->ingredientTechnical?->dosage_form ?: '-'),
        ],
        'PACKAGING' => [
            'Nama Bahan Pengemas' => $spec->subjectName(),
            'Suplier' => $spec->supplierName(),
            'Jenis Kemasan' => $spec->physical_form ?: ($spec->packagingType?->package_name ?: '-'),
        ],
        'BULK' => [
            'Nama Produk' => $spec->subjectName(),
            'No Formulasi' => $spec->formula?->formula_no ?: '-',
            'Penampakan' => optional($spec->items->first(fn ($i) => strtolower(trim($i->specification_point)) === 'bentuk sediaan'))->specification ?: ($spec->physical_form ?: '-'),
        ],
        default => [
            'Nama Produk' => $spec->subjectName(),
            'Bentuk Sediaan' => $spec->physical_form ?: '-',
        ],
    };
@endphp
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title" style="margin:0;">Detail {{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div style="display:flex; align-items:flex-start; justify-content:space-between; flex-wrap:wrap; gap:10px; margin-bottom:15px;">
                    <div>
                        @foreach($info as $label => $value)
                            <p style="margin:0 0 4px;"><strong style="display:inline-block; min-width:160px;">{{ $label }}</strong>: {{ $value }}</p>
                        @endforeach
                        <p style="margin:0 0 4px;"><strong style="display:inline-block; min-width:160px;">Dibuat Oleh</strong>: {{ $spec->creator?->name ?? '-' }}</p>
                    </div>

                    <div class="hpp-actions">
                        <a href="{{ route('qc.specifications.index', $slug) }}" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> Kembali</a>
                        <a href="{{ route('qc.specifications.pdf', [$slug, $spec->id]) }}" target="_blank" rel="noopener" class="btn btn-danger btn-sm"><i class="fa fa-file-pdf-o"></i> PDF</a>
                        @can('edit ' . $perm)
                            <a href="{{ route('qc.specifications.edit', [$slug, $spec->id]) }}" class="btn btn-primary btn-sm"><i class="fa fa-edit"></i> Edit</a>
                        @endcan
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr style="background:#bebebe;">
                                <th class="text-center" style="width:50px;">No</th>
                                <th class="text-center" style="width:30%;">Tes</th>
                                <th class="text-center">Spesifikasi</th>
                                <th class="text-center" style="width:22%;">Metode</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $section = null; $no = 0; @endphp
                            @forelse($spec->items as $item)
                                @php
                                    $point = (string) $item->specification_point;
                                    // Kemasan: "WADAH - Bentuk" -> baris judul kuning WADAH, nomor mulai dari 1 per bagian (sama dengan PDF).
                                    if ($type === 'PACKAGING' && str_contains($point, ' - ')) {
                                        [$sec, $point] = explode(' - ', $point, 2);
                                    } else {
                                        $sec = null;
                                    }
                                @endphp
                                @if($sec !== null && $sec !== $section)
                                    @php $section = $sec; $no = 0; @endphp
                                    <tr><td colspan="4" class="text-center" style="background:#ffff00; font-weight:700;">{{ $section }}</td></tr>
                                @endif
                                @php $no++; @endphp
                                <tr>
                                    <td class="text-center">{{ $no }}</td>
                                    <td>{{ $point }}</td>
                                    <td>{!! nl2br(e((string) \App\Support\QcUnit::display($item->specification_point, (string) $item->specification))) !!}</td>
                                    <td>{{ $item->method }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted">Belum ada poin spesifikasi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($spec->image)
                    <h4>{{ $type === 'PACKAGING' ? 'Lampiran (Foto Kemasan)' : 'Gambar' }}</h4>
                    <img src="{{ asset('storage/' . $spec->image) }}" style="max-height:240px;" alt="Lampiran">
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
