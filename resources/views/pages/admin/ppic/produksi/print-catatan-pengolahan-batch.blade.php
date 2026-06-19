<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catatan Pengolahan Batch</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            background-color: #525659;
            padding: 20px;
        }

        .page-wrap {
            background: white;
            width: 210mm;
            margin: 0 auto 20px auto;
            padding: 15mm 20mm;
            box-shadow: 0 0 10px rgba(0,0,0,0.5);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        th, td {
            border: 1px solid black;
            padding: 4px;
            text-align: left;
            vertical-align: top;
        }

        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .text-bold { font-weight: bold; }
        .valign-middle { vertical-align: middle; }
        .bg-red { background-color: red; color: black; }

        .header-table { margin-bottom: 20px; }
        .header-table th, .header-table td { padding: 3px; font-size: 11px; }
        .logo-container {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100%;
            min-height: 50px;
        }
        .doc-title { font-size: 14px; font-weight: bold; margin-bottom: 2px; }
        .signature-box {
            height: 50px;
            position: relative;
            text-align: center;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            padding-bottom: 2px;
        }
        .signature-img {
            position: absolute;
            top: 5px; left: 50%;
            transform: translateX(-50%);
            max-height: 35px;
            opacity: 0.5;
        }

        .data-table th { text-align: center; vertical-align: middle; background-color: white; }
        .data-table td.center { text-align: center; vertical-align: middle; }

        .section-title { font-weight: bold; font-size: 12px; margin-bottom: 5px; margin-top: 15px; }

        ul.no-bullet { list-style-type: none; padding-left: 20px; line-height: 1.8; }

        @media print {
            body { background: white; padding: 0; margin: 0; }
            @page { size: A4; margin: 0; }
            .page-wrap {
                width: auto; margin: 0; padding: 0; box-shadow: none;
                padding-top: 0; margin-top: 0;
            }
            .bg-red {
                background-color: red !important;
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }
            .header-wrap {
                position: fixed;
                top: 0; left: 0; right: 0;
                z-index: 1000;
                background: white;
                padding: 10mm 20mm 0 20mm;
            }
            .content-wrap {
                margin-top: 130mm;
                padding: 0 20mm;
            }
        }
    </style>
@php
    $kop = $kop ?? null;
    $kopNumber = $kop->number ?? 'Lamp.PD.144.1.R3';
    $kopEffectiveDate = $kop ? \Carbon\Carbon::parse($kop->effective_date)->locale('id')->isoFormat('D MMMM YYYY') : '10 Oktober 2024';
    $kopPreparedBy = $kop->preparedBy?->name ?? '-';
    $kopReviewedBy = $kop->reviewedBy?->name ?? '-';
    $kopApprovedBy = $kop->approvedBy?->name ?? '-';
    $kopReplacesNumber = $kop->replaces->number ?? 'Lamp.PD.144.1.R2';
    $kopPreparedAt = $kop ? \Carbon\Carbon::parse($kop->prepared_at)->locale('id')->isoFormat('D MMMM YYYY') : '10 Oktober 2024';
    $kopReviewedAt = $kop ? \Carbon\Carbon::parse($kop->reviewed_at)->locale('id')->isoFormat('D MMMM YYYY') : '10 Oktober 2024';
    $kopApprovedAt = $kop ? \Carbon\Carbon::parse($kop->approved_at)->locale('id')->isoFormat('D MMMM YYYY') : '10 Oktober 2024';
    $preparedBySignature = $preparedBySignature ?? null;
    $reviewedBySignature = $reviewedBySignature ?? null;
    $approvedBySignature = $approvedBySignature ?? null;

    $item = $item ?? null;
    $productName = $item?->production?->product?->name ?? 'Inerme Beaute Sunscreen Brightly Daily Uv Defense';
    $brandName = $item?->production?->product?->brand?->brand_name ?? '';
    $displayProductName = $brandName ? "{$brandName} {$productName}" : $productName;
    $batchNo = $item?->batch_no ?? '0626 046';
    $batchSize = $item ? $item->qty . ' ' . ($item->uom->symbol ?? 'gr') : '150000 gr';
    $formType = $item?->production?->formula?->specification?->form_types ?? 'krim';
    $packaging = $item?->production?->formula?->specification?->packagingType?->package_name ?? 'pot 10 gr';
    $productionDate = $item?->production_date ? \Carbon\Carbon::parse($item->production_date)->locale('id')->isoFormat('D MMMM YYYY') : '';
    $formulaNo = $item?->production?->formula?->formula_no ?? '';
    $productCodePrefix = $productName ? strtolower(substr(explode(' ', trim($productName))[0], 0, 3)) : 'ine';
    $formulaSeq = $formulaNo ? explode('/', $formulaNo)[1] ?? '' : '0715';
    $productSku = $productCodePrefix . $formulaSeq;
    $formulaDetails = $item?->production?->formula?->details ?? collect();
    $spec = $item?->production?->formula?->specification;
    $checkDetails = $item?->production?->check?->details ?? collect();
    $uomSymbol = $item?->uom?->symbol ?? 'gr';
@endphp
</head>
<body>

<div class="page-wrap">

    <div class="header-wrap">
    <table class="header-table">
        <tr>
            <td rowspan="3" style="width: 25%;" class="text-center valign-middle">
                <div class="logo-container">
                    <img src="{{ asset('assets/logo.png') }}" alt="Logo" style="max-width: 80px; max-height: 70px;">
                </div>
            </td>
            <td colspan="2" rowspan="2" style="width: 50%;" class="text-center valign-middle">
                <div class="doc-title">LAMPIRAN</div>
                <div>Catatan Pengolahan Batch</div>
            </td>
            <td style="width: 25%;">
                <div class="text-bold">Lampiran</div>
            </td>
        </tr>
        <tr>
            <td>
                <div class="text-bold">Nomor:</div>
                {{ $kopNumber }}
            </td>
        </tr>
        <tr>
            <td class="bg-red text-center text-bold valign-middle">Departemen</td>
            <td class="bg-red text-center text-bold valign-middle">Produksi</td>
            <td class="text-center">
                <div class="text-bold">Tanggal Berlaku</div>
                {{ $kopEffectiveDate }}
            </td>
        </tr>
        <tr>
            <td class="text-bold text-center">Disusun Oleh</td>
            <td class="text-bold text-center">Diperiksa Oleh</td>
            <td class="text-bold text-center">Disetujui Oleh</td>
            <td class="text-bold text-center">Mengganti Nomor</td>
        </tr>
        <tr>
            <td>
                <div class="signature-box">
                    @if($preparedBySignature)
                    <img src="{{ $preparedBySignature }}" class="signature-img" alt="Signature">
                    @endif
                    <div class="text-bold" style="font-size: 9px;">{{ $kopPreparedBy }}</div>
                </div>
            </td>
            <td>
                <div class="signature-box">
                    @if($reviewedBySignature)
                    <img src="{{ $reviewedBySignature }}" class="signature-img" alt="Signature">
                    @endif
                    <div class="text-bold" style="font-size: 9px;">{{ $kopReviewedBy }}</div>
                </div>
            </td>
            <td>
                <div class="signature-box">
                    @if($approvedBySignature)
                    <img src="{{ $approvedBySignature }}" class="signature-img" alt="Signature">
                    @endif
                    <div class="text-bold" style="font-size: 9px;">{{ $kopApprovedBy }}</div>
                </div>
            </td>
            <td class="text-center valign-middle">{{ $kopReplacesNumber }}</td>
        </tr>
        <tr>
            <td class="text-bold text-center">Tanggal</td>
            <td class="text-bold text-center">Tanggal</td>
            <td class="text-bold text-center">Tanggal</td>
            <td class="text-bold text-center">Tanggal</td>
        </tr>
        <tr>
            <td class="text-center">{{ $kopEffectiveDate }}</td>
            <td class="text-center">{{ $kopEffectiveDate }}</td>
            <td class="text-center">{{ $kopEffectiveDate }}</td>
            <td class="text-center">{{ $kopEffectiveDate }}</td>
        </tr>
    </table>
    </div>

    <div class="content-wrap">

    <table class="data-table">
        <tr>
            <th style="width: 10%;">Kode Produk</th>
            <th style="width: 25%;">Nama produk</th>
            <th style="width: 10%;">No.<br>Batch</th>
            <th style="width: 12%;">Besar Batch</th>
            <th style="width: 8%;">Bentuk<br>sediaan</th>
            <th style="width: 10%;">Kemasan</th>
            <th colspan="2" style="width: 25%;">Tgl pengolahan</th>
        </tr>
        <tr>
            <td class="center">{{ $productSku }}</td>
            <td class="center">{{ $displayProductName }}</td>
            <td class="center">{{ $batchNo }}</td>
            <td class="center">{{ $batchSize }}</td>
            <td class="center">{{ $formType }}</td>
            <td class="center">{{ $packaging }}</td>
            <td><span class="text-bold">Mulai:</span> <br><br> </td>
            <td><span class="text-bold">Selesai:</span> <br> <br></td>
        </tr>
    </table>

    <div class="section-title">1. &nbsp; Komposisi</div>
    <table class="data-table">
        <tr>
            <th style="width: 5%;">No.</th>
            <th style="width: 5%;">Fase</th>
            <th style="width: 70%;">Nama Bahan Baku</th>
            <th style="width: 20%;">Persentase</th>
        </tr>
        @forelse($formulaDetails as $fd)
        <tr><td class="center">{{ $loop->iteration }}</td><td class="center">{{ $fd->phase }}</td><td>{{ $fd->ingredientMaster->name ?? $fd->ingredient_master_id }}</td><td class="center">{{ $fd->percentage }}</td></tr>
        @empty
        @endforelse
    </table>

    <div class="section-title">2. &nbsp; Spesifikasi</div>
    <table class="data-table" style="width: 70%;">
        <tr><td style="width: 40%;">Bentuk</td><td>{{ $spec->form_types ?? 'krim' }}</td></tr>
        <tr><td>Warna</td><td>{{ $spec->color ?? 'putih' }}</td></tr>
        <tr><td>Homogenitas</td><td>{{ $spec->homogeneity ?? 'homogen' }}</td></tr>
        <tr><td>Viscosity</td><td>{{ $spec->viscosity_standard_rotor ?? '130000-230000' }} {{ $spec->revs_standard ? '@ ' . $spec->revs_standard . ' RPM' : '' }}</td></tr>
        <tr><td>Waktu Viscosity</td><td>{{ $spec->viscosity_time_standard ?? '' }}</td></tr>
        <tr><td>pH</td><td>{{ $spec->ph_standard ?? '6-7' }}</td></tr>
        <tr><td>Berat jenis (g/mL)</td><td>{{ $spec->density_standard ?? '' }}</td></tr>
        <tr><td>Rotor visco/rpm</td><td class="center">{{ $spec->viscosity_standard_rotor ? $spec->viscosity_standard_rotor . ', ' . $spec->revs_standard . ' rpm' : 'R4, 1,5 rpm' }}</td></tr>
        <tr><td>Torq/Angle</td><td class="center">{{ $spec->angle_standard ? '> ' . $spec->angle_standard . '%' : '>10%' }}</td></tr>
        <tr><td>Bau</td><td class="center">{{ $spec->odor ?? 'khas bb' }}</td></tr>
    </table>

    <div class="section-title">3. &nbsp; Peralatan</div>
    <ul class="no-bullet">
        <li>1. Wadah Stainless</li>
        <li>2. Spatula</li>
        <li>3. Mesin Homogenizer</li>
    </ul>

    <div class="section-title" style="margin-top: 30px;">4. &nbsp; Penimbangan</div>
    <table class="data-table">
        <tr>
            <th style="width: 5%;">No.</th>
            <th style="width: 5%;">Fase</th>
            <th style="width: 30%;">Nama Bahan Baku</th>
            <th style="width: 15%;">No. Batch</th>
            <th style="width: 15%;">Jumlah<br>Dibutuhkan</th>
            <th style="width: 15%;">Jumlah<br>Ditimbang</th>
            <th style="width: 7%;">Paraf<br>Operator</th>
            <th style="width: 8%;">Paraf QC</th>
        </tr>
        <tr>
            <td style="width: 5%;"></td>
            <td style="width: 5%;"></td>
            <td style="width: 30%;"></td>
            <td style="width: 15%;"></td>
            <td style="width: 15%; font-weight:bold;" class="center">({{ $uomSymbol }})</td>
            <td style="width: 15%;"></td>
            <td style="width: 7%;"></td>
            <td style="width: 8%;"></td>
        </tr>
        @forelse($checkDetails as $cd)
        <tr><td class="center">{{ $loop->iteration }}</td><td class="center">{{ $cd->formulaDetail?->phase ?? '-' }}</td><td>{{ $cd->ingredientMaster?->name ?? '-' }}</td><td>{{ $cd->stockReserve?->stock?->batch_number ?? '' }}</td><td class="center">{{ number_format($cd->qty_kebutuhan, 2, ',', '.') }}</td><td></td><td></td><td></td></tr>
        @empty
        @endforelse
    </table>

    <div class="section-title">5. &nbsp; Prosedur Pengolahan</div>
    <table class="data-table">
        <tr>
            <th style="width: 5%;">No.</th>
            <th style="width: 55%;">Prosedur Pengolahan</th>
            <th style="width: 15%;">Hasil</th>
            <th style="width: 12%;">Paraf<br>Operator</th>
            <th style="width: 13%;">Paraf QC</th>
        </tr>
        <tr>
            <td class="center">#N/A</td>
            <td></td>
            <td>T =<br>t =<br>v =</td>
            <td></td>
            <td></td>
        </tr>
        <tr><td></td><td></td><td>T =<br>t =<br>v =</td><td></td><td></td></tr>
        <tr><td></td><td></td><td>T =<br>t =<br>v =</td><td></td><td></td></tr>
        <tr><td></td><td></td><td>T =<br>t =<br>v =</td><td></td><td></td></tr>
        <tr><td></td><td></td><td>T =<br>t =<br>v =</td><td></td><td></td></tr>
        <tr><td></td><td></td><td>T =<br>t =<br>v =</td><td></td><td></td></tr>
        <tr><td></td><td></td><td>T =<br>t =</td><td></td><td></td></tr>
    </table>

    <table class="data-table">
        <tr>
            <td style="width: 5%;"></td>
            <td style="width: 55%;"></td>
            <td style="width: 15%;">v =</td>
            <td style="width: 12%;"></td>
            <td style="width: 13%;"></td>
        </tr>
        <tr><td></td><td></td><td>T =<br>t =<br>v =</td><td></td><td></td></tr>
        <tr><td></td><td></td><td>T =<br>t =<br>v =</td><td></td><td></td></tr>
        <tr><td></td><td></td><td>T =<br>t =<br>v =</td><td></td><td></td></tr>
    </table>

    <div class="section-title">6. &nbsp; Pelulusan dan Pengawasan Mutu</div>
    <table class="data-table">
        <tr>
            <th style="width: 10%;">No.</th>
            <th style="width: 30%;">Pengecekan</th>
            <th style="width: 25%;">Standar</th>
            <th style="width: 20%;">Hasil</th>
            <th style="width: 15%;">Ket</th>
        </tr>
        <tr><td class="center">1</td><td>Bentuk</td><td>krim</td><td></td><td></td></tr>
        <tr><td class="center">2</td><td>Warna</td><td>putih</td><td></td><td></td></tr>
        <tr><td class="center">3</td><td>Homogenitas</td><td>homogen</td><td></td><td></td></tr>
        <tr><td class="center">4</td><td>Viscosity</td><td>130000-230000<br>mPa.s</td><td></td><td></td></tr>
        <tr><td class="center">5</td><td>Waktu Viscosity</td><td></td><td></td><td></td></tr>
        <tr><td class="center">6</td><td>pH</td><td>6-7</td><td></td><td></td></tr>
        <tr><td class="center">7</td><td>Berat jenis (g/mL)</td><td></td><td></td><td></td></tr>
        <tr><td class="center">8</td><td>Rotor visco/rpm</td><td>R4, 1,5 rpm</td><td></td><td></td></tr>
        <tr><td class="center">9</td><td>Torq/Angle</td><td>&gt;10%</td><td></td><td></td></tr>
        <tr><td class="center">10</td><td>Bau</td><td>khas bb</td><td></td><td></td></tr>
    </table>

    <div class="section-title">7. &nbsp; Rekonsiliasi</div>
    <table class="data-table" style="margin-bottom: 5px;">
        <tr>
            <th colspan="2" style="width: 50%;">Rekonsiliasi Hasil</th>
            <th style="width: 25%;">Hasil</th>
            <th style="width: 25%;">Ket</th>
        </tr>
        <tr>
            <td style="width: 20%;">Hasil teoritis :</td>
            <td class="center" style="width: 30%;">{{ $batchSize }}</td>
            <td rowspan="3"></td>
            <td rowspan="3"></td>
        </tr>
        <tr>
            <td>Hasil nyata :</td>
            <td class="center">{{ $uomSymbol }}</td>
        </tr>
        <tr>
            <td>Batas Hasil :</td>
            <td class="center">100-90%</td>
        </tr>
    </table>
    <table style="border: none; margin-bottom: 0;">
        <tr>
            <td style="width: 50%; border: none;"></td>
            <td style="width: 25%; border: none; font-weight: bold;">Ka. Quality Control<br>Tanggal :</td>
            <td style="width: 25%; border: none; font-weight: bold;">Ka. Bagian Produksi<br>Tanggal :</td>
        </tr>
    </table>

    <table class="data-table" style="margin-top: 20px;">
        <tr>
            <td style="width: 50%; padding: 10px;">Bila hasil nyata di luar batas hasil tersebut diatas,<br>lakukan "Penyelidikan terhadap Kegagalan"</td>
            <td style="width: 25%;"></td>
            <td style="width: 25%;"></td>
        </tr>
    </table>
    </div>

</div>

</body>
</html>
