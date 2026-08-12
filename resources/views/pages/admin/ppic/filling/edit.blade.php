@extends('layouts.admin.app')
@section('title', $page)
@section('content')
@php
    $prod = $item->production;
    $mixing = $item->mixing;
    $uomSymbol = $prod?->uom?->symbol ?? 'gr';
    $nettoLabel = $prod?->netto ?? 0;

    $statusLabels = [
        'draft'    => ['label' => 'Draft',   'class' => 'label-default'],
        'proses'   => ['label' => 'Diproses','class' => 'label-success'],
        'pending'  => ['label' => 'Ditunda', 'class' => 'label-warning'],
        'revisi'   => ['label' => 'Revisi',  'class' => 'label-warning'],
        'selesai'  => ['label' => 'Selesai', 'class' => 'label-success'],
    ];
    $sl = $statusLabels[$filling->status] ?? $statusLabels['draft'];
    $canEdit = auth()->user()->can('ppic.produksi.update');

    $stepNames = ['', 'Setup Produksi Filling', 'Proses Filling', 'Laporan Produksi'];

    $avgFill = $filling->samples->count() ? $filling->samples->avg('netto_aktual') : null;

    $checklistItems = [
        'line_clearance' => 'Lakukan "Line Clearance" sebelum memulai pengisian',
        'cek_bahan_pengemas' => 'Periksa kondisi bahan pengemas',
        'cek_peralatan_kemas' => 'Periksa kesiapan peralatan kemas',
        'cek_produk_ruahan' => 'Periksa kesiapan produk ruahan',
        'isi_dan_timbang' => 'Mengisi dengan mesin filling/alat filling dan ditimbang',
    ];

    $postFillingChecklist = [
        'tutup_kemasan' => 'Menutup Pot/botol/tube/kemasan lain yang sudah diisi dengan tutup.',
        'hitung_jumlah_produk' => 'Hitung Jumlah produk yang diperoleh',
        'hitung_bahan_pengemas_pakai' => 'Hitung Jumlah bahan pengemas primer yang dipakai',
        'hitung_bahan_pengemas_rusak' => 'Hitung Jumlah bahan pengemas primer yang rusak',
        'berat_rata_rata' => 'Hitung Berat rata-rata produk jadi (keseragaman bobot)',
        'hitung_produk_ruahan_sisa' => 'Hitung Produk ruahan yang tersisa',
        'kembalikan_sisa_bahan_pengemas' => 'Kembalikan sisa bahan pengemas primer yang belum terpakai ke gudang bahan pengemas dengan menggunakan surat pengembalian barang',
    ];

    $totalHandoverQty = $filling->handovers->sum('qty');
    $totalHandoverBox = $filling->metode_transfer === 'box' ? $filling->handovers->count() : 0;
    $totalDiterima = $filling->handovers->where('status', 'diterima')->sum('qty');

    $ruahanDigunakan = ($filling->netto_target ?? 0) * $totalHandoverQty;
    $totalLosses = max(0, ($filling->berat_ruahan ?? 0) - $ruahanDigunakan - ($filling->sisa_ruahan ?? 0) - ($filling->reject_ruahan ?? 0));

    $nextBoxNumber = null;
    if ($filling->metode_transfer === 'box') {
        $maxBoxNo = $filling->handovers->pluck('box_no')->filter()->map(function ($no) {
            preg_match('/\d+$/', $no, $m);
            return (int) ($m[0] ?? 0);
        })->max() ?? 0;
        $nextBoxNumber = 'B-' . str_pad($maxBoxNo + 1, 3, '0', STR_PAD_LEFT);
    }
@endphp

<div class="row">
    <div class="col-md-12">
        {{-- Header --}}
        <div class="panel panel-{{ $filling->status === 'selesai' ? 'success' : 'warning' }}">
            <div class="panel-body" style="padding:15px 20px;">
                <div class="row">
                    <div class="col-md-8">
                        <div style="font-size:15px;font-weight:600;color:#333;margin-bottom:2px;">
                            {{ $prod?->product?->brand?->brand_name ?? '' }} {{ $prod?->product?->name ?? '-' }} {{ $fmt($nettoLabel) }}{{ $uomSymbol }}
                        </div>
                        <div style="font-size:13px;color:#555;margin-bottom:6px;">
                            <strong>{{ $item->batch_no ?? '-' }}</strong>
                        </div>
                        <div style="font-size:12px;color:#888;">
                            Ruahan: <strong>{{ $fmt($filling->berat_ruahan ?? 0) }} gr</strong>
                            &middot; Netto Pengisian: <strong>{{ $filling->netto_target ? $fmt($filling->netto_target) . ' ' . $uomSymbol : $fmt($nettoLabel) . ' ' . $uomSymbol }}</strong>
                            &middot; Transfer: <strong>{{ strtoupper($filling->metode_transfer ?? '-') }}</strong>
                            &middot; Mesin: <strong>{{ $filling->mesin_filling ?? '-' }}</strong>
                        </div>
                    </div>
                    <div class="col-md-4 text-right" style="display:flex;align-items:center;justify-content:flex-end;gap:8px;flex-wrap:wrap;">
                        @if($canEdit && $filling->status === 'proses')
                            <button type="button" class="btn btn-warning btn-sm" data-toggle="modal" data-target="#modalTunda"><i class="fa fa-pause"></i> Tunda</button>
                            @if($filling->step == 2)
                            <form method="POST" action="{{ route('ppic.filling.advance-step', $item->id) }}" style="display:inline;" class="form-redirect-index">
                                @csrf
                                <input type="hidden" name="step" value="3">
                                <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-flag"></i> Selesai</button>
                            </form>
                            @endif
                        @elseif($canEdit && $filling->status === 'pending')
                            <form method="POST" action="{{ route('ppic.filling.lanjut-proses', $item->id) }}" style="display:inline;">
                                @csrf
                                <button type="submit" class="btn btn-success btn-sm"><i class="fa fa-play"></i> Lanjutkan Proses</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Modal Konfirmasi Tunda --}}
        <div class="modal fade" id="modalTunda" tabindex="-1">
            <div class="modal-dialog modal-sm">
                <div class="modal-content">
                    <form method="POST" action="{{ route('ppic.filling.pending', $item->id) }}" id="formTunda">
                        @csrf
                        <div class="modal-header">
                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                            <h4 class="modal-title">Tunda Proses Filling</h4>
                        </div>
                        <div class="modal-body">
                            <p>Apakah Anda yakin ingin menunda proses filling?</p>
                            <div class="form-group" style="margin-bottom:0;">
                                <label>Alasan Penundaan</label>
                                <textarea name="note" class="form-control" rows="3" placeholder="Tuliskan alasan penundaan..." required></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-warning"><i class="fa fa-pause"></i> Tunda</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- WIZARD STEP NAVIGATION --}}
        @if($canEdit && in_array($filling->status, ['proses', 'pending', 'revisi', 'selesai']))
        <div style="margin-bottom:15px;">
            <div class="row">
                <div class="col-md-8">
                    <div style="display:flex;align-items:center;gap:0;">
                        @php $steps = [1 => 'Setup', 2 => 'Proses', 3 => 'Laporan']; @endphp
                        @foreach($steps as $s => $label)
                            @if($s > 1)
                            <div style="flex:1;height:2px;background:{{ $s <= $filling->step ? '#5cb85c' : '#ddd' }};margin:0 5px;"></div>
                            @endif
                            <a href="{{ route('ppic.filling.process', $item->id) }}?step={{ $s }}" 
                               style="display:flex;align-items:center;gap:6px;padding:6px 14px;border-radius:4px;text-decoration:none;white-space:nowrap;
                                      background:{{ $s == $filling->step ? '#5cb85c' : ($s < $filling->step ? '#dff0d8' : '#f5f5f5') }};
                                      color:{{ $s == $filling->step ? '#fff' : '#333' }};font-size:13px;font-weight:{{ $s == $filling->step ? 'bold' : 'normal' }};">
                                @if($s < $filling->step)
                                    <span style="color:#5cb85c;">&#10003;</span>
                                @elseif($s == $filling->step)
                                    <span style="display:inline-block;width:18px;height:18px;border-radius:50%;background:#fff;color:#5cb85c;text-align:center;line-height:18px;font-size:11px;font-weight:bold;">{{ $s }}</span>
                                @else
                                    <span style="display:inline-block;width:18px;height:18px;border-radius:50%;background:#ddd;color:#999;text-align:center;line-height:18px;font-size:11px;">{{ $s }}</span>
                                @endif
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>
                </div>
                <div class="col-md-4 text-right">
                    @if($filling->status === 'proses' && $canEdit)
                    <form method="POST" action="{{ route('ppic.filling.advance-step', $item->id) }}" style="display:inline;">
                        @csrf
                        <input type="hidden" name="step" value="{{ $filling->step + 1 > 3 ? 3 : $filling->step + 1 }}">
                        <button type="submit" class="btn btn-sm btn-primary">
                            <i class="fa fa-arrow-right"></i> Lanjut
                        </button>
                    </form>
                    @endif
                </div>
            </div>
        </div>
        @endif

        {{-- Check current step from query param for navigation --}}
        @php
            $defaultStep = $filling->status === 'selesai' ? 1 : $filling->step;
            $activeStep = (int) request('step', $defaultStep);
        @endphp

        {{-- ======================== STEP 1: SETUP PRODUKSI FILLING ======================== --}}
        @if($activeStep == 1)
        @if($filling->status === 'draft' && $canEdit)
        <form method="POST" action="{{ route('ppic.filling.setup', $item->id) }}" id="formSetup">
            @csrf

            {{-- A. Informasi Produksi --}}
            <div class="panel panel-primary">
                <div class="panel-heading"><strong>Informasi Produksi</strong></div>
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-bordered">
                                <tr><th style="width:140px;">No Batch</th><td><strong>{{ $item->batch_no ?? '-' }}</strong></td></tr>
                                <tr><th>Produk</th><td>{{ $prod?->product?->brand?->brand_name ?? '' }} {{ $prod?->product?->name ?? '-' }}</td></tr>
                                <tr><th>Formula</th><td>#{{ $prod?->formula?->formula_no ?? '-' }}</td></tr>
                                <tr><th>Netto Label</th><td>{{ $fmt($nettoLabel) }} {{ $uomSymbol }}</td></tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-bordered">
                                <tr><th style="width:140px;">Qty Target</th><td>{{ $prod?->qty_production ? $fmt($prod->qty_production) . ' pcs' : '-' }}</td></tr>
                                <tr><th>Operator Sistem</th><td>{{ auth()->user()->name }}</td></tr>
                                <tr>
                                    <th>Operator Produksi</th>
                                    <td>
                                        <input type="text" name="operators_text" class="form-control"
                                               value="{{ old('operators_text', $filling->operators_text) }}"
                                               placeholder="Nama operator (pisahkan dengan koma jika lebih dari satu)">
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            {{-- B. Informasi Ruahan --}}
            <div class="panel panel-info">
                <div class="panel-heading"><strong>Informasi Ruahan</strong></div>
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>No Batch</label>
                                <select name="batch_ruahan" class="form-control select2-batch" style="width:100%;"
                                        data-url="{{ route('ppic.filling.api.batch-ruahan') }}">
                                    <option value="">-- Pilih Batch --</option>
                                    @if($filling->batch_ruahan)
                                    <option value="{{ $filling->batch_ruahan }}" selected>{{ $batchRuahanLabel ? $filling->batch_ruahan . ' - ' . $batchRuahanLabel : $filling->batch_ruahan }}</option>
                                    @endif
                                </select>
    
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Berat Ruahan Diterima (gr)</label>
                                <input type="text" name="berat_ruahan" class="form-control input-id"
                                       value="{{ old('berat_ruahan', $filling->berat_ruahan ? $fmt($filling->berat_ruahan) : '') }}" placeholder="Berat total ruahan">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Tanggal Terima</label>
                                <input type="date" name="tanggal_terima" class="form-control"
                                       value="{{ old('tanggal_terima', $filling->tanggal_terima ? $filling->tanggal_terima->format('Y-m-d') : date('Y-m-d')) }}">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- C. Informasi Kemasan --}}
            <div class="panel panel-success">
                <div class="panel-heading"><strong>Informasi Kemasan</strong></div>
                <div class="panel-body">
                    <div class="table-responsive">
                                                    <table class="table table-bordered table-striped" id="kemasan-table">
                                                        <thead>
                                                            <tr>
                                                                <th style="width:40px;" class="text-center">No</th>
                                                                <th>Batch Kemasan</th>
                                                                <th style="display:none;">Nama Kemasan</th>
                                                                <th style="width:130px;">Tanggal Terima</th>
                                                                <th style="width:120px;">Kemasan Diterima</th>
                                                                <th style="width:50px;" class="text-center">Aksi</th>
                                                            </tr>
                                                        </thead>
                            <tbody id="kemasan-container">
                                @php
                                    $kemasanList = old('kemasan_items', $filling->kemasanItems->toArray());
                                @endphp
                                @if(count($kemasanList))
                                    @foreach($kemasanList as $ki => $km)
                                    <tr class="kemasan-row">
                                        <td class="text-center">{{ $loop->iteration }}</td>
                                        <td>
                                            <select name="kemasan_items[{{ $ki }}][stock_id]" class="form-control select2-kemasan" style="width:100%;"
                                                    data-url="{{ route('ppic.filling.api.kemasan-stock') }}">
                                                <option value="">-- Pilih Batch --</option>
                                                @if(!empty($km['stock_id']))
                                                <option value="{{ $km['stock_id'] }}" selected data-name="{{ $km['kemasan_name'] ?? '' }}" data-batch="{{ $km['batch_no'] ?? '' }}">
                                                    {{ $km['batch_no'] ?? '' }} - {{ $km['kemasan_name'] ?? '' }}
                                                </option>
                                                @endif
                                            </select>
                                            <input type="hidden" name="kemasan_items[{{ $ki }}][batch_no]" value="{{ $km['batch_no'] ?? '' }}">
                                        </td>
                                        <td style="display:none;">
                                            <input type="hidden" name="kemasan_items[{{ $ki }}][kemasan_name]" class="kemasan-name" value="{{ $km['kemasan_name'] ?? '' }}">
                                        </td>
                                        <td>
                                            <input type="date" name="kemasan_items[{{ $ki }}][tanggal_terima]" class="form-control"
                                                   value="{{ old('kemasan_items.' . $ki . '.tanggal_terima', $km['tanggal_terima'] ?? now()->format('Y-m-d')) }}">
                                        </td>
                                        <td>
                                            <input type="number" name="kemasan_items[{{ $ki }}][qty]" class="form-control"
                                                   value="{{ $km['qty'] ?? '' }}" min="1" placeholder="Qty">
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-danger btn-xs btn-remove-kemasan"><i class="fa fa-times"></i></button>
                                        </td>
                                    </tr>
                                    @endforeach
                                @else
                                    <tr class="kemasan-row">
                                        <td class="text-center">1</td>
                                        <td>
                                            <select name="kemasan_items[0][stock_id]" class="form-control select2-kemasan" style="width:100%;"
                                                    data-url="{{ route('ppic.filling.api.kemasan-stock') }}">
                                                <option value="">-- Pilih Batch --</option>
                                            </select>
                                            <input type="hidden" name="kemasan_items[0][batch_no]" value="">
                                        </td>
                                        <td style="display:none;">
                                            <input type="hidden" name="kemasan_items[0][kemasan_name]" class="kemasan-name" value="">
                                        </td>
                                        <td>
                                            <input type="date" name="kemasan_items[0][tanggal_terima]" class="form-control"
                                                   value="{{ now()->format('Y-m-d') }}">
                                        </td>
                                        <td>
                                            <input type="number" name="kemasan_items[0][qty]" class="form-control" min="1" placeholder="Qty">
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-danger btn-xs btn-remove-kemasan"><i class="fa fa-times"></i></button>
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                    <button type="button" class="btn btn-default btn-sm" id="btn-add-kemasan"><i class="fa fa-plus"></i> Tambah Batch Kemasan</button>
                </div>
            </div>

            {{-- D. Setup Filling --}}
            <div class="panel panel-warning">
                <div class="panel-heading"><strong>Setup Filling</strong></div>
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Netto Label</label>
                                <p class="form-control-static"><strong>{{ $fmt($nettoLabel) }} {{ $uomSymbol }}</strong></p>
                                <input type="hidden" name="netto_label" value="{{ $nettoLabel }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Netto Pengisian</label>
                                <input type="text" name="netto_target" class="form-control input-id"
                                       value="{{ old('netto_target', $filling->netto_target ? $fmt($filling->netto_target) : '') }}"
                                       placeholder="Contoh: 98,5">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Mesin Filling</label>
                                <input type="text" name="mesin_filling" class="form-control"
                                       value="{{ old('mesin_filling', $filling->mesin_filling) }}" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Metode Transfer ke Sekunder</label>
                                <select name="metode_transfer" class="form-control" required>
                                    <option value="">-- Pilih --</option>
                                    <option value="box" {{ old('metode_transfer', $filling->metode_transfer) === 'box' ? 'selected' : '' }}>Box</option>
                                    <option value="conveyor" {{ old('metode_transfer', $filling->metode_transfer) === 'conveyor' ? 'selected' : '' }}>Conveyor</option>
                                </select>
                            </div>
                        </div>
                        <input type="hidden" name="toleransi" value="">
                        <input type="hidden" name="metode_ukur" value="">
                    </div>
                </div>
            </div>

            {{-- E. Checklist Persiapan --}}
            <div class="panel panel-warning">
                <div class="panel-heading"><strong>Checklist Persiapan</strong></div>
                <div class="panel-body">
                    <table class="table table-bordered table-striped" style="max-width:700px;">
                        <thead>
                            <tr>
                                <th style="width:50px;" class="text-center">No</th>
                                <th>Item Checklist</th>
                                <th style="width:150px;" class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($checklistItems as $key => $label)
                            <tr>
                                <td class="text-center">{{ $loop->iteration }}</td>
                                <td>{{ $label }}</td>
                                <td class="text-center">
                                    @php $isCek = $filling->{'cl_' . $key} === 'sudah_cek'; @endphp
                                    <button type="button" class="btn btn-sm btn-checklist {{ $isCek ? 'btn-success' : 'btn-default' }}"
                                            data-key="{{ $key }}" data-url="{{ route('ppic.filling.api.checklist-toggle', $item->id) }}"
                                            style="min-width:120px;">
                                        <i class="fa {{ $isCek ? 'fa-check-circle' : 'fa-circle-o' }}"></i>
                                        {{ $isCek ? 'Sudah Dicek' : 'Belum Dicek' }}
                                    </button>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <hr>
                    @if($filling->status === 'draft' && $canEdit)
                    <button type="button" class="btn btn-success btn-lg" data-toggle="modal" data-target="#modalMulai">
                        <i class="fa fa-play"></i> Mulai Proses
                    </button>
                    @endif
                </div>
            </div>
        </form>

        <form method="POST" action="{{ route('ppic.filling.mulai', $item->id) }}" id="formMulai">
            @csrf
        </form>

        {{-- Modal Konfirmasi Mulai Proses --}}
        <div class="modal fade" id="modalMulai" tabindex="-1">
            <div class="modal-dialog modal-sm">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title">Konfirmasi Mulai Proses</h4>
                    </div>
                    <div class="modal-body">
                        <p>Apakah Anda yakin ingin memulai proses filling?</p>
                        <p><strong>Batch:</strong> {{ $item->batch_no ?? '-' }}<br>
                        <strong>Mesin:</strong> <span id="modal-mesin">-</span><br>
                        <strong>Transfer:</strong> <span id="modal-transfer">-</span></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-success" id="btn-mulai-confirm"><i class="fa fa-play"></i> Mulai</button>
                    </div>
                </div>
            </div>
        </div>
        @elseif($canEdit)
        {{-- Editable mode --}}
        <form method="POST" action="{{ route('ppic.filling.update', $item->id) }}" id="formSetupEdit">
            @csrf
            @method('PUT')
            <div class="panel panel-primary">
                <div class="panel-heading"><strong>Setup Produksi Filling</strong></div>
                <div class="panel-body">
                    <div class="panel panel-primary">
                        <div class="panel-heading"><strong>Informasi Produksi</strong></div>
                        <div class="panel-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <table class="table table-bordered">
                                        <tr><th style="width:140px;">No Batch</th><td><strong>{{ $item->batch_no ?? '-' }}</strong></td></tr>
                                        <tr><th>Produk</th><td>{{ $prod?->product?->brand?->brand_name ?? '' }} {{ $prod?->product?->name ?? '-' }}</td></tr>
                                        <tr><th>Formula</th><td>#{{ $prod?->formula?->formula_no ?? '-' }}</td></tr>
                                        <tr><th>Netto Label</th><td>{{ $fmt($nettoLabel) }} {{ $uomSymbol }}</td></tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <table class="table table-bordered">
                                        <tr><th style="width:140px;">Qty Target</th><td>{{ $prod?->qty_production ? $fmt($prod->qty_production) . ' pcs' : '-' }}</td></tr>
                                        <tr>
                                            <th>Operator</th>
                                            <td><input type="text" name="operators_text" class="form-control" value="{{ old('operators_text', $filling->operators_text) }}" placeholder="Nama operator"></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="panel panel-info">
                        <div class="panel-heading"><strong>Informasi Ruahan</strong></div>
                        <div class="panel-body">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>No Batch Ruahan</label>
                                        <select name="batch_ruahan" class="form-control select2-batch" style="width:100%;" data-url="{{ route('ppic.filling.api.batch-ruahan') }}">
                                            <option value="">-- Pilih --</option>
                                            @if($filling->batch_ruahan)
                                            <option value="{{ $filling->batch_ruahan }}" selected>{{ $batchRuahanLabel ? $filling->batch_ruahan . ' - ' . $batchRuahanLabel : $filling->batch_ruahan }}</option>
                                            @endif
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>Berat Ruahan (gr)</label>
                                        <input type="text" name="berat_ruahan" class="form-control input-id" value="{{ old('berat_ruahan', $filling->berat_ruahan ? $fmt($filling->berat_ruahan) : '') }}">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>Tanggal Terima</label>
                                        <input type="date" name="tanggal_terima" class="form-control" value="{{ old('tanggal_terima', $filling->tanggal_terima ? $filling->tanggal_terima->format('Y-m-d') : date('Y-m-d')) }}">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="panel panel-success">
                        <div class="panel-heading"><strong>Informasi Kemasan</strong></div>
                        <div class="panel-body">
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped" id="kemasan-table">
                                    <thead>
                                        <tr>
                                            <th style="width:40px;" class="text-center">No</th>
                                            <th>Batch Kemasan</th>
                                            <th style="display:none;">Nama Kemasan</th>
                                            <th style="width:130px;">Tanggal Terima</th>
                                            <th style="width:120px;">Kemasan Diterima</th>
                                            <th style="width:50px;" class="text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="kemasan-container">
                                        @php
                                            $kemasanList = old('kemasan_items', $filling->kemasanItems->map(function ($k) {
                                                return [
                                                    'stock_id' => $k->stock_id,
                                                    'kemasan_name' => $k->kemasan_name,
                                                    'batch_no' => $k->batch_no,
                                                    'tanggal_terima' => $k->tanggal_terima ? $k->tanggal_terima->format('Y-m-d') : null,
                                                    'qty' => $k->qty,
                                                ];
                                            })->toArray());
                                        @endphp
                                        @if(count($kemasanList))
                                            @foreach($kemasanList as $ki => $km)
                                            <tr class="kemasan-row">
                                                <td class="text-center">{{ $loop->iteration }}</td>
                                                <td>
                                                    <select name="kemasan_items[{{ $ki }}][stock_id]" class="form-control select2-kemasan" style="width:100%;"
                                                            data-url="{{ route('ppic.filling.api.kemasan-stock') }}">
                                                        <option value="">-- Pilih Batch --</option>
                                                        @if(!empty($km['stock_id']))
                                                        <option value="{{ $km['stock_id'] }}" selected data-name="{{ $km['kemasan_name'] ?? '' }}" data-batch="{{ $km['batch_no'] ?? '' }}">
                                                            {{ $km['batch_no'] ?? '' }} - {{ $km['kemasan_name'] ?? '' }}
                                                        </option>
                                                        @endif
                                                    </select>
                                                    <input type="hidden" name="kemasan_items[{{ $ki }}][batch_no]" value="{{ $km['batch_no'] ?? '' }}">
                                                </td>
                                                <td style="display:none;">
                                                    <input type="hidden" name="kemasan_items[{{ $ki }}][kemasan_name]" class="kemasan-name" value="{{ $km['kemasan_name'] ?? '' }}">
                                                </td>
                                                <td>
                                                    <input type="date" name="kemasan_items[{{ $ki }}][tanggal_terima]" class="form-control"
                                                           value="{{ old('kemasan_items.' . $ki . '.tanggal_terima', $km['tanggal_terima'] ?? now()->format('Y-m-d')) }}">
                                                </td>
                                                <td>
                                                    <input type="number" name="kemasan_items[{{ $ki }}][qty]" class="form-control"
                                                           value="{{ $km['qty'] ?? '' }}" min="1" placeholder="Qty">
                                                </td>
                                                <td class="text-center">
                                                    <button type="button" class="btn btn-danger btn-xs btn-remove-kemasan"><i class="fa fa-times"></i></button>
                                                </td>
                                            </tr>
                                            @endforeach
                                        @else
                                            <tr class="kemasan-row">
                                                <td class="text-center">1</td>
                                                <td>
                                                    <select name="kemasan_items[0][stock_id]" class="form-control select2-kemasan" style="width:100%;"
                                                            data-url="{{ route('ppic.filling.api.kemasan-stock') }}">
                                                        <option value="">-- Pilih Batch --</option>
                                                    </select>
                                                    <input type="hidden" name="kemasan_items[0][batch_no]" value="">
                                                </td>
                                                <td style="display:none;">
                                                    <input type="hidden" name="kemasan_items[0][kemasan_name]" class="kemasan-name" value="">
                                                </td>
                                                <td>
                                                    <input type="date" name="kemasan_items[0][tanggal_terima]" class="form-control"
                                                           value="{{ now()->format('Y-m-d') }}">
                                                </td>
                                                <td>
                                                    <input type="number" name="kemasan_items[0][qty]" class="form-control" min="1" placeholder="Qty">
                                                </td>
                                                <td class="text-center">
                                                    <button type="button" class="btn btn-danger btn-xs btn-remove-kemasan"><i class="fa fa-times"></i></button>
                                                </td>
                                            </tr>
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                            <button type="button" class="btn btn-default btn-sm" id="btn-add-kemasan"><i class="fa fa-plus"></i> Tambah Batch Kemasan</button>
                        </div>
                    </div>

                    <div class="panel panel-warning">
                        <div class="panel-heading"><strong>Setup Filling</strong></div>
                        <div class="panel-body">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>Metode Transfer</label>
                                        <select name="metode_transfer" class="form-control">
                                            <option value="">-- Pilih --</option>
                                            <option value="box" {{ $filling->metode_transfer === 'box' ? 'selected' : '' }}>Box</option>
                                            <option value="conveyor" {{ $filling->metode_transfer === 'conveyor' ? 'selected' : '' }}>Conveyor</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>Mesin Filling</label>
                                        <input type="text" name="mesin_filling" class="form-control" value="{{ old('mesin_filling', $filling->mesin_filling) }}">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>Netto Target Pengisian</label>
                                        <input type="text" name="netto_target" class="form-control input-id" value="{{ old('netto_target', $filling->netto_target ? $fmt($filling->netto_target) : '') }}">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label>Catatan</label>
                                        <input type="text" name="catatan" class="form-control" value="{{ old('catatan', $filling->catatan) }}">
                                    </div>
                                </div>
                                <input type="hidden" name="toleransi" value="">
                                <input type="hidden" name="metode_ukur" value="">
                            </div>
                        </div>
                    </div>

                    <div class="panel panel-warning">
                        <div class="panel-heading"><strong>Checklist Persiapan</strong></div>
                        <div class="panel-body">
                            <table class="table table-bordered table-striped" style="max-width:700px;">
                                <thead>
                                    <tr>
                                        <th style="width:50px;" class="text-center">No</th>
                                        <th>Item Checklist</th>
                                        <th style="width:120px;" class="text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($checklistItems as $key => $label)
                                    <tr>
                                        <td class="text-center">{{ $loop->iteration }}</td>
                                        <td>{{ $label }}</td>
                                        <td class="text-center">
                                            @php $isCek = $filling->{'cl_' . $key} === 'sudah_cek'; @endphp
                                            <button type="button" class="btn btn-sm btn-checklist {{ $isCek ? 'btn-success' : 'btn-default' }}"
                                                    data-key="{{ $key }}" data-url="{{ route('ppic.filling.api.checklist-toggle', $item->id) }}"
                                                    style="min-width:120px;">
                                                <i class="fa {{ $isCek ? 'fa-check-circle' : 'fa-circle-o' }}"></i>
                                                {{ $isCek ? 'Sudah Dicek' : 'Belum Dicek' }}
                                            </button>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Simpan Perubahan</button>
                    <a href="{{ route('ppic.filling.show', $item->id) }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> Kembali</a>
                </div>
            </div>
        </form>
        @endif
        @endif

        {{-- ======================== STEP 2: PROSES FILLING ======================== --}}
        @if($activeStep == 2)
        {{-- Proses Filling Panel --}}
        <div class="panel panel-warning">
            <div class="panel-heading"><strong>Proses Filling</strong></div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-condensed" style="margin-bottom:12px;width:auto;">
                            @if($filling->status === 'proses' && $filling->started_at)
                            <tr><td width="80">Mulai</td><td>{{ $filling->started_at->format('d/m/Y H:i') }}</td></tr>
                            @endif
                            <tr><td>Status</td><td><span class="label {{ $sl['class'] }}">{{ $sl['label'] }}</span></td></tr>
                            @if($filling->metode_transfer)
                            <tr><td>Transfer</td><td><span class="label label-default">{{ strtoupper($filling->metode_transfer) }}</span></td></tr>
                            @endif
                        </table>
                    </div>
                    <div class="col-md-6">
                        <div class="row">
                            <div class="col-xs-4 text-center" style="padding:8px;border-right:1px solid #eee;">
                                <div style="font-size:22px;font-weight:bold;color:#5cb85c;">{{ $fmt($filling->berat_ruahan ?? 0) }}</div>
                                <div style="font-size:11px;color:#999;">Ruahan (gr)</div>
                            </div>
                            <div class="col-xs-4 text-center" style="padding:8px;border-right:1px solid #eee;">
                                <div style="font-size:22px;font-weight:bold;color:#337ab7;">{{ number_format($totalHandoverQty, 0, ',', '.') }}</div>
                                <div style="font-size:11px;color:#999;">Sudah Filling (pcs)</div>
                            </div>
                            <div class="col-xs-4 text-center" style="padding:8px;">
                                <div style="font-size:22px;font-weight:bold;color:#f0ad4e;">{{ number_format($totalDiterima, 0, ',', '.') }}</div>
                                <div style="font-size:11px;color:#999;">Diterima (pcs)</div>
                            </div>
                        </div>
                        @if($filling->berat_ruahan > 0)
                        @php $fillPct = min(100, round(($totalHandoverQty / max(1, $prod?->qty_production ?? $totalHandoverQty)) * 100)); @endphp
                        <div style="margin-top:10px;height:6px;background:#eee;border-radius:3px;">
                            <div style="height:100%;width:{{ $fillPct }}%;background:#5cb85c;border-radius:3px;transition:width 0.3s;"></div>
                        </div>
                        <div style="font-size:11px;color:#999;margin-top:2px;text-align:right;">Progress {{ $fillPct }}%</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Penyerahan ke Sekunder --}}
        <div class="panel panel-info">
            <div class="panel-heading"><strong>Penyerahan Hasil Filling ke Sekunder</strong></div>
            <div class="panel-body">
                @if($errors->any())
                <div class="alert alert-danger">
                    <ul style="margin:0;padding-left:20px;">
                        @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                {{-- KPI Summary Cards --}}
                <div class="row" style="margin-bottom:15px;">
                    <div class="col-sm-4">
                        <div style="padding:12px;border:1px solid #ddd;border-radius:4px;text-align:center;background:#f9f9f9;">
                            <div style="font-size:24px;font-weight:bold;color:#337ab7;">{{ number_format($totalHandoverQty, 0, ',', '.') }}</div>
                            <div style="font-size:11px;color:#999;text-transform:uppercase;letter-spacing:0.5px;">Total Diserahkan (pcs)</div>
                        </div>
                    </div>
                    @if($filling->metode_transfer === 'box')
                    <div class="col-sm-4">
                        <div style="padding:12px;border:1px solid #ddd;border-radius:4px;text-align:center;background:#f9f9f9;">
                            <div style="font-size:24px;font-weight:bold;color:#5cb85c;">{{ $totalHandoverBox }}</div>
                            <div style="font-size:11px;color:#999;text-transform:uppercase;letter-spacing:0.5px;">Jumlah Box</div>
                        </div>
                    </div>
                    @endif
                    <div class="col-sm-4">
                        <div style="padding:12px;border:1px solid #ddd;border-radius:4px;text-align:center;background:#f9f9f9;">
                            <div style="font-size:24px;font-weight:bold;color:#f0ad4e;">{{ number_format($totalDiterima, 0, ',', '.') }}</div>
                            <div style="font-size:11px;color:#999;text-transform:uppercase;letter-spacing:0.5px;">Diterima Sekunder (pcs)</div>
                        </div>
                    </div>
                </div>

                @if($filling->metode_transfer === 'box')
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Box</th>
                                <th>Qty (pcs)</th>
                                <th>Status</th>
                                @if($canEdit && in_array($filling->status, ['proses', 'selesai']))
                                <th style="width:100px;">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($filling->handovers as $ho)
                            <tr>
                                <td><strong>{{ $ho->box_no ?? '-' }}</strong></td>
                                <td>{{ number_format($ho->qty, 0, ',', '.') }}</td>
                                <td>
                                    @if($ho->status === 'menunggu_sekunder')
                                        <span class="label label-warning">Menunggu</span>
                                    @else
                                        <span class="label label-success">Diterima</span>
                                    @endif
                                </td>
                                @if($canEdit && in_array($filling->status, ['proses', 'selesai']))
                                <td style="white-space:nowrap;">
                                    @if($ho->status === 'menunggu_sekunder')
                                    <button type="button" class="btn btn-warning btn-xs" data-toggle="modal" data-target="#modalEditHandover{{ $ho->id }}"><i class="fa fa-edit"></i></button>
                                    <form method="POST" action="{{ route('ppic.filling.handover.destroy', [$item->id, $ho->id]) }}" style="display:inline;" onsubmit="return confirm('Hapus data penyerahan ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-xs"><i class="fa fa-trash"></i></button>
                                    </form>
                                    @else
                                    <span class="text-muted">-</span>
                                    @endif
                                </td>
                                @endif
                            </tr>
                            @empty
                            <tr><td colspan="{{ $canEdit && in_array($filling->status, ['proses', 'selesai']) ? 4 : 3 }}" class="text-center text-muted">Belum ada data penyerahan</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($canEdit && in_array($filling->status, ['proses', 'selesai']))
                {{-- Edit Handover Modals (Box) --}}
                @foreach($filling->handovers as $ho)
                @if($ho->status === 'menunggu_sekunder')
                <div class="modal fade" id="modalEditHandover{{ $ho->id }}" tabindex="-1">
                    <div class="modal-dialog modal-sm">
                        <form method="POST" action="{{ route('ppic.filling.handover.edit', [$item->id, $ho->id]) }}">
                            @csrf
                            <div class="modal-content">
                                <div class="modal-header"><h4 class="modal-title">Edit Box {{ $ho->box_no }}</h4></div>
                                <div class="modal-body">
                                    <input type="hidden" name="box_no" value="{{ $ho->box_no }}">
                                    <div class="form-group">
                                        <label>Qty (pcs)</label>
                                        <input type="number" name="qty" class="form-control" required min="1" value="{{ $ho->qty }}">
                                    </div>
                                    <div class="form-group">
                                        <label>Catatan</label>
                                        <textarea name="catatan" class="form-control" rows="2">{{ $ho->catatan }}</textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Simpan</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                @endif
                @endforeach

                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#modalHandoverBox">
                    <i class="fa fa-plus"></i> Tambah Box
                </button>

                <div class="modal fade" id="modalHandoverBox" tabindex="-1">
                    <div class="modal-dialog modal-sm">
                        <form method="POST" action="{{ route('ppic.filling.handover', $item->id) }}" id="formHandoverBox">
                            @csrf
                            <div class="modal-content">
                                <div class="modal-header"><h4 class="modal-title">Tambah Box</h4></div>
                                <div class="modal-body">
                                    <div class="form-group">
                                        <label>Nomor Box</label>
                                        <p class="form-control-static"><strong>{{ $nextBoxNumber }}</strong></p>
                                        <input type="hidden" name="box_no" value="{{ $nextBoxNumber }}">
                                    </div>
                                    <div class="form-group">
                                        <label>Qty (pcs)</label>
                                        <input type="number" name="qty" class="form-control" required min="1" placeholder="Masukkan jumlah">
                                    </div>
                                    <div class="form-group">
                                        <label>Catatan</label>
                                        <textarea name="catatan" class="form-control" rows="2" placeholder="Opsional"></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Simpan</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                @endif

                @elseif($filling->metode_transfer === 'conveyor')
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Jam</th>
                                <th>Qty (pcs)</th>
                                <th>Status</th>
                                @if($canEdit && in_array($filling->status, ['proses', 'selesai']))
                                <th style="width:100px;">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($filling->handovers as $ho)
                            <tr>
                                <td>{{ $ho->jam_kirim ? $ho->jam_kirim->format('H:i') : '-' }}</td>
                                <td>{{ number_format($ho->qty, 0, ',', '.') }}</td>
                                <td>
                                    @if($ho->status === 'menunggu_sekunder')
                                        <span class="label label-warning">Menunggu</span>
                                    @else
                                        <span class="label label-success">Diterima</span>
                                    @endif
                                </td>
                                @if($canEdit && in_array($filling->status, ['proses', 'selesai']))
                                <td style="white-space:nowrap;">
                                    @if($ho->status === 'menunggu_sekunder')
                                    <button type="button" class="btn btn-warning btn-xs" data-toggle="modal" data-target="#modalEditHandover{{ $ho->id }}"><i class="fa fa-edit"></i></button>
                                    <form method="POST" action="{{ route('ppic.filling.handover.destroy', [$item->id, $ho->id]) }}" style="display:inline;" onsubmit="return confirm('Hapus data penyerahan ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-xs"><i class="fa fa-trash"></i></button>
                                    </form>
                                    @else
                                    <span class="text-muted">-</span>
                                    @endif
                                </td>
                                @endif
                            </tr>
                            @empty
                            <tr><td colspan="{{ $canEdit && in_array($filling->status, ['proses', 'selesai']) ? 4 : 3 }}" class="text-center text-muted">Belum ada data penyerahan</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($canEdit && in_array($filling->status, ['proses', 'selesai']))
                {{-- Edit Handover Modals (Conveyor) --}}
                @foreach($filling->handovers as $ho)
                @if($ho->status === 'menunggu_sekunder')
                <div class="modal fade" id="modalEditHandover{{ $ho->id }}" tabindex="-1">
                    <div class="modal-dialog modal-sm">
                        <form method="POST" action="{{ route('ppic.filling.handover.edit', [$item->id, $ho->id]) }}">
                            @csrf
                            <div class="modal-content">
                                <div class="modal-header"><h4 class="modal-title">Edit Pengiriman</h4></div>
                                <div class="modal-body">
                                    <div class="form-group">
                                        <label>Jam</label>
                                        <input type="time" name="jam_kirim" class="form-control" required value="{{ $ho->jam_kirim ? $ho->jam_kirim->format('H:i') : date('H:i') }}">
                                    </div>
                                    <div class="form-group">
                                        <label>Qty (pcs)</label>
                                        <input type="number" name="qty" class="form-control" required min="1" value="{{ $ho->qty }}">
                                    </div>
                                    <div class="form-group">
                                        <label>Catatan</label>
                                        <textarea name="catatan" class="form-control" rows="2">{{ $ho->catatan }}</textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Simpan</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                @endif
                @endforeach

                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#modalHandoverConveyor">
                    <i class="fa fa-plus"></i> Tambah Pengiriman
                </button>

                <div class="modal fade" id="modalHandoverConveyor" tabindex="-1">
                    <div class="modal-dialog modal-sm">
                        <form method="POST" action="{{ route('ppic.filling.handover', $item->id) }}">
                            @csrf
                            <div class="modal-content">
                                <div class="modal-header"><h4 class="modal-title">Tambah Pengiriman</h4></div>
                                <div class="modal-body">
                                    <div class="form-group">
                                        <label>Jam</label>
                                        <input type="time" name="jam_kirim" class="form-control" required value="{{ date('H:i') }}">
                                    </div>
                                    <div class="form-group">
                                        <label>Qty (pcs)</label>
                                        <input type="number" name="qty" class="form-control" required min="1">
                                    </div>
                                    <div class="form-group">
                                        <label>Catatan</label>
                                        <textarea name="catatan" class="form-control" rows="2"></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Simpan</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                @endif
                @else
                <div class="alert alert-info">Metode transfer belum dipilih. Silakan lengkapi Setup Produksi Filling terlebih dahulu.</div>
                @endif
            </div>
        </div>
        @endif

        {{-- ======================== STEP 3: LAPORAN PRODUKSI ======================== --}}
        @if($activeStep == 3)
        <div class="panel panel-success">
            <div class="panel-heading"><strong>Laporan Produksi Filling</strong></div>
            <div class="panel-body">
                {{-- Form Laporan --}}
                @if($canEdit && in_array($filling->status, ['proses', 'revisi', 'selesai']))
                <form method="POST" action="{{ route('ppic.filling.step3', $item->id) }}" id="formStep3">
                    @csrf

                {{-- Informasi Filling --}}
                <div class="panel panel-info">
                    <div class="panel-heading"><strong>Informasi Filling</strong></div>
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr>
                                        <th width="200">Qty Hasil Filling</th>
                                        <td>
                                            <input type="text" name="filling_output_qty" class="form-control input-sm input-id" id="filling_output_qty"
                                                   value="{{ old('filling_output_qty', $filling->filling_output_qty !== null ? number_format($filling->filling_output_qty, 0, ',', '.') : '') }}"
                                                   placeholder="Jumlah pcs">
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>Total Diserahkan</th>
                                        <td><strong>{{ number_format($totalHandoverQty, 0, ',', '.') }} pcs</strong></td>
                                    </tr>
                                    @if($filling->metode_transfer === 'box')
                                    <tr>
                                        <th>Jumlah Box</th>
                                        <td>{{ $totalHandoverBox }} box</td>
                                    </tr>
                                    @endif
                                    <tr>
                                        <th>Total Qty sudah diserahkan</th>
                                        <td>{{ number_format($totalDiterima, 0, ',', '.') }} pcs</td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr>
                                        <th width="200">Operator</th>
                                        <td>{{ $filling->operators_text ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Total Ruahan Digunakan</th>
                                        <td>{{ $fmt($ruahanDigunakan) }} gr</td>
                                    </tr>
                                    <tr>
                                        <th>Total Losses</th>
                                        <td>{{ $fmt($totalLosses) }} gr</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                    {{-- Informasi Ruahan --}}
                    <div class="panel panel-info">
                        <div class="panel-heading"><strong>Informasi Ruahan</strong></div>
                        <div class="panel-body">
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            <th style="width:40px;">No</th>
                                            <th>No Batch Ruahan</th>
                                            <th>Nama Produk</th>
                                            <th style="width:90px;">Tanggal</th>
                                            <th style="width:90px;">Diterima</th>
                                            <th style="width:100px;">Digunakan</th>
                                            <th style="width:100px;">Sisa</th>
                                            <th style="width:100px;">Reject</th>
                                            <th style="width:100px;">Losses</th>
                                            <th>Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td class="text-center">1</td>
                                            <td>{{ $filling->batch_ruahan ?? $item->batch_no ?? '-' }}</td>
                                            <td>{{ $prod?->product?->brand?->brand_name ?? '' }} {{ $prod?->product?->name ?? '-' }}</td>
                                            <td>{{ $filling->tanggal_terima ? $filling->tanggal_terima->format('d/m/Y') : '-' }}</td>
                                            <td class="text-right" id="ruahan-diterima">{{ $filling->berat_ruahan ? $fmt($filling->berat_ruahan) . ' gr' : '-' }}</td>
                                            <td class="text-right" id="ruahan-digunakan">{{ $ruahanDigunakan ? $fmt($ruahanDigunakan) . ' gr' : '0 gr' }}</td>
                                            <td>
                                                <input type="text" name="sisa_ruahan" class="form-control input-sm input-id ruahan-input"
                                                       value="{{ old('sisa_ruahan', $filling->sisa_ruahan !== null ? $fmt($filling->sisa_ruahan) : '') }}" id="sisa_ruahan"
                                                       placeholder="gr">
                                            </td>
                                            <td>
                                                <input type="text" name="reject_ruahan" class="form-control input-sm input-id ruahan-input"
                                                       value="{{ old('reject_ruahan', $filling->reject_ruahan !== null ? $fmt($filling->reject_ruahan) : '') }}"
                                                       placeholder="gr">
                                            </td>
                                            <td class="text-right" id="ruahan-losses">{{ $totalLosses ? $fmt($totalLosses) . ' gr' : '0 gr' }}</td>
                                            <td>
                                                <input type="text" name="keterangan_ruahan" class="form-control input-sm"
                                                       value="{{ old('keterangan_ruahan', $filling->keterangan_ruahan) }}" placeholder="Catatan">
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    {{-- Informasi Kemasan --}}
                    <div class="panel panel-info">
                        <div class="panel-heading"><strong>Informasi Kemasan</strong></div>
                        <div class="panel-body">
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            <th style="width:40px;">No</th>
                                            <th>Batch Kemasan</th>
                                            <th>Nama Kemasan</th>
                                            <th style="width:100px;">Tanggal</th>
                                            <th style="width:90px;">Diterima</th>
                                            <th style="width:90px;">Digunakan</th>
                                            <th style="width:80px;">Sisa</th>
                                            <th style="width:80px;">Reject</th>
                                            <th>Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($filling->kemasanItems as $km)
                                        @php
                                            $pt = $km->stock?->packagingType;
                                            $labelParts = [];
                                            if ($pt) {
                                                $labelParts[] = ucwords(mb_strtolower($pt->package_name));
                                                if ($pt->item) $labelParts[] = ucwords(mb_strtolower($pt->item));
                                                if ($pt->product && $pt->product->brand)
                                                    $labelParts[] = ucwords(mb_strtolower($pt->product->brand->brand_name));
                                                if ($pt->product)
                                                    $labelParts[] = ucwords(mb_strtolower($pt->product->name));
                                                if ($pt->netto && $pt->uom) {
                                                    $n = $pt->netto;
                                                    $labelParts[] = (floor($n) == $n ? (int)$n : $n) . ' ' . $pt->uom->symbol;
                                                }
                                            }
                                            $kemasanLabel = $labelParts ? implode(' ', $labelParts) : ($km->kemasan_name ?? '-');
                                            $kmSisa = (int) ($km->sisa_qty ?? 0);
                                            $kmReject = (int) ($km->reject_qty ?? 0);
                                        @endphp
                                        <tr class="kemasan-row-step3" data-index="{{ $loop->index }}" data-qty="{{ $km->qty }}">
                                            <td class="text-center">{{ $loop->iteration }}</td>
                                            <td>{{ $km->batch_no ?? '-' }}</td>
                                            <td>{{ $kemasanLabel }}</td>
                                            <td>{{ $km->tanggal_terima ? $km->tanggal_terima->format('d/m/Y') : '-' }}</td>
                                            <td class="text-right">{{ number_format($km->qty, 0, ',', '.') }} pcs</td>
                                            <td class="text-right">
                                                <span id="kemasan-digunakan-{{ $loop->index }}" class="kemasan-digunakan">{{ number_format($totalHandoverQty, 0, ',', '.') }}</span> pcs
                                            </td>
                                            <td>
                                                <input type="number" name="packaging_sisa[{{ $km->id }}]" class="form-control input-sm kemasan-input" min="0"
                                                       value="{{ old('packaging_sisa.' . $km->id, $kmSisa) }}" placeholder="0">
                                            </td>
                                            <td>
                                                <input type="number" name="packaging_reject[{{ $km->id }}]" class="form-control input-sm kemasan-input" min="0"
                                                       value="{{ old('packaging_reject.' . $km->id, $kmReject) }}" placeholder="0">
                                            </td>
                                            <td>
                                                <input type="text" name="packaging_keterangan[{{ $km->id }}]" class="form-control input-sm"
                                                       value="{{ old('packaging_keterangan.' . $km->id, $km->keterangan) }}" placeholder="Catatan">
                                            </td>
                                        </tr>
                                        <tr class="kemasan-error-row" data-index="{{ $loop->index }}" style="display:none;">
                                            <td colspan="9" style="background:#f2dede;color:#a94442;">
                                                <i class="fa fa-exclamation-triangle"></i>
                                                Sisa/Reject melebihi data! Maksimal sisa + reject: <strong><span class="kemasan-error-max">0</span> pcs</strong> (Diterima - Total Diserahkan)
                                            </td>
                                        </tr>
                                        @empty
                                        <tr><td colspan="8" class="text-center text-muted">Tidak ada data kemasan.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    {{-- F. Pengecekan Prosedur Setelah Pengisian --}}
                    <div class="panel panel-warning">
                        <div class="panel-heading"><strong>Pengecekan Prosedur Setelah Pengisian</strong></div>
                        <div class="panel-body">
                            <table class="table table-bordered table-striped" style="max-width:700px;">
                                <thead>
                                    <tr>
                                        <th style="width:50px;" class="text-center">No</th>
                                        <th>Item Checklist</th>
                                        <th style="width:150px;" class="text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($postFillingChecklist as $key => $label)
                                    <tr>
                                        <td class="text-center">{{ $loop->iteration }}</td>
                                        <td>{{ $label }}</td>
                                        <td class="text-center">
                                            @php $isCek = $filling->{'cl_' . $key} === 'sudah_cek'; @endphp
                                            <button type="button" class="btn btn-sm btn-checklist {{ $isCek ? 'btn-success' : 'btn-default' }}"
                                                    data-key="{{ $key }}" data-url="{{ route('ppic.filling.api.checklist-toggle', $item->id) }}"
                                                    style="min-width:120px;">
                                                <i class="fa {{ $isCek ? 'fa-check-circle' : 'fa-circle-o' }}"></i>
                                                {{ $isCek ? 'Sudah Dicek' : 'Belum Dicek' }}
                                            </button>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <hr>
                    <div class="form-group">
                        <label>Catatan</label>
                        <textarea name="catatan" class="form-control" rows="3">{{ old('catatan', $filling->catatan) }}</textarea>
                    </div>

                    <hr>
                    <input type="hidden" name="_selesai_filling" value="0" id="isSelesaiFilling">
                    @if($filling->status === 'selesai')
                    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Simpan Perubahan</button>
                    @else
                    <button type="button" class="btn btn-success btn-lg" data-toggle="modal" data-target="#modalSelesai">
                        <i class="fa fa-check"></i> Selesaikan Proses
                    </button>
                    @endif
                </form>

                @if($filling->status !== 'selesai')
                {{-- Modal Konfirmasi Selesai Proses --}}
                <div class="modal fade" id="modalSelesai" tabindex="-1">
                    <div class="modal-dialog modal-sm">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h4 class="modal-title">Konfirmasi Selesaikan Proses</h4>
                            </div>
                            <div class="modal-body">
                                <p>Selesaikan proses filling?</p>
                                <p><strong>Batch:</strong> {{ $item->batch_no ?? '-' }}</p>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                                <button type="button" class="btn btn-success" id="btnSelesaiConfirm"><i class="fa fa-check"></i> Ya, Selesaikan</button>
                            </div>
                        </div>
                    </div>
                </div>
                @endif
                @else
                <div class="alert alert-info">Laporan produksi telah disimpan. Status: {{ $sl['label'] }}</div>
                @endif
            </div>
        </div>
        @endif

        {{-- ======================== ACTIVITY LOG ======================== --}}
        @if($filling->activities->count())
        <div class="panel panel-default">
            <div class="panel-heading" style="cursor:pointer;" data-toggle="collapse" data-target="#activityLogBody">
                <strong>Activity Log ({{ $filling->activities->count() }})</strong>
                <span class="pull-right"><i class="fa fa-chevron-down"></i></span>
            </div>
            <div id="activityLogBody" class="panel-body collapse" style="max-height:300px;overflow-y:auto;padding:0;">
                <table class="table table-condensed table-striped" style="margin-bottom:0;">
                    <thead>
                        <tr><th>Waktu</th><th>Aktivitas</th><th>Catatan</th></tr>
                    </thead>
                    <tbody>
                        @foreach($filling->activities->sortByDesc('started_at') as $act)
                        <tr>
                            <td style="white-space:nowrap;">{{ $act->started_at ? $act->started_at->format('d/m/Y H:i:s') : '-' }}</td>
                            <td>
                                @php
                                    $badge = match($act->activity) {
                                        'START' => 'success',
                                        'FINISH' => 'success',
                                        'PENDING' => 'warning',
                                        'RESUME' => 'default',
                                        default => 'default',
                                    };
                                @endphp
                                <span class="label label-{{ $badge }}">{{ $act->activity }}</span>
                            </td>
                            <td>{{ $act->note ?? '-' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    // Checklist AJAX toggle
    $('.btn-checklist').on('click', function() {
        let btn = $(this);
        let key = btn.data('key');
        let url = btn.data('url');
        let isChecked = btn.hasClass('btn-success');

        $.ajax({
            url: url,
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                key: key,
                checked: isChecked ? 0 : 1
            },
            success: function(res) {
                if (res.success) {
                    btn.toggleClass('btn-success btn-default');
                    btn.find('i').toggleClass('fa-check-circle fa-circle-o');
                    btn.html(btn.hasClass('btn-success')
                        ? '<i class="fa fa-check-circle"></i> Sudah Dicek'
                        : '<i class="fa fa-circle-o"></i> Belum Dicek');
                }
            },
            error: function() {
                alert('Gagal menyimpan checklist.');
            }
        });
    });

    // Select2 Batch Ruahan
    $('.select2-batch').select2({
        theme: 'bootstrap',
        placeholder: '-- Cari No Batch --',
        allowClear: true,
        templateSelection: function(data) {
            if (data.text) return data.text;
            return $('<span>' + data.id + '</span>');
        },
        ajax: {
            url: $('.select2-batch').data('url'),
            dataType: 'json',
            delay: 250,
            processResults: function(data) {
                var results = data.map(function(item) {
                    var label = item.batch_no;
                    if (item.product_name && item.product_name.trim()) {
                        label += ' - ' + item.product_name;
                    }
                    return { id: item.batch_no, text: label };
                });
                return { results: results };
            },
            cache: true
        }
    });
    // Sync both batch selectors
    $('.select2-batch').on('select2:select', function(e) {
        $('.select2-batch').not(this).val($(this).val()).trigger('change');
    });

    // Kemasan dynamic rows
    function initSelect2Kemasan($el) {
        let url = $el.data('url');
        $el.select2({
            theme: 'bootstrap',
            placeholder: '-- Cari Batch Kemasan --',
            allowClear: true,
            ajax: {
                url: url,
                dataType: 'json',
                delay: 250,
                processResults: function(data) {
                    return {
                        results: data.map(function(item) {
                            var label = item.batch_no;
                            if (item.kemasan_label && item.kemasan_label.trim()) {
                                label += ' - ' + item.kemasan_label;
                            } else if (item.kemasan_name) {
                                label += ' - ' + item.kemasan_name;
                            }
                            return {
                                id: item.id,
                                text: label,
                                kemasan_name: item.kemasan_name,
                                batch_no: item.batch_no
                            };
                        })
                    };
                },
                cache: true
            }
        }).on('select2:select', function(e) {
            let data = e.params.data;
            let $row = $(this).closest('.kemasan-row');
            $row.find('.kemasan-name').val(data.kemasan_name);
            let hidden = $row.find('input[name$="[batch_no]"]');
            if (!hidden.length) {
                $row.append('<input type="hidden" name="' + $row.find('select').attr('name').replace('stock_id', 'batch_no') + '" value="' + data.batch_no + '">');
            } else {
                hidden.val(data.batch_no);
            }
        }).on('select2:clear', function() {
            let $row = $(this).closest('.kemasan-row');
            $row.find('.kemasan-name').val('');
            $row.find('input[name$="[batch_no]"]').val('');
        });
    }

    $('.select2-kemasan').each(function() { initSelect2Kemasan($(this)); });

    let kemasanIdx = {{ count(old('kemasan_items', $filling->kemasanItems->toArray())) }};
    if (kemasanIdx === 0) kemasanIdx = 1;

    $('#btn-add-kemasan').on('click', function() {
        let html = '<tr class="kemasan-row">';
        html += '<td class="text-center">' + (kemasanIdx + 1) + '</td>';
        html += '<td>';
        html += '<select name="kemasan_items[' + kemasanIdx + '][stock_id]" class="form-control select2-kemasan" style="width:100%;" data-url="{{ route('ppic.filling.api.kemasan-stock') }}">';
        html += '<option value="">-- Pilih Batch --</option>';
        html += '</select>';
        html += '<input type="hidden" name="kemasan_items[' + kemasanIdx + '][batch_no]" value="">';
        html += '</td>';
        html += '<td style="display:none;"><input type="hidden" name="kemasan_items[' + kemasanIdx + '][kemasan_name]" class="kemasan-name" value=""></td>';
        html += '<td><input type="date" name="kemasan_items[' + kemasanIdx + '][tanggal_terima]" class="form-control" value="{{ now()->format('Y-m-d') }}"></td>';
        html += '<td><input type="number" name="kemasan_items[' + kemasanIdx + '][qty]" class="form-control" min="1" placeholder="Qty"></td>';
        html += '<td class="text-center"><button type="button" class="btn btn-danger btn-xs btn-remove-kemasan"><i class="fa fa-times"></i></button></td>';
        html += '</tr>';
        $('#kemasan-container').append(html);
        let $newSelect = $('#kemasan-container .select2-kemasan').last();
        initSelect2Kemasan($newSelect);
        kemasanIdx++;
        updateKemasanNo();
    });

    $(document).on('click', '.btn-remove-kemasan', function() {
        if ($('.kemasan-row').length > 1) {
            $(this).closest('.kemasan-row').remove();
            updateKemasanNo();
        } else {
            alert('Minimal satu batch kemasan harus diisi.');
        }
    });

    function updateKemasanNo() {
        $('.kemasan-row').each(function(i) {
            $(this).find('td:first').text(i + 1);
        });
    }

    // Indonesian number format: ketik otomatis , untuk desimal
    $(document).on('input', '.input-id', function() {
        let val = $(this).val();
        val = val.replace(/[^0-9,\.]/g, '');
        if ((val.match(/,/g) || []).length > 1) {
            val = val.replace(/,([^,]*),/, ',$1');
        }
        $(this).val(val);
    });

    $(document).on('blur', '.input-id', function() {
        let val = $(this).val();
        if (!val) return;
        let num = parseFloat(val.replace(/\./g, '').replace(',', '.'));
        if (!isNaN(num)) {
            let parts = num.toFixed(3).replace(/0+$/, '').replace(/\.$/, '').split('.');
            parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            $(this).val(parts.join(','));
        }
    });

    $('.input-id').trigger('blur');

    @if($activeStep == 3)
    // Hitung Digunakan = Qty Hasil Filling * Netto Pengisian
    var nettoTarget = {{ (float)($filling->netto_target ?? 0) }};
    var beratRuahan = {{ (float)($filling->berat_ruahan ?? 0) }};
    function fmtNumber(num) {
        if (num === 0) return '0';
        var s = num.toFixed(3).replace(/0+$/, '');
        if (s.endsWith('.')) s = s.slice(0, -1);
        var parts = s.split('.');
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        return parts.length > 1 ? parts[0] + ',' + parts[1] : parts[0];
    }
    function hitungRuahan() {
        var diterima = beratRuahan;
        var sisa = parseFloat($('#sisa_ruahan').val().replace(/\./g, '').replace(',', '.')) || 0;
        var reject = parseFloat($('input[name="reject_ruahan"]').val().replace(/\./g, '').replace(',', '.')) || 0;
        var qtyFilling = parseFloat($('#filling_output_qty').val().replace(/\./g, '').replace(',', '.')) || 0;
        if (qtyFilling <= 0) qtyFilling = {{ (float) $totalHandoverQty }};
        var digunakan = qtyFilling * nettoTarget;
        var losses = Math.max(0, diterima - digunakan - sisa - reject);
        $('#ruahan-digunakan').text(fmtNumber(digunakan) + ' gr');
        $('#ruahan-losses').text(fmtNumber(losses) + ' gr');
    }
    $(document).on('input', '.ruahan-input, #filling_output_qty', hitungRuahan);

    // Digunakan Kemasan = Total Diserahkan (tetap), validasi Sisa+Reject per row
    var totalDiserahkanKemasan = {{ (float) $totalHandoverQty }};
    function hitungKemasanDigunakan() {
        $('.kemasan-row-step3').each(function() {
            var idx = $(this).data('index');
            var qty = parseFloat($(this).data('qty')) || 0;
            var sisa = parseFloat($(this).find('input[name^="packaging_sisa"]').val()) || 0;
            var reject = parseFloat($(this).find('input[name^="packaging_reject"]').val()) || 0;
            $('#kemasan-digunakan-' + idx).text(fmtNumber(totalDiserahkanKemasan));

            var maxRemain = Math.max(0, qty - totalDiserahkanKemasan);
            var exceed = (sisa + reject) > maxRemain;
            var $err = $('.kemasan-error-row[data-index="' + idx + '"]');
            var $inputs = $(this).find('input[name^="packaging_sisa"], input[name^="packaging_reject"]');
            if (exceed) {
                $err.find('.kemasan-error-max').text(fmtNumber(maxRemain));
                $err.show();
                $inputs.css('border-color', '#a94442');
            } else {
                $err.hide();
                $inputs.css('border-color', '');
            }
        });
    }
    $(document).on('input', '.kemasan-input', hitungKemasanDigunakan);
    hitungKemasanDigunakan();

    // Auto-fill Digunakan Kemasan dari Qty Hasil Filling
    $('#filling_output_qty').on('input', function() {
        var val = $(this).val().replace(/\./g, '').replace(',', '.');
        var num = parseFloat(val) || 0;
        $('[id^="kemasan-digunakan-"]').text(fmtNumber(num));
    });
    @endif

    $('#formSetup, #formStep3').on('submit', function() {
        $(this).find('.input-id').each(function() {
            let val = $(this).val();
            if (val) {
                $(this).val(val.replace(/\./g, '').replace(',', '.'));
            }
        });
    });

    // Selesaikan Proses: set hidden flag and submit via modal
    $('#btnSelesaiConfirm').on('click', function() {
        $('#isSelesaiFilling').val('1');
        // bypass AJAX handler, submit langsung ke server
        document.getElementById('formStep3').submit();
    });

    // Save formSetup first then submit formMulai via AJAX
    // Isi data modal konfirmasi dari form setup yang belum disimpan
    $('#modalMulai').on('show.bs.modal', function() {
        let $form = $('#formSetup');
        let mesin = $form.find('[name="mesin_filling"]').val() || '-';
        let transfer = $form.find('[name="metode_transfer"]').val();
        $('#modal-mesin').text(mesin);
        $('#modal-transfer').text(transfer ? transfer.toUpperCase() : '-');
    });

    $('#btn-mulai-confirm').on('click', function() {
        let $btn = $(this).prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        // Convert number format before submitting
        $('#formSetup').find('.input-id').each(function() {
            let val = $(this).val();
            if (val) {
                $(this).val(val.replace(/\./g, '').replace(',', '.'));
            }
        });

        $.ajax({
            url: $('#formSetup').attr('action'),
            method: 'POST',
            data: $('#formSetup').serialize(),
            success: function() {
                // Now submit formMulai via AJAX
                $.ajax({
                    url: $('#formMulai').attr('action'),
                    method: 'POST',
                    data: $('#formMulai').serialize(),
                    success: function() {
                        $('#modalMulai').modal('hide');
                        location.reload();
                    },
                    error: function(xhr) {
                        let msg = 'Gagal memulai proses.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            msg += '<br>' + xhr.responseJSON.message;
                        }
                        $btn.prop('disabled', false).html('<i class="fa fa-play"></i> Mulai');
                        alert(msg);
                    }
                });
            },
            error: function(xhr) {
                let msg = 'Gagal menyimpan data setup.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg += '<br>' + xhr.responseJSON.message;
                }
                $btn.prop('disabled', false).html('<i class="fa fa-play"></i> Mulai');
                alert(msg);
            }
        });
    });

    // Tambah Box via AJAX
    $('#formHandoverBox').on('submit', function(e) {
        e.preventDefault();
        var form = $(this);
        var btn = form.find('[type="submit"]');
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');
        $.ajax({
            url: form.attr('action'),
            method: 'POST',
            data: form.serialize(),
            success: function() {
                $('#modalHandoverBox').modal('hide');
                location.reload();
            },
            error: function(xhr) {
                var msg = 'Gagal menyimpan.';
                if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan');
                alert(msg);
            }
        });
    });

    // Global: semua form di halaman ini submit via AJAX biar gak pindah halaman
    // Kecuali form dengan class .form-redirect-index (submit normal ke index)
    $(document).on('submit', '#formSetupEdit, #formStep3, form[action*="pending"], form[action*="lanjut-proses"], form[action*="advance-step"], form[action*="handover/destroy"], form[action*="handover/edit"], form[action*="handover"][method="POST"]', function(e) {
        if ($(this).attr('id') === 'formHandoverBox') return;
        if ($(this).attr('id') === 'formSetup') return;
        if ($(this).attr('id') === 'formMulai') return;
        if ($(this).hasClass('form-redirect-index')) return;
        e.preventDefault();
        var form = $(this);
        var btn = form.find('[type="submit"]');
        if (btn.length) btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');
        $.ajax({
            url: form.attr('action'),
            method: form.attr('method') || 'POST',
            data: form.serialize(),
            success: function() {
                location.reload();
            },
            error: function(xhr) {
                var msg = 'Gagal menyimpan data.';
                if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    var errs = Object.values(xhr.responseJSON.errors).flat();
                    msg = errs.join('<br>');
                }
                if (btn.length) btn.prop('disabled', false).html(form.find('[type="submit"]').data('original-text') || 'Simpan');
                alert(msg);
            }
        });
    });
});
</script>
@endpush
