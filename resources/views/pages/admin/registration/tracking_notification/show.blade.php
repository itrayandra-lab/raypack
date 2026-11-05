@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-bell"></i> {{ $page }}
                </h3>
                <div style="float:right;margin-top:-24px">
                    @php
                        $catColors = ['LEGAL' => 'info', 'HKI' => 'success', 'ADMIN' => 'warning', 'UJI' => 'primary', 'HALAL' => 'success', 'REG' => 'default'];
                        $catCode = $item->purchaseOrder?->category?->code ?? '-';
                        $catColor = $catColors[$catCode] ?? 'default';
                        $isHki = $catCode === 'HKI';
                    @endphp
                    <span class="label label-{{ $catColor }}" style="font-size:13px;padding:5px 12px">{{ $catCode }}</span>
                </div>
            </div>
            <div class="panel-body">
                @if(!empty($completeness))
                <div class="panel panel-default" style="margin-bottom:20px;">
                    <div class="panel-heading" style="cursor:pointer;display:flex;align-items:center;justify-content:space-between;" data-toggle="collapse" data-target="#completenessAccordion">
                        <h4 class="panel-title" style="margin:0;">
                            <i class="fa fa-check-square-o"></i> Kelengkapan Data {{ $completeness['source_label'] }}
                            <i class="fa fa-chevron-down pull-right" id="completenessArrow"></i>
                        </h4>
                        <span class="label {{ $completeness['complete'] ? 'label-success' : 'label-warning' }}" style="font-size:12px;padding:6px 10px;">
                            {{ $completeness['passed'] }}/{{ $completeness['total'] }} Lengkap
                        </span>
                    </div>
                        <div id="completenessAccordion" class="panel-collapse collapse">
                        <div class="panel-body" style="padding:10px 15px;">
                            <div class="table-responsive">
                                <table class="table table-condensed" style="margin-bottom:0;">
                                    <tbody>
                                        @foreach($completeness['checks'] as $check)
                                        <tr class="{{ $check['ok'] ? '' : 'danger' }}">
                                            <td width="26">
                                                <i class="fa {{ $check['ok'] ? 'fa-check-circle text-success' : 'fa-times-circle text-danger' }}"></i>
                                            </td>
                                            <td width="32%"><strong>{{ $check['label'] }}</strong></td>
                                            <td>
                                                @if(!empty($check['file']))
                                                    @include('pages.admin.registration.tracking_notification.partials.attachment_badge', ['path' => $check['file']])
                                                @else
                                                    {{ $check['value'] }}
                                                @endif
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            @if($completeness['complete'])
                                <div class="alert alert-success" style="margin-top:10px;margin-bottom:0;">
                                    <i class="fa fa-check"></i> Semua data {{ $completeness['source_label'] }} untuk brand ini sudah lengkap.
                                </div>
                            @else
                                <div class="alert alert-warning" style="margin-top:10px;margin-bottom:0;">
                                    <i class="fa fa-exclamation-triangle"></i>
                                    <strong>{{ $completeness['total'] - $completeness['passed'] }} data belum lengkap:</strong>
                                    {{ implode(', ', $completeness['missing']) }}.
                                    @if($completeness['source_url'])
                                        <a href="{{ $completeness['source_url'] }}" target="_blank" class="alert-link">
                                            Buka {{ $completeness['source_label'] }} <i class="fa fa-external-link"></i>
                                        </a>
                                    @elseif($completeness['source_index_url'])
                                        <a href="{{ $completeness['source_index_url'] }}" target="_blank" class="alert-link">
                                            Buka {{ $completeness['source_label'] }} <i class="fa fa-external-link"></i>
                                        </a>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
                @endif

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
                                <td>{{ $item->purchaseOrder && $item->purchaseOrder->po_date ? \Carbon\Carbon::parse($item->purchaseOrder->po_date)->translatedFormat('d M Y') : '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Dibuat Oleh</strong></td>
                                <td>:</td>
                                <td>{{ $item->purchaseOrder && $item->purchaseOrder->creator ? $item->purchaseOrder->creator->name : '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Customer</strong></td>
                                <td>:</td>
                                <td>{{ $item->purchaseOrder && $item->purchaseOrder->customer ? $item->purchaseOrder->customer->full_name : '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Brand</strong></td>
                                <td>:</td>
                                <td>{{ $item->purchaseOrder && $item->purchaseOrder->brand ? $item->purchaseOrder->brand->brand_name : '-' }}</td>
                            </tr>
                            @if($item->purchaseOrder && $item->purchaseOrder->note)
                            <tr>
                                <td><strong>Keterangan</strong></td>
                                <td>:</td>
                                <td>{!! nl2br(e($item->purchaseOrder->note)) !!}</td>
                            </tr>
                            @endif
                        </table>

                        <h4 class="text-primary" style="margin-top: 20px;">{{ $isHki ? 'Informasi Produk' : 'Informasi Formula & Produk' }}</h4>
                        <table class="table table-borderless table-condensed">
                            @if(!$isHki)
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
                            @endif
                            <tr>
                                <td><strong>Nama Produk</strong></td>
                                <td>:</td>
                                <td>
                                    @php
                                        $prodDisplay = '';
                                        if ($item->product) {
                                            $prodDisplay = strtoupper($item->product->brand->brand_name ?? '') . ' ' . ($item->product->name ?? '-');
                                            if ($item->description) {
                                                $prodDisplay = $item->description . ' - ' . $prodDisplay;
                                            }
                                        } elseif ($item->description) {
                                            $prodDisplay = $item->description;
                                        }
                                    @endphp
                                    @if($prodDisplay)
                                        <strong>{{ $prodDisplay }}</strong>
                                        @if($item->product && $item->product->no_bpom)
                                            <br><small class="text-muted">{{ $item->product->no_bpom }}</small>
                                        @endif
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                    @if($item->formula)
                                        <br><small class="text-info"><i class="fa fa-flask"></i> {{ $item->formula->formula_no }}</small>
                                    @endif
                                </td>
                            </tr>
                            @if($isHki)
                            <tr>
                                <td><strong>Merek</strong></td>
                                <td>:</td>
                                <td>
                                    @php
                                        $hkiRecordCheck = collect($completeness['checks'] ?? [])->firstWhere('key', 'hki_record');
                                        $hkiBrandCheck = collect($completeness['checks'] ?? [])->firstWhere('key', 'hki_brand');
                                    @endphp
                                    @if($hkiRecordCheck && $hkiRecordCheck['ok'])
                                        <span class="text-success">
                                            <i class="fa fa-tag"></i> {{ $hkiBrandCheck['value'] ?? '-' }}
                                        </span>
                                    @else
                                        <span class="text-danger">
                                            <i class="fa fa-exclamation-circle"></i> Belum ada data HKI
                                        </span>
                                    @endif
                                </td>
                            </tr>
                            @else
                            <tr>
                                <td><strong>Pengajuan Nama BPOM Marketing</strong></td>
                                <td>:</td>
                                <td>
                                    @if($bpomData)
                                        <span class="text-success">
                                            <i class="fa fa-file-text-o"></i> {{ $bpomData['brand_name'] }} {{ $bpomData['product_name'] }}
                                        </span>
                                    @else
                                        <span class="text-danger">
                                            <i class="fa fa-exclamation-circle"></i> Belum ada data penamaan
                                        </span>
                                    @endif
                                </td>
                            </tr>
                            @endif
                        </table>

                        @if($bpomData)
                        <h4 class="text-primary" style="margin-top: 20px;">Detail Pengajuan Nama BPOM Marketing</h4>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm">
                                <thead style="background-color: #337ab7;">
                                    <tr>
                                        <th style="color:#fff;font-size:13px;">PENAMAAN</th>
                                        <th style="color:#fff;font-size:13px;">NETTO</th>
                                        <th style="color:#fff;font-size:13px;">KEMASAN PRIMER</th>
                                        <th style="color:#fff;font-size:13px;">BENTUK</th>
                                        <th style="color:#fff;font-size:13px;">WARNA</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td><strong>{{ $bpomData['brand_name'] }} {{ $bpomData['product_name'] }}</strong></td>
                                        <td>{{ $bpomData['nettos'] }}</td>
                                        <td>{{ $bpomData['packaging_primer'] }}</td>
                                        <td>{{ $bpomData['product_form'] }}</td>
                                        <td>{{ $bpomData['product_color'] }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        @endif

                        @if($item->formula && $item->formula->specification)
                        @php $spec = $item->formula->specification; @endphp
                        <h4 class="text-primary" style="margin-top: 20px;">Spesifikasi Formula</h4>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm">
                                <thead style="background-color: #337ab7;">
                                    <tr>
                                        <th style="color:#fff;font-size:13px;">Parameter</th>
                                        <th style="color:#fff;font-size:13px;">Standar</th>
                                        <th style="color:#fff;font-size:13px;">Hasil</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td><strong>Warna</strong></td>
                                        <td>-</td>
                                        <td>{{ $spec->color ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Bentuk</strong></td>
                                        <td>-</td>
                                        <td>{{ $spec->form_types ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Bau</strong></td>
                                        <td>-</td>
                                        <td>{{ $spec->odor ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Homogenitas</strong></td>
                                        <td>-</td>
                                        <td>{{ $spec->homogeneity ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>pH</strong></td>
                                        <td>{{ $spec->ph_standard ?? '-' }}</td>
                                        <td>{{ $spec->ph_result ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Viskositas (Rotor)</strong></td>
                                        <td>{{ $spec->viscosity_standard_rotor ?? '-' }}</td>
                                        <td>{{ $spec->viscosity_result_rotor ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Revs (RPM)</strong></td>
                                        <td>{{ $spec->revs_standard ?? '-' }}</td>
                                        <td>{{ $spec->revs_result ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Viskositas Time</strong></td>
                                        <td>{{ $spec->viscosity_time_standard ?? '-' }}</td>
                                        <td>{{ $spec->viscosity_time_result ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Angle</strong></td>
                                        <td>{{ $spec->angle_standard ?? '-' }}</td>
                                        <td>{{ $spec->angle_result ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Range</strong></td>
                                        <td>{{ $spec->range_standard ?? '-' }}</td>
                                        <td>{{ $spec->range_result ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Berat Jenis (Density)</strong></td>
                                        <td>{{ $spec->density_standard ?? '-' }}</td>
                                        <td>{{ $spec->density_result ?? '-' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        @endif
                    </div>

                    <!-- Right Column: Update Form -->
                    <div class="col-md-5">
                        @can('edit tracking notifications')
                        <div class="panel panel-default" style="border: 2px solid #337ab7;">
                            <div class="panel-heading" style="background-color: #337ab7; color: white;">
                                <h4 class="panel-title" style="margin: 0;">
                                    <i class="fa fa-edit"></i> Form Update
                                </h4>
                            </div>
                            <div class="panel-body">
                                @if(!$isHki && !$bpomData)
                                    <div class="alert alert-warning">
                                        <i class="fa fa-exclamation-triangle"></i> <strong>Perhatian:</strong>
                                        Data penamaan BPOM belum tersedia. Anda tetap bisa update status notifikasi.
                                    </div>
                                @endif
                                @if(!$isHki && !empty($completeness) && !$completeness['complete'])
                                    <div class="alert alert-warning">
                                        <i class="fa fa-exclamation-triangle"></i> <strong>Kelengkapan BPOM:</strong>
                                        {{ $completeness['passed'] }}/{{ $completeness['total'] }} terpenuhi.
                                        Lengkapi dulu: {{ implode(', ', $completeness['missing']) }}.
                                    </div>
                                @endif
                                <form id="update-form" enctype="multipart/form-data">
                                    @csrf
                                    
                                    <div class="form-group">
                                        <label>Nama Produk Final BPOM</label>
                                        <input type="text" name="nama_produk_final" id="nama_produk_final" class="form-control" 
                                               value="{{ old('nama_produk_final', $item->product->name ?? $bpomData['product_name'] ?? '') }}" 
                                               placeholder="Nama produk final">
                                    </div>

                                    <div class="form-group">
                                        <label>Pabrik/Manufactured</label>
                                        <select name="manufacture_id" id="manufacture_id" class="form-control">
                                            <option value="">-- Pilih Pabrik/Manufactured (Opsional) --</option>
                                            @foreach($companies as $company)
                                                <option value="{{ $company->id }}" {{ $item->manufacture_id == $company->id ? 'selected' : '' }}>
                                                    {{ $company->code }} - {{ $company->nama }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <small class="text-muted">
                                            @if($manufacture)
                                                <i class="fa fa-info-circle"></i> Saat ini: {{ $manufacture->code }}
                                            @else
                                                <i class="fa fa-exclamation-triangle text-warning"></i> Belum ada data manufaktur
                                            @endif
                                        </small>
                                    </div>

                                    <div class="form-group">
                                        <label>Perusahaan Pemohon Notifikasi</label>
                                        <input type="text" name="notification_applicant_company" id="notification_applicant_company" class="form-control" 
                                               value="{{ $item->notification_applicant_company }}" 
                                               placeholder="Contoh: PT Rajawali Nusantara Indonesia">
                                        <small class="text-muted"><i class="fa fa-info-circle"></i> Nama perusahaan yang mengajukan notifikasi BPOM</small>
                                    </div>

                                    <div class="form-group">
                                        <label>Status Registrasi <span class="text-danger">*</span></label>
                                        <select name="status_notif" id="status_notif" class="form-control" required>
                                            <option value="">-- Pilih Status --</option>
                                            <option value="SUBMITTED_REG" {{ $item->status_notif == 'SUBMITTED_REG' ? 'selected' : '' }}>Proses Registrasi</option>
                                            <option value="APPROVED_REG" {{ $item->status_notif == 'APPROVED_REG' ? 'selected' : '' }}>Diterima</option>
                                            <option value="REJECTED_REG" {{ $item->status_notif == 'REJECTED_REG' ? 'selected' : '' }}>Ditolak</option>
                                            <option value="REFORMULATION_REG" {{ $item->status_notif == 'REFORMULATION_REG' ? 'selected' : '' }}>Reformulasi</option>
                                            <option value="INCINAME_REG" {{ $item->status_notif == 'INCINAME_REG' ? 'selected' : '' }}>Inciname</option>
                                            <option value="PENDING_REG" {{ $item->status_notif == 'PENDING_REG' ? 'selected' : '' }}>Menunggu</option>
                                        </select>
                                    </div>

                                    @if($isHki)
                                    <div class="form-group">
                                        <label>No. HKI</label>
                                        <input type="text" name="hki_number" id="hki_number" class="form-control"
                                               value="{{ $hkiBrand->haki_number ?? '' }}"
                                               placeholder="Contoh: IDM000123456">
                                        <small class="text-muted"><i class="fa fa-info-circle"></i> Nomor HKI brand</small>
                                        @php $hasHkiValidity = $hkiBrand && ($hkiBrand->hki_start_date || $hkiBrand->hki_expired_date || $hkiBrand->hki_attachment); @endphp
                                        <div class="text-right">
                                            <a href="javascript:void(0);" class="btn-advance small text-primary" data-target="#advance-hki">
                                                <i class="fa {{ $hasHkiValidity ? 'fa-minus-circle' : 'fa-plus-circle' }}"></i> Tambah Masa Berlaku &amp; Bukti File
                                            </a>
                                        </div>
                                        <div id="advance-hki" class="panel panel-info advance-box" style="{{ $hasHkiValidity ? '' : 'display:none;' }}">
                                            <div class="panel-heading" style="padding:6px 10px;">
                                                <strong><i class="fa fa-calendar"></i> Masa Berlaku No. HKI</strong>
                                            </div>
                                            <div class="panel-body">
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label>Start Date (dd/mm/yyyy)</label>
                                                            <input type="date" name="hki_start_date" id="hki_start_date" class="form-control" value="{{ $hkiBrand && $hkiBrand->hki_start_date ? $hkiBrand->hki_start_date->format('Y-m-d') : '' }}">
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label>End Date (dd/mm/yyyy)</label>
                                                            <input type="date" name="hki_expired_date" id="hki_expired_date" class="form-control" value="{{ $hkiBrand && $hkiBrand->hki_expired_date ? $hkiBrand->hki_expired_date->format('Y-m-d') : '' }}">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="form-group" style="margin-bottom:0;">
                                                    <label>Attachment/Bukti File</label>
                                                    <input type="file" name="hki_attachment" id="hki_attachment" class="form-control" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                                                    @if($hkiBrand && $hkiBrand->hki_attachment)
                                                        <div style="margin-top:6px;">
                                                            <small class="text-muted"><i class="fa fa-paperclip"></i> File terakhir:</small><br>
                                                            @include('pages.admin.registration.tracking_notification.partials.attachment_badge', ['path' => $hkiBrand->hki_attachment])
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    @endif

                                    <div class="form-group">
                                        <label>No. BPOM</label>
                                        <input type="text" name="na_number" id="na_number" class="form-control" 
                                               value="{{ $item->na_number }}" 
                                               placeholder="Contoh: NA18241702055">
                                        <small class="text-muted"><i class="fa fa-info-circle"></i> Nomor Notifikasi BPOM</small>
                                        @php $hasBpomValidity = $item->product && ($item->product->bpom_start_date || $item->product->bpom_end_date || $item->product->bpom_attachment); @endphp
                                        <div class="text-right">
                                            <a href="javascript:void(0);" class="btn-advance small text-primary" data-target="#advance-na_number">
                                                <i class="fa {{ $hasBpomValidity ? 'fa-minus-circle' : 'fa-plus-circle' }}"></i> Tambah Masa Berlaku &amp; Bukti File
                                            </a>
                                        </div>
                                        <div id="advance-na_number" class="panel panel-info advance-box" style="{{ $hasBpomValidity ? '' : 'display:none;' }}">
                                            <div class="panel-heading" style="padding:6px 10px;">
                                                <strong><i class="fa fa-calendar"></i> Masa Berlaku No. BPOM</strong>
                                            </div>
                                            <div class="panel-body">
                                                <div class="row">
                                                    <div class="col-md-6">
<div class="form-group">
                                                            <label>Start Date (dd/mm/yyyy)</label>
                                                            <input type="date" name="na_number_start_date" id="na_number_start_date" class="form-control" value="{{ $item->product && $item->product->bpom_start_date ? $item->product->bpom_start_date->format('Y-m-d') : '' }}">
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label>End Date (dd/mm/yyyy)</label>
                                                            <input type="date" name="na_number_end_date" id="na_number_end_date" class="form-control" value="{{ $item->product && $item->product->bpom_end_date ? $item->product->bpom_end_date->format('Y-m-d') : '' }}">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="form-group" style="margin-bottom:0;">
                                                    <label>Attachment/Bukti File</label>
                                                    <input type="file" name="na_number_attachment" id="na_number_attachment" class="form-control">
                                                    @if($item->product && $item->product->bpom_attachment)
                                                        <div style="margin-top:6px;">
                                                            <small class="text-muted"><i class="fa fa-paperclip"></i> File terakhir:</small><br>
                                                            @include('pages.admin.registration.tracking_notification.partials.attachment_badge', ['path' => $item->product->bpom_attachment])
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label>No. Halal</label>
                                        <input type="text" name="no_halal" id="no_halal" class="form-control" 
                                               value="{{ $item->no_halal }}" 
                                               placeholder="Contoh: 00150123456789">
                                        <small class="text-muted"><i class="fa fa-info-circle"></i> Nomor Sertifikat Halal</small>
                                        @php $hasHalalValidity = $item->product && ($item->product->halal_start_date || $item->product->halal_end_date || $item->product->halal_attachment); @endphp
                                        <div class="text-right">
                                            <a href="javascript:void(0);" class="btn-advance small text-primary" data-target="#advance-no_halal">
                                                <i class="fa {{ $hasHalalValidity ? 'fa-minus-circle' : 'fa-plus-circle' }}"></i> Tambah Masa Berlaku &amp; Bukti File
                                            </a>
                                        </div>
                                        <div id="advance-no_halal" class="panel panel-info advance-box" style="{{ $hasHalalValidity ? '' : 'display:none;' }}">
                                            <div class="panel-heading" style="padding:6px 10px;">
                                                <strong><i class="fa fa-calendar"></i> Masa Berlaku No. Halal</strong>
                                            </div>
                                            <div class="panel-body">
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label>Start Date (dd/mm/yyyy)</label>
                                                            <input type="date" name="no_halal_start_date" id="no_halal_start_date" class="form-control" value="{{ $item->product && $item->product->halal_start_date ? $item->product->halal_start_date->format('Y-m-d') : '' }}">
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label>End Date (dd/mm/yyyy)</label>
                                                            <input type="date" name="no_halal_end_date" id="no_halal_end_date" class="form-control" value="{{ $item->product && $item->product->halal_end_date ? $item->product->halal_end_date->format('Y-m-d') : '' }}">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="form-group" style="margin-bottom:0;">
                                                    <label>Attachment/Bukti File</label>
                                                    <input type="file" name="no_halal_attachment" id="no_halal_attachment" class="form-control">
                                                    @if($item->product && $item->product->halal_attachment)
                                                        <div style="margin-top:6px;">
                                                            <small class="text-muted"><i class="fa fa-paperclip"></i> File terakhir:</small><br>
                                                            @include('pages.admin.registration.tracking_notification.partials.attachment_badge', ['path' => $item->product->halal_attachment])
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label>No. Kemenkes</label>
                                        <input type="text" name="no_kemenkes" id="no_kemenkes" class="form-control" 
                                               value="{{ $item->no_kemenkes }}" 
                                               placeholder="Contoh: PKD12345678901234">
                                        <small class="text-muted"><i class="fa fa-info-circle"></i> Nomor Izin Edar Kemenkes</small>
                                        @php $hasKemenkesValidity = $item->product && ($item->product->kemenkes_start_date || $item->product->kemenkes_end_date || $item->product->kemenkes_attachment); @endphp
                                        <div class="text-right">
                                            <a href="javascript:void(0);" class="btn-advance small text-primary" data-target="#advance-no_kemenkes">
                                                <i class="fa {{ $hasKemenkesValidity ? 'fa-minus-circle' : 'fa-plus-circle' }}"></i> Tambah Masa Berlaku &amp; Bukti File
                                            </a>
                                        </div>
                                        <div id="advance-no_kemenkes" class="panel panel-info advance-box" style="{{ $hasKemenkesValidity ? '' : 'display:none;' }}">
                                            <div class="panel-heading" style="padding:6px 10px;">
                                                <strong><i class="fa fa-calendar"></i> Masa Berlaku No. Kemenkes</strong>
                                            </div>
                                            <div class="panel-body">
                                                <div class="row">
                                                    <div class="col-md-6">
<div class="form-group">
                                                            <label>Start Date (dd/mm/yyyy)</label>
                                                            <input type="date" name="no_kemenkes_start_date" id="no_kemenkes_start_date" class="form-control" value="{{ $item->product && $item->product->kemenkes_start_date ? $item->product->kemenkes_start_date->format('Y-m-d') : '' }}">
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label>End Date (dd/mm/yyyy)</label>
                                                            <input type="date" name="no_kemenkes_end_date" id="no_kemenkes_end_date" class="form-control" value="{{ $item->product && $item->product->kemenkes_end_date ? $item->product->kemenkes_end_date->format('Y-m-d') : '' }}">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="form-group" style="margin-bottom:0;">
                                                    <label>Attachment/Bukti File</label>
                                                    <input type="file" name="no_kemenkes_attachment" id="no_kemenkes_attachment" class="form-control">
                                                    @if($item->product && $item->product->kemenkes_attachment)
                                                        <div style="margin-top:6px;">
                                                            <small class="text-muted"><i class="fa fa-paperclip"></i> File terakhir:</small><br>
                                                            @include('pages.admin.registration.tracking_notification.partials.attachment_badge', ['path' => $item->product->kemenkes_attachment])
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row" style="display:none">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Status Pembayaran</label>
                                                <select name="status_pembayaran" id="status_pembayaran" class="form-control">
                                                    <option value="">-- Pilih --</option>
                                                    <option value="sudah" {{ $item->status_pembayaran == 'sudah' ? 'selected' : '' }}>Sudah</option>
                                                    <option value="belum" {{ $item->status_pembayaran == 'belum' ? 'selected' : '' }}>Belum</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Status Harga</label>
                                                <select name="status_harga" id="status_harga" class="form-control">
                                                    <option value="">-- Pilih --</option>
                                                    <option value="acc" {{ $item->status_harga == 'acc' ? 'selected' : '' }}>ACC</option>
                                                    <option value="belum" {{ $item->status_harga == 'belum' ? 'selected' : '' }}>Belum</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label>Keterangan</label>
                                        <textarea name="notes" id="notes" class="form-control" rows="3" 
                                                  placeholder="Catatan atau keterangan tambahan...">{{ $item->notes }}</textarea>
                                    </div>

                                    <div class="form-group" style="margin-top: 20px;">
                                        <button type="submit" class="btn btn-primary btn-block">
                                            <i class="fa fa-save"></i> Simpan Update
                                        </button>
                                    </div>
                                </form>

                                <div class="alert alert-info" style="margin-top: 15px; margin-bottom: 0;">
                                    <small>
                                        <i class="fa fa-lightbulb-o"></i> <strong>Info:</strong><br>
                                        - Jika produk belum ada, akan dibuat otomatis<br>
                                        - Status produk akan diubah menjadi "Selesai BPOM"
                                    </small>
                                </div>
                            </div>
                        </div>
                        @endcan
                    </div>
                </div>

                <div class="form-group" style="margin-top: 20px;">
                    <a href="{{ route('registration.tracking-notification.index') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali ke List
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('styles')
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
.btn-advance {
    cursor: pointer;
    font-weight: normal;
    text-decoration: none;
}
.btn-advance:hover {
    text-decoration: underline;
}
.advance-box {
    margin-top: 10px;
    margin-bottom: 10px;
}
.advance-box .panel-body {
    padding: 10px;
    background-color: #f4f8fd;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    $('.btn-advance').on('click', function() {
        var target = $($(this).data('target'));
        target.slideToggle();
        var icon = $(this).find('i');
        icon.toggleClass('fa-plus-circle fa-minus-circle');
    });

    $('#update-form').on('submit', function(e) {
        e.preventDefault();
        
        var manufactureId = $('#manufacture_id').val();
        var notificationApplicantCompany = $('#notification_applicant_company').val();
        var statusNotif = $('#status_notif').val();
        var naNumber = $('#na_number').val();
        var noHalal = $('#no_halal').val();
        var noKemenkes = $('#no_kemenkes').val();
        var statusPembayaran = $('#status_pembayaran').val();
        var statusHarga = $('#status_harga').val();
        var notes = $('#notes').val();
        
        if (!statusNotif) {
            Swal.fire({
                icon: 'warning',
                title: 'Peringatan',
                text: 'Silakan pilih Status Registrasi terlebih dahulu'
            });
            return;
        }
        
        Swal.fire({
            title: 'Konfirmasi',
            text: 'Apakah Anda yakin ingin menyimpan update ini?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya, Simpan!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                // Show loading
                Swal.fire({
                    title: 'Menyimpan...',
                    text: 'Mohon tunggu',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                
$.ajax({
                    url: '{{ route("registration.tracking-notification.update-detail", $item->id) }}',
                    method: 'POST',
                    data: new FormData($('#update-form')[0]),
                    processData: false,
                    contentType: false,
                    beforeSend: function(xhr) {
                        xhr.setRequestHeader('X-CSRF-TOKEN', '{{ csrf_token() }}');
                    },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil',
                                html: response.message,
                                timer: 3000,
                                showConfirmButton: true
                            }).then(() => {
                                location.reload();
                            });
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
                            const errors = xhr.responseJSON.errors;
                            errorMessage = Object.values(errors).flat().join('<br>');
                        } else if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        }
                        
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            html: errorMessage
                        });
                    }
                });
            }
        });
    });
});

// Toggle panah accordion kelengkapan data
$('#completenessAccordion').on('show.bs.collapse', function () {
    $('#completenessArrow').removeClass('fa-chevron-down').addClass('fa-chevron-up');
}).on('hide.bs.collapse', function () {
    $('#completenessArrow').removeClass('fa-chevron-up').addClass('fa-chevron-down');
});
</script>
@endpush

