@php
    $bpomName = null;
    $productName = $product->name ?: '-';

    if ($product->status === 'Selesai BPOM') {
        // Sudah selesai: ambil nama dari m_products (kolom name)
        $bpomName = $product->name ?: null;
    } elseif ($product->formulation) {
        $bpomProduct = $product->formulation->bpomProducts->first();
        if ($bpomProduct && $bpomProduct->product_name) {
            $bpomName = $bpomProduct->product_name;
        } elseif ($product->formulation->product_name) {
            $productName = $product->formulation->product_name;
        }
    }

    $legalItems = [
        'BPOM' => [
            'no' => $product->no_bpom,
            'start' => $product->bpom_start_date,
            'end' => $product->bpom_end_date,
            'file' => $product->bpom_attachment,
        ],
        'Halal' => [
            'no' => $product->no_halal,
            'start' => $product->halal_start_date,
            'end' => $product->halal_end_date,
            'file' => $product->halal_attachment,
        ],
        'Kemenkes' => [
            'no' => $product->no_kemenkes,
            'start' => $product->kemenkes_start_date,
            'end' => $product->kemenkes_end_date,
            'file' => $product->kemenkes_attachment,
        ],
    ];
@endphp

<div class="row">
    <div class="col-md-6">
        <h5>Informasi Dasar</h5>
        <table class="table table-bordered">
            <tr><td><strong>SKU Code</strong></td><td>{{ $product->sku_code ?? '-' }}</td></tr>
            <tr><td><strong>Nama Produk</strong></td><td>{{ $productName }}</td></tr>
            <tr><td><strong>Status</strong></td><td><span class="badge {{ $product->status_color }}">{!! $product->status_label !!}</span></td></tr>
            <tr><td><strong>Pabrik/Manufactured</strong></td><td>{{ $product->pendaftar_bpom ?? '-' }}</td></tr>
            <tr><td><strong>Perusahaan Pemohon Notifikasi</strong></td><td>{{ $product->notification_applicant_company ?? '-' }}</td></tr>
            <tr><td><strong>Deskripsi</strong></td><td>{{ $product->description ?? '-' }}</td></tr>
            <tr><td><strong>Dibuat</strong></td><td>{{ optional($product->created_at)->format('d/m/Y H:i') ?? '-' }}</td></tr>
            <tr><td><strong>Diupdate</strong></td><td>{{ optional($product->updated_at)->format('d/m/Y H:i') ?? '-' }}</td></tr>
        </table>

        <h5>Brand &amp; Kategori</h5>
        <table class="table table-bordered">
            <tr>
                <td><strong>Brand</strong></td>
                <td>{{ $product->brand->brand_name ?? '-' }} ({{ $product->brand->brand_code ?? '-' }})<br>
                    <small class="text-muted">{{ $product->brand->customer->nama_customer ?? '-' }}</small></td>
            </tr>
            <tr><td><strong>Kategori</strong></td><td>{{ $product->category->category_name ?? '-' }} ({{ $product->category->code_cat ?? '-' }})</td></tr>
            @if($bpomName)
                <tr><td><strong>Nama Bpom</strong></td><td>{{ $bpomName }}</td></tr>
            @endif
        </table>
    </div>

    <div class="col-md-6">
        <h5>Formulasi</h5>
        <table class="table table-bordered">
            <tr><td><strong>No Formulasi</strong></td><td>{{ $product->formulation->formula_no ?? '-' }}</td></tr>
            <tr><td><strong>Nama Produk Formula</strong></td><td>{{ $product->formulation->product_name ?? '-' }}</td></tr>
            <tr>
                <td><strong>Status</strong></td>
                <td>
                    @if($product->formulation)
                        <span class="badge {{ $product->formulation->status_color }}">{{ $product->formulation->status_label }}</span>
                    @else
                        -
                    @endif
                </td>
            </tr>
        </table>

        <h5>Varian Ukuran</h5>
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Netto</th>
                        <th>Satuan</th>
                        <th>Display</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($product->variants as $index => $variant)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $variant->formatted_netto }}</td>
                            <td>{{ $variant->uom->name ?? '-' }} ({{ $variant->uom->symbol ?? '-' }})</td>
                            <td><span class="badge badge-info">{{ $variant->display_name }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted">Belum ada varian ukuran</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <h5>Masa Berlaku &amp; Dokumen</h5>
        <div class="row">
            @foreach($legalItems as $label => $item)
                <div class="col-md-4">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th colspan="2" class="text-center" style="background:#f7f7f7;">
                                    <i class="fa {{ $label === 'BPOM' ? 'fa-certificate' : ($label === 'Halal' ? 'fa-star' : 'fa-building') }}"></i> No. {{ $label }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td><strong>No {{ $label }}</strong></td><td>{{ $item['no'] ?? '-' }}</td></tr>
                            <tr><td><strong>Masa Berlaku</strong></td><td>{{ optional($item['start'])->format('d/m/Y') ?? '-' }} s/d {{ optional($item['end'])->format('d/m/Y') ?? '-' }}</td></tr>
                            <tr>
                                <td><strong>File</strong></td>
                                <td>
                                    @if($item['file'])
                                        <a href="{{ asset('storage/' . $item['file']) }}" target="_blank" class="btn btn-xs btn-primary">
                                            <i class="fa fa-paperclip"></i> Lihat file
                                        </a>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            @endforeach
        </div>
    </div>
</div>