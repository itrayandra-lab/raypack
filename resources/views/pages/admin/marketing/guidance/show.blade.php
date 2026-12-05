@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-file-text-o"></i> {{ $page }}</h3>
            </div>
            <div class="panel-body">

                <div class="pull-right" style="margin-bottom:15px;">
                    @if($guidance->is_template)
                        <a href="{{ route('marketing.guidance.edit', $guidance->id) }}" class="btn btn-warning"><i class="fa fa-edit"></i> Edit</a>
                        <a href="{{ route('marketing.guidance.pdf', $guidance->id) }}" class="btn btn-danger" target="_blank"><i class="fa fa-file-pdf-o"></i> PDF</a>
                    @else
                        <a href="{{ route('marketing.guidance.edit.upload', $guidance->id) }}" class="btn btn-warning"><i class="fa fa-edit"></i> Edit</a>
                        <a href="{{ route('marketing.guidance.download-file', $guidance->id) }}" class="btn btn-danger" target="_blank"><i class="fa fa-download"></i> Download File</a>
                    @endif
                    <a href="{{ route('marketing.guidance.index') }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> Kembali</a>
                </div>
                <div class="clearfix"></div>

                @if(!$guidance->is_template && $guidance->file_path)
                    <!-- UPLOADED FILE VIEW -->
                    <div style="border: 2px solid #333; padding: 0; margin-bottom: 30px;">
                        <table style="width: 100%; border-collapse: collapse;">
                            <tr>
                                <td style="width: 25%; border-right: 2px solid #333; padding: 20px; text-align: center; vertical-align: middle;">
                                    <div style="width: 120px; height: 120px; margin: 0 auto; display: flex; align-items: center; justify-content: center;">
                                        <img src="{{ $companyLogo ?? asset('assets/logo.png') }}" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                                    </div>
                                    <div style="margin-top: 10px; font-size: 11px; font-weight: bold; color: #333;">PT Lunaray Beauty Factory</div>
                                </td>
                                <td style="width: 45%; border-right: 2px solid #333; padding: 20px; text-align: center; vertical-align: middle;">
                                    <h3 style="margin: 0; font-size: 24px; font-weight: bold;">GUIDANCE KEMASAN</h3>
                                    <p style="margin: 10px 0 0 0; font-size: 14px; color: #666;"><i class="fa fa-upload"></i> Uploaded File</p>
                                </td>
                                <td style="width: 30%; padding: 15px; vertical-align: top;">
                                    <table style="width: 100%; font-size: 12px;">
                                        <tr>
                                            <td style="padding: 3px 0;"><strong>No. Dokumen</strong></td>
                                            <td style="padding: 3px 5px;">:</td>
                                            <td style="padding: 3px 0;">{{ $guidance->doc_number }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding: 3px 0;"><strong>Tanggal Berlaku</strong></td>
                                            <td style="padding: 3px 5px;">:</td>
                                            <td style="padding: 3px 0;">{{ $guidance->effective_date?->translatedFormat('j F Y') ?? '-' }}</td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <div style="margin-bottom: 30px;">
                        <div class="row">
                            <div class="col-md-2"><strong>Nama Merek</strong></div>
                            <div class="col-md-1" style="text-align: center;">:</div>
                            <div class="col-md-9">{{ $guidance->brand->brand_name ?? '-' }}</div>
                        </div>
                        <div class="row" style="margin-top: 10px;">
                            <div class="col-md-2"><strong>Customer</strong></div>
                            <div class="col-md-1" style="text-align: center;">:</div>
                            <div class="col-md-9">{{ $guidance->customer->full_name ?? '-' }}</div>
                        </div>
                        <div class="row" style="margin-top: 10px;">
                            <div class="col-md-2"><strong>Nama Produk</strong></div>
                            <div class="col-md-1" style="text-align: center;">:</div>
                            <div class="col-md-9">{{ $guidance->product->name ?? '-' }}</div>
                        </div>
                        @if($guidance->product_variant)
                        <div class="row" style="margin-top: 10px;">
                            <div class="col-md-2"><strong>Varian Produk</strong></div>
                            <div class="col-md-1" style="text-align: center;">:</div>
                            <div class="col-md-9">
                                @php
                                    $variantIds = is_array($guidance->product_variant) ? $guidance->product_variant : json_decode($guidance->product_variant, true);
                                    if (!empty($variantIds)) {
                                        $variants = \App\Models\ProductVariant::whereIn('id', $variantIds)
                                            ->with('uom:id,name,symbol')
                                            ->orderBy('netto')
                                            ->get();
                                        $variantNames = $variants->map(function($v) {
                                            $formatted = rtrim(rtrim(number_format($v->netto, 3, '.', ''), '0'), '.');
                                            $uomSymbol = $v->uom?->symbol ?? $v->uom?->name ?? 'UOM';
                                            return $formatted . ' ' . $uomSymbol;
                                        })->toArray();
                                        echo !empty($variantNames) ? implode(', ', $variantNames) : '-';
                                    } else {
                                        echo '-';
                                    }
                                @endphp
                            </div>
                        </div>
                        @endif
                        <div class="row" style="margin-top: 10px;">
                            <div class="col-md-2"><strong>Nomor Notifikasi</strong></div>
                            <div class="col-md-1" style="text-align: center;">:</div>
                            <div class="col-md-9">{{ $guidance->no_bpom ?? '-' }}</div>
                        </div>
                    </div>

                    <!-- File Preview -->
                    @php
                        $extension = strtolower(pathinfo($guidance->file_path, PATHINFO_EXTENSION));
                        $isPdf = $extension === 'pdf';
                        $isImage = in_array($extension, ['jpg', 'jpeg', 'png', 'gif']);
                    @endphp

                    @if($isPdf || $isImage)
                    <div style="margin-top: 30px; margin-bottom: 30px;">
                        <div style="font-size: 16px; font-weight: bold; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #e0e0e0;">
                            <i class="fa fa-eye"></i> Preview File
                        </div>
                        <div style="border: 2px solid #ddd; padding: 20px; background: #f9f9f9; text-align: center;">
                            @if($isPdf)
                                <iframe src="{{ asset('storage/' . $guidance->file_path) }}" style="width: 100%; height: 800px; border: 1px solid #ccc;"></iframe>
                            @elseif($isImage)
                                <img src="{{ asset('storage/' . $guidance->file_path) }}" style="max-width: 100%; height: auto; border: 1px solid #ccc;">
                            @endif
                        </div>
                    </div>
                    @endif

                    <div style="margin-top: 30px; border: 3px dashed #007bff; padding: 40px; text-align: center; background: #f8f9fa; border-radius: 8px;">
                        <i class="fa fa-file" style="font-size: 64px; color: #007bff; margin-bottom: 20px;"></i>
                        <h4 style="margin: 0 0 10px 0; font-weight: bold;">File Guidance</h4>
                        <p style="margin: 0 0 20px 0; color: #666;">{{ basename($guidance->file_path) }}</p>
                        <a href="{{ route('marketing.guidance.download-file', $guidance->id) }}" class="btn btn-primary btn-lg" target="_blank">
                            <i class="fa fa-download"></i> Download File
                        </a>
                        @if($isPdf)
                        <a href="{{ asset('storage/' . $guidance->file_path) }}" class="btn btn-info btn-lg" target="_blank">
                            <i class="fa fa-external-link"></i> Buka di Tab Baru
                        </a>
                        @endif
                    </div>

                @else
                    <!-- TEMPLATE VIEW (EXISTING CODE) -->

                <!-- KOP -->
                <div style="border: 2px solid #333; padding: 0; margin-bottom: 30px;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="width: 25%; border-right: 2px solid #333; padding: 20px; text-align: center; vertical-align: middle;">
                                <div style="width: 120px; height: 120px; margin: 0 auto; display: flex; align-items: center; justify-content: center;">
                                    <img src="{{ $companyLogo ?? asset('assets/logo.png') }}" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                                </div>
                                <div style="margin-top: 10px; font-size: 11px; font-weight: bold; color: #333;">PT Lunaray Beauty Factory</div>
                            </td>
                            <td style="width: 45%; border-right: 2px solid #333; padding: 20px; text-align: center; vertical-align: middle;">
                                <h3 style="margin: 0; font-size: 24px; font-weight: bold;">GUIDANCE KEMASAN</h3>
                            </td>
                            <td style="width: 30%; padding: 15px; vertical-align: top;">
                                <table style="width: 100%; font-size: 12px;">
                                    <tr>
                                        <td style="padding: 3px 0;"><strong>No. Dokumen</strong></td>
                                        <td style="padding: 3px 5px;">:</td>
                                        <td style="padding: 3px 0;">{{ $guidance->doc_number }}</td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 3px 0;"><strong>Tanggal Berlaku</strong></td>
                                        <td style="padding: 3px 5px;">:</td>
                                        <td style="padding: 3px 0;">{{ $guidance->effective_date?->translatedFormat('j F Y') ?? '-' }}</td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>
                </div>

                <!-- Product Info -->
                <div style="margin-bottom: 30px;">
                    <div class="row">
                        <div class="col-md-2"><strong>Nama Merek</strong></div>
                        <div class="col-md-1" style="text-align: center;">:</div>
                        <div class="col-md-9">{{ $guidance->brand->brand_name ?? '-' }}</div>
                    </div>
                    <div class="row" style="margin-top: 10px;">
                        <div class="col-md-2"><strong>Nama Produk</strong></div>
                        <div class="col-md-1" style="text-align: center;">:</div>
                        <div class="col-md-9">{{ $guidance->product->name ?? '-' }}</div>
                    </div>
                    <div class="row" style="margin-top: 10px;">
                        <div class="col-md-2"><strong>Nomor Notifikasi</strong></div>
                        <div class="col-md-1" style="text-align: center;">:</div>
                        <div class="col-md-9">{{ $guidance->bpom_number ?? '-' }}</div>
                    </div>
                </div>

                <!-- Primary Packaging -->
                @if($guidance->primary_packaging && count($guidance->primary_packaging) > 0)
                <div style="margin-top: 30px;">
                    <div style="font-size: 16px; font-weight: bold; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #e0e0e0;">
                        <i class="fa fa-cube"></i> 1. PRIMARY PACKAGING / KEMASAN PRIMER
                    </div>
                    @foreach($guidance->primary_packaging as $block)
                    <div style="border: 2px solid #333; margin-bottom: 10px;">
                        <table style="width: 100%; border-collapse: collapse;">
                            <tr>
                                <td style="width: 30%; border-right: 2px solid #333; padding: 15px; text-align: center; vertical-align: middle; background: #fafafa;">
                                    @if(!empty($block['image']))
                                        <img src="{{ asset('storage/' . $block['image']) }}" style="max-width: 100%; max-height: 200px; object-fit: contain;">
                                    @else
                                        <span style="color: #999;">Tidak ada gambar</span>
                                    @endif
                                </td>
                                <td style="width: 70%; padding: 15px;">
                                    <table style="width: 100%;">
                                        @foreach($block['details'] ?? [] as $d)
                                        <tr>
                                            <td style="width: 35%; padding: 5px; font-weight: 600; vertical-align: top;">{{ $d['label'] ?? '' }}</td>
                                            <td style="width: 5%; padding: 5px;">:</td>
                                            <td style="width: 60%; padding: 5px;">{{ $d['value'] ?? '' }}</td>
                                        </tr>
                                        @endforeach
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </div>
                    @endforeach
                </div>
                @endif

                <!-- Secondary Packaging -->
                @if($guidance->secondary_packaging && count($guidance->secondary_packaging) > 0)
                <div style="margin-top: 30px;">
                    <div style="font-size: 16px; font-weight: bold; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #e0e0e0;">
                        <i class="fa fa-cubes"></i> 2. SECONDARY PACKAGING / KEMASAN LUAR
                    </div>
                    @foreach($guidance->secondary_packaging as $block)
                    <div style="border: 2px solid #333; margin-bottom: 10px;">
                        <table style="width: 100%; border-collapse: collapse;">
                            <tr>
                                <td style="width: 30%; border-right: 2px solid #333; padding: 15px; text-align: center; vertical-align: middle; background: #fafafa;">
                                    @if(!empty($block['image']))
                                        <img src="{{ asset('storage/' . $block['image']) }}" style="max-width: 100%; max-height: 200px; object-fit: contain;">
                                    @else
                                        <span style="color: #999;">Tidak ada gambar</span>
                                    @endif
                                </td>
                                <td style="width: 70%; padding: 15px;">
                                    <table style="width: 100%;">
                                        @foreach($block['details'] ?? [] as $d)
                                        <tr>
                                            <td style="width: 35%; padding: 5px; font-weight: 600; vertical-align: top;">{{ $d['label'] ?? '' }}</td>
                                            <td style="width: 5%; padding: 5px;">:</td>
                                            <td style="width: 60%; padding: 5px;">{{ $d['value'] ?? '' }}</td>
                                        </tr>
                                        @endforeach
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </div>
                    @endforeach
                </div>
                @endif

                <!-- Marking Design -->
                @if($guidance->marking_design && count($guidance->marking_design) > 0)
                <div style="margin-top: 30px;">
                    <div style="font-size: 16px; font-weight: bold; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #e0e0e0;">
                        <i class="fa fa-paint-brush"></i> 3. MARKING DESIGN / DESAIN PENANDAAN KEMASAN
                    </div>
                    @foreach($guidance->marking_design as $section)
                    <div style="border: 2px solid #ddd; margin-bottom: 20px; background: #fff;">
                        <div style="background: #f5f5f5; padding: 12px 15px; border-bottom: 2px solid #ddd;">
                            <strong>{{ $section['section_title'] ?? '' }}</strong>
                        </div>
                        <div style="padding: 20px;">
                            @if(!empty($section['images']) && count($section['images']) > 0)
                            <div style="margin-bottom: 20px;">
                                <h5 style="font-weight: 600; margin-bottom: 10px;"><i class="fa fa-image"></i> Gambar Marking</h5>
                                <div style="display: flex; flex-wrap: wrap; gap: 15px;">
                                    @foreach($section['images'] as $img)
                                    <div style="border: 1px solid #ddd; padding: 5px; width: 180px; height: 180px; display: flex; align-items: center; justify-content: center;">
                                        @if(!empty($img))
                                        <img src="{{ asset('storage/' . $img) }}" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                                        @else
                                        <span style="color: #999;">Tidak ada gambar</span>
                                        @endif
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                            @endif
                            @if(!empty($section['details']) && count($section['details']) > 0)
                            <table style="width: 100%;">
                                @foreach($section['details'] as $d)
                                <tr>
                                    <td style="width: 35%; padding: 5px; font-weight: 600; vertical-align: top;">{{ $d['label'] ?? '' }}</td>
                                    <td style="width: 5%; padding: 5px;">:</td>
                                    <td style="width: 60%; padding: 5px;">{{ $d['value'] ?? '' }}</td>
                                </tr>
                                @endforeach
                            </table>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
                @endif

                <!-- Additional Notes -->
                @if($guidance->additional_notes && count($guidance->additional_notes) > 0)
                <div style="margin-top: 30px;">
                    <div style="font-size: 16px; font-weight: bold; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #e0e0e0;">
                        <i class="fa fa-sticky-note-o"></i> 4. ADDITIONAL NOTES / KETERANGAN
                    </div>
                    @foreach($guidance->additional_notes as $note)
                    <div class="panel panel-default">
                        <div class="panel-heading"><strong>{{ $note['title'] ?? '' }}</strong></div>
                        <div class="panel-body">
                            @if(!empty($note['points']))
                            <ul>
                                @foreach($note['points'] as $point)
                                <li>{{ $point }}</li>
                                @endforeach
                            </ul>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
                @endif

                <!-- Signatures -->
                @if($guidance->signatures && count($guidance->signatures) > 0)
                <div style="margin-top: 30px;">
                    <div style="font-size: 16px; font-weight: bold; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #e0e0e0;">
                        <i class="fa fa-pencil-square-o"></i> 5. SIGNATURES / TANDA TANGAN
                    </div>
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Peran</th>
                                <th>Nama</th>
                                <th>Jabatan</th>
                                <th>Tanggal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($guidance->signatures as $sig)
                            <tr>
                                <td>{{ $sig['role'] ?? '' }}</td>
                                <td>{{ $sig['name'] ?? '' }}</td>
                                <td>{{ $sig['position'] ?? '' }}</td>
                                <td>{{ $sig['date'] ?? '' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif

                @endif

            </div>
        </div>
    </div>
</div>
@endsection
