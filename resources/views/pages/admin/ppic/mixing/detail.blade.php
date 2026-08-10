@extends('layouts.admin.app')
@section('title', $page)
@section('content')
    @php
        $prod = $item->production;
        $check = $prod?->check ?? $prod?->poItems->first()?->check;
        $poItem = $check?->poItem;
        $uomSymbol = $check?->uom?->symbol ?? 'gr';
        $prodUom = in_array($uomSymbol, ['kg', 'L']) ? $uomSymbol : 'gr';
        $canEdit = auth()->user()->can('ppic.produksi.update');
        $canEditSteps = $canEdit && $mixing && in_array($mixing->status, ['proses', 'pending', 'revisi', 'check_qc']);
        $mixingProcessStatus = [
            'draft' => 'Draft',
            'proses' => 'Diproses',
            'pending' => 'Ditunda',
            'check_qc' => 'Selesai',
            'revisi' => 'Revisi',
            'diterima' => 'Selesai',
            'ditolak' => 'Ditolak',
        ];
        $mixingProcessClass = [
            'draft' => 'label-default',
            'proses' => 'label-warning',
            'pending' => 'label-info',
            'check_qc' => 'label-success',
            'revisi' => 'label-warning',
            'diterima' => 'label-success',
            'ditolak' => 'label-danger',
        ];
        $qcStatus = [
            'check_qc' => ['label' => 'Cek QC', 'class' => 'label-primary'],
            'diterima' => ['label' => 'Diterima', 'class' => 'label-success'],
        ];
        $ms = $mixingProcessStatus[$mixing?->status ?? 'draft'] ?? 'Draft';
        $msc = $mixingProcessClass[$mixing?->status ?? 'draft'] ?? 'label-default';
        $showQc = in_array($mixing?->status, ['check_qc', 'diterima']);
        $qs = $showQc ? $qcStatus[$mixing->status] ?? null : null;
        $currentStep = $mixing ? min((int) ($mixing->step ?? 1), 4) : 1;
        if ($mixing && $mixing->status === 'revisi') {
            $currentStep = 3;
        }

        $revisionStarted = false;
        $revisionIsPending = false;
        if ($mixing) {
            $actList = $mixing->activities()->orderBy('started_at')->get();
            $firstFinish = $actList->where('activity', 'FINISH')->first();
            if ($firstFinish) {
                $revStart = $actList
                    ->where('activity', 'START')
                    ->firstWhere('started_at', '>', $firstFinish->started_at);
                if ($revStart) {
                    $revisionStarted = true;
                    $lastRevPending = $actList
                        ->where('activity', 'PENDING')
                        ->where('started_at', '>', $revStart->started_at)
                        ->last();
                    $resumeAfterPending = $lastRevPending
                        ? $actList
                            ->where('activity', 'RESUME')
                            ->where('started_at', '>', $lastRevPending->started_at)
                            ->first()
                        : null;
                    if ($lastRevPending && !$resumeAfterPending) {
                        $revisionIsPending = true;
                    }
                }
            }
        }

        $stepTitles = [
            1 => 'Pengecekan Bahan Baku',
            2 => 'Proses Mixing',
            3 => 'Monitoring & Adjustment',
            4 => 'QC Hasil Mixing',
        ];
        $fmtPercent = function ($v) {
            if ($v === null || $v === '') {
                return '-';
            }

            $v = (float) $v;
            if ($v == (int) $v) {
                return number_format($v, 0, ',', '.') . '%';
            }

            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',') . '%';
        };
    @endphp

    <div>
        <!-- Info Produksi -->
        <div class="row" style="margin-bottom: 24px;">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-title">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <i class="fa fa-info-circle"></i>
                            Info Produksi & Produk
                        </div>
                        <div style="display: flex; gap: 12px;">
                            <a href="{{ route('ppic.mixing.index') }}" class="action-btn secondary"
                                style="background: rgba(255,255,255,0.15); color: white; border-color: rgba(255,255,255,0.25);">
                                <i class="fa fa-arrow-left"></i>
                                Kembali
                            </a>
                            @if ($mixing)
                                @php $hasQcRevisi = $mixing->qcRecords->where('status', 'revisi')->count() > 0; @endphp
                                @if ($mixing->status === 'revisi' && !$revisionStarted)
                                    <form method="POST" action="{{ route('ppic.mixing.lanjut-perbaikan', $item->id) }}"
                                        style="display: inline;">
                                        @csrf
                                        <button type="submit" class="action-btn warning">
                                            <i class="fa fa-play"></i>
                                            Mulai Perbaikan
                                        </button>
                                    </form>
                                @elseif($mixing->status === 'revisi' && $revisionIsPending)
                                    <form method="POST" action="{{ route('ppic.mixing.lanjut-perbaikan', $item->id) }}"
                                        style="display: inline;">
                                        @csrf
                                        <button type="submit" class="action-btn warning">
                                            <i class="fa fa-play"></i>
                                            Lanjut Perbaikan
                                        </button>
                                    </form>
                                @elseif(($mixing->status === 'revisi' && $revisionStarted) || $mixing->status === 'proses')
                                    <button type="button" class="action-btn warning" data-toggle="modal"
                                        data-target="#modalTunda">
                                        <i class="fa fa-pause"></i>
                                        Tunda
                                    </button>
                                @elseif($mixing->status === 'pending' && $hasQcRevisi)
                                    <form method="POST" action="{{ route('ppic.mixing.lanjut-perbaikan', $item->id) }}"
                                        style="display: inline;">
                                        @csrf
                                        <button type="submit" class="action-btn warning">
                                            <i class="fa fa-play"></i>
                                            Lanjut Perbaikan
                                        </button>
                                    </form>
                                @elseif($mixing->status === 'pending')
                                    <form method="POST" action="{{ route('ppic.mixing.start', $item->id) }}"
                                        style="display: inline;">
                                        @csrf
                                        <button type="submit" class="action-btn primary">
                                            <i class="fa fa-play"></i>
                                            Lanjutkan Proses
                                        </button>
                                    </form>
                                @endif
                            @endif
                        </div>
                    </div>
                    <div class="info-grid" style="grid-template-columns: repeat(4, 1fr);">
                        <div class="info-item">
                            <span class="info-label">No. Batch</span>
                            <span class="info-value">{{ $item->batch_no }}</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">No. Formula</span>
                            <span class="info-value">{{ $formula?->formula_no ?? '-' }}</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Status Mixing</span>
                            <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                <span
                                    class="status-badge {{ $msc === 'label-success' ? 'success' : ($msc === 'label-danger' ? 'danger' : ($msc === 'label-warning' ? 'warning' : ($msc === 'label-info' ? 'info' : 'default'))) }}"
                                    style="width: fit-content;">
                                    {{ $ms }}
                                </span>
                                @if ($showQc && $qs)
                                    <span
                                        class="status-badge {{ $qs['class'] === 'label-success' ? 'success' : ($qs['class'] === 'label-danger' ? 'danger' : 'warning') }}"
                                        style="width: fit-content;">
                                        QC: {{ $qs['label'] }}
                                    </span>
                                @endif
                            </div>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Produk</span>
                            <span
                                class="info-value">{{ $product ? ($product->brand->brand_name ?? '') . ' ' . $product->name : '-' }}</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Total Produksi</span>
                            <span class="info-value">{{ $fmt($prod?->total_production ?? 0) }} {{ $prodUom }}</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Qty Produksi</span>
                            <span class="info-value">{{ $fmt($prod?->qty_production ?? 0) }} pcs</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Netto</span>
                            <span class="info-value">{{ $fmt($prod?->netto ?? 0) }} {{ $uomSymbol }}</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Mesin</span>
                            <span
                                class="info-value">{{ $item->machine?->machine_name ?? ($prod?->machine?->machine_name ?? '-') }}</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Operator Mixing</span>
                            <span
                                class="info-value">{{ $mixing && $mixing->operator ? $mixing->operator->name : '-' }}</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Tgl Mulai</span>
                            <span
                                class="info-value">{{ $mixing?->started_at ? date('d/m/Y H:i', strtotime($mixing->started_at)) : '-' }}</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Tgl Selesai</span>
                            <span
                                class="info-value">{{ $mixing?->completed_at ? date('d/m/Y H:i', strtotime($mixing->completed_at)) : '-' }}</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Waktu Efektif</span>
                            <span class="info-value">
                                @php
                                    $durasiSiklus = $mixing ? $mixing->durasiPerSiklus() : [];
                                    $fmtDurasi = function ($seconds) {
                                        $dm = (int) round($seconds / 60);
                                        $h = intdiv($dm, 60);
                                        $m = $dm % 60;
                                        return ($h > 0 ? $h . ' jam ' : '') . $m . ' menit';
                                    };
                                @endphp
                                @if (count($durasiSiklus) === 0)
                                    -
                                @else
                                    {{ $fmtDurasi(array_sum($durasiSiklus)) }}
                                @endif
                            </span>
                        </div>
                    </div>
                    <div style="margin-top: 16px; padding-top: 16px; border-top: 1px solid #f3f4f6;">
                        <span class="status-badge success" style="background: #d1fae5; color: #065f46;">
                            <i class="fa fa-check-circle"></i>
                            Data ini telah dilakukan penimbangan dengan status Release
                        </span>
                    </div>
                </div>
            </div>
        </div>

        @if ($mixing)
            @if ($mixing->status === 'check_qc' && $canEditSteps)
                <div
                    style="background: #fffbeb; border: 1px solid #fcd34d; color: #92400e; border-radius: 12px; padding: 12px 16px; margin-bottom: 24px; font-size: 13px; display: flex; align-items: center; gap: 10px;">
                    <i class="fa fa-exclamation-triangle"></i>
                    <span>
                        Proses mixing telah selesai dan siap untuk Cek QC. Perubahan data di halaman ini hanya untuk
                        <strong>koreksi data</strong> yang salah. Pastikan data benar sebelum QC menindaklanjuti.
                    </span>
                </div>
            @endif
            <!-- Step Content -->
            <div class="row">
                <div class="col-md-12">
                    <div class="step-body">
                        @if (in_array($mixing->status, ['check_qc', 'diterima', 'ditolak']))
                            @if ($mixing->qc)
                                <div>
                                    <div class="card-title">
                                        <div style="display: flex; align-items: center; gap: 8px;">
                                            <i class="fa fa-check-circle"></i>
                                            Hasil QC Mixing
                                        </div>
                                    </div>
                                    <div class="two-col-grid" style="margin-bottom: 24px;">
                                        <div>
                                            <div class="info-grid" style="grid-template-columns: repeat(2, 1fr);">
                                                <div class="info-item">
                                                    <span class="info-label">No. QC</span>
                                                    <span class="info-value">{{ $mixing->qc->qc_no }}</span>
                                                </div>
                                                <div class="info-item">
                                                    <span class="info-label">Status</span>
                                                    <span
                                                        class="status-badge {{ $mixing->qc->status === 'diterima' ? 'success' : ($mixing->qc->status === 'ditolak' ? 'danger' : 'warning') }}">
                                                        {{ strtoupper($mixing->qc->status) }}
                                                    </span>
                                                </div>
                                                <div class="info-item">
                                                    <span class="info-label">Quantity Sampel</span>
                                                    <span class="info-value">{{ $fmt($mixing->qc->quantity_sample ?? 0) }}
                                                        {{ $mixing->qc->uom ?? '-' }}</span>
                                                </div>
                                                <div class="info-item">
                                                    <span class="info-label">Diperiksa Oleh</span>
                                                    <span class="info-value">{{ $mixing->qc->checker?->name ?? '-' }}
                                                        {{ $mixing->qc->checked_at ? '(' . $mixing->qc->checked_at->format('d/m/Y H:i') . ')' : '' }}</span>
                                                </div>
                                                <div class="info-item">
                                                    <span class="info-label">Kondisi</span>
                                                    <span class="info-value">{{ $mixing->qc->kondisi ?? '-' }}</span>
                                                </div>
                                                <div class="info-item">
                                                    <span class="info-label">Aging</span>
                                                    <span class="info-value">{{ $mixing->qc->aging ?? '-' }}</span>
                                                </div>
                                                <div class="info-item">
                                                    <span class="info-label">Treatment</span>
                                                    <span class="info-value">{{ $mixing->qc->treatment ?? '-' }}</span>
                                                </div>
                                                <div class="info-item">
                                                    <span class="info-label">Note</span>
                                                    <span class="info-value">{{ $mixing->qc->note ?? '-' }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    @if ($mixing->qc->items->isNotEmpty())
                                        <div style="margin-top: 24px;">
                                            <h4
                                                style="font-size: 16px; font-weight: 700; color: #111827; margin-bottom: 16px;">
                                                Detail Pengecekan</h4>
                                            <table class="table-custom">
                                                <thead>
                                                    <tr>
                                                        <th style="width: 50px;">No</th>
                                                        <th>Point Pengecekan</th>
                                                        <th>Standar</th>
                                                        <th>Hasil</th>
                                                        <th style="width: 120px;">Status</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($mixing->qc->items as $i => $qi)
                                                        <tr>
                                                            <td>{{ $i + 1 }}</td>
                                                            <td>{{ $qi->point_pengecekan }}</td>
                                                            <td>{{ $qi->standar ?? '-' }}</td>
                                                            <td>{{ $qi->hasil ?? '-' }}</td>
                                                            <td>
                                                                <span
                                                                    class="status-badge {{ $qi->status === 'sesuai' ? 'success' : ($qi->status === 'tidak_sesuai' ? 'danger' : 'default') }}">
                                                                    {{ $qi->status ? ucfirst(str_replace('_', ' ', $qi->status)) : '-' }}
                                                                </span>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @endif

                                </div>
                            @else
                                <div style="text-align: center; padding: 40px;">
                                    <div
                                        style="width: 80px; height: 80px; border-radius: 50%; background: #d1fae5; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 16px;">
                                        <i class="fa fa-check-circle" style="font-size: 40px; color: #065f46;"></i>
                                    </div>
                                    <h3 style="font-size: 20px; font-weight: 700; color: #111827; margin: 0 0 8px 0;">
                                        Proses Mixing Selesai</h3>
                                    <p style="font-size: 14px; color: #6b7280; margin: 0;">Status:
                                        <strong>{{ $ms }}</strong>
                                        @if ($showQc && $qs)
                                            | QC: <strong>{{ $qs['label'] }}</strong>
                                        @endif
                                    </p>
                                    <a href="{{ route('ppic.mixing.detail', $item->id) }}" class="btn btn-primary"
                                        style="margin-top:12px;"><i class="fa fa-print"></i> Lihat Detail Rekapan</a>
                                </div>
                            @endif

                            @if (isset($actList) && $actList->isNotEmpty())
                                <div class="panel panel-default" style="margin-top: 24px;">
                                    <div class="panel-heading">
                                        <h4 class="panel-title"><i class="fa fa-history"></i> Log Aktivitas</h4>
                                    </div>
                                    <div class="panel-body" style="max-height: 300px; overflow-y: auto; padding: 0;">
                                        <table class="table table-bordered table-striped" style="margin-bottom: 0;">
                                            <thead>
                                                <tr>
                                                    <th style="width: 30px;">#</th>
                                                    <th>Aktivitas</th>
                                                    <th>Catatan</th>
                                                    <th>Waktu</th>
                                                    <th>Oleh</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($actList->sortBy('started_at') as $i => $act)
                                                    <tr>
                                                        <td>{{ $i + 1 }}</td>
                                                        <td>
                                                            @if ($act->activity === 'START')
                                                                <span class="label label-primary">Mulai</span>
                                                            @elseif($act->activity === 'PENDING')
                                                                <span class="label label-warning">Ditunda</span>
                                                            @elseif($act->activity === 'RESUME')
                                                                <span class="label label-info">Lanjut</span>
                                                            @elseif($act->activity === 'FINISH')
                                                                <span class="label label-success">Selesai</span>
                                                            @else
                                                                <span
                                                                    class="label label-default">{{ $act->activity }}</span>
                                                            @endif
                                                        </td>
                                                        <td>{{ $act->note ?? '-' }}</td>
                                                        <td>{{ $act->started_at ? date('d/m/Y H:i', strtotime($act->started_at)) : '-' }}
                                                        </td>
                                                        <td>{{ $act->creator?->name ?? '-' }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endif
                        @else
                            <!-- Step 1: Pengecekan Bahan Baku -->
                            <div id="step-1" style="display: {{ $currentStep === 1 ? 'block' : 'none' }};">
                                <div class="card-title">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <i class="fa fa-flask"></i>
                                        {{ $stepTitles[1] }}
                                    </div>
                                </div>
                                <p style="font-size: 14px; color: #6b7280; margin: 0 0 20px 0;">Pastikan semua bahan baku
                                    telah diperiksa sesuai prosedur mixing.</p>

                                <table class="table-custom">
                                    <thead>
                                        <tr>
                                            <th style="width: 50px;">No</th>
                                            <th>Nama Bahan</th>
                                            <th style="width: 140px;">No. Batch BB</th>
                                            <th style="width: 140px;">Qty Timbang ({{ $prodUom }})</th>
                                            <th style="width: 320px;">Status Checking</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php $rowNo = 0; @endphp
                                        @forelse($mixing->bahanBaku as $bb)
                                            @php
                                                $ps =
                                                    $item->penimbanganItems?->where(
                                                        'ingredient_master_id',
                                                        $bb->ingredient_master_id,
                                                    ) ?? collect();
                                                $ps = $ps->isNotEmpty() ? $ps : collect([null]);
                                            @endphp
                                            @foreach ($ps as $p)
                                                @php $rowNo++; @endphp
                                                <tr>
                                                    <td>{{ $rowNo }}</td>
                                                    <td>{{ $bb->ingredientMaster?->name ?? '-' }}</td>
                                                    <td>{{ $p?->batch_no ?? '-' }}</td>
                                                    <td>{{ $fmt($p?->qty_actual ?? 0) }}</td>
                                                    <td>
                                                        @if ($canEditSteps)
                                                            <div class="bb-status" data-id="{{ $bb->id }}"
                                                                data-check-detail-id="{{ $bb->check_detail_id }}"
                                                                data-url="{{ route('ppic.mixing.check-bahan-baku', $item->id) }}"
                                                                data-checked="{{ $bb->is_checked ? '1' : '0' }}">
                                                                <button type="button"
                                                                    class="seg-btn bb-single-btn bb-set {{ $bb->is_checked ? 'accepted' : 'pending' }}">
                                                                    {{ $bb->is_checked ? 'Sudah Diterima' : 'Belum Diterima' }}
                                                                </button>
                                                            </div>
                                                        @else
                                                            <span
                                                                class="status-badge {{ $bb->is_checked ? 'success' : 'default' }}">
                                                                {{ $bb->is_checked ? 'Sudah' : 'Belum' }}
                                                            </span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center text-muted">Tidak ada bahan baku.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>

                                @if ($canEditSteps)
                                    <div class="step-nav"
                                        style="margin-top: 24px; text-align: right; display: flex; justify-content: flex-end; gap: 12px;">
                                        @if ($currentStep > 1)
                                            <form method="POST"
                                                action="{{ route('ppic.mixing.advance-step', $item->id) }}"
                                                style="display: inline;">
                                                @csrf
                                                <input type="hidden" name="step" value="1">
                                                <button type="submit" class="action-btn secondary">
                                                    <i class="fa fa-arrow-left"></i>
                                                    Kembali ke Step 1
                                                </button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('ppic.mixing.advance-step', $item->id) }}"
                                            style="display: inline;">
                                            @csrf
                                            <input type="hidden" name="step" value="2">
                                            <button type="submit" class="action-btn primary">
                                                Lanjut ke Step 2
                                                <i class="fa fa-arrow-right"></i>
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </div>

                            <!-- Step 2: Proses Mixing -->
                            <div id="step-2" style="display: {{ $currentStep === 2 ? 'block' : 'none' }};">
                                <div class="card-title">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <i class="fa fa-cogs"></i>
                                        {{ $stepTitles[2] }}
                                    </div>
                                </div>

                                <ul class="nav nav-tabs-custom" role="tablist">
                                    <li role="presentation" class="active">
                                        <a href="#s2-formulasi" aria-controls="s2-formulasi" role="tab"
                                            data-toggle="tab">
                                            <i class="fa fa-flask"></i> Formulasi
                                        </a>
                                    </li>
                                    <li role="presentation">
                                        <a href="#s2-prosedur" aria-controls="s2-prosedur" role="tab"
                                            data-toggle="tab">
                                            <i class="fa fa-list-ol"></i> Prosedur
                                        </a>
                                    </li>
                                    <li role="presentation">
                                        <a href="#s2-spesifikasi" aria-controls="s2-spesifikasi" role="tab"
                                            data-toggle="tab">
                                            <i class="fa fa-check-square-o"></i> Spesifikasi
                                        </a>
                                    </li>
                                </ul>

                                <div class="tab-content">
                                    <!-- Formulasi -->
                                    <div role="tabpanel" class="tab-pane active" id="s2-formulasi">
                                        <table class="table-custom">
                                            <thead>
                                                <tr>
                                                    <th style="width: 50px;">No</th>
                                                    <th style="width: 70px;">Fase</th>
                                                    <th>Nama Bahan</th>
                                                    <th style="width: 110px;">Persentase</th>
                                                    <th style="width: 140px;">No. Batch BB</th>
                                                    <th style="width: 140px;">Qty Dibutuhkan ({{ $prodUom }})</th>
                                                    <th style="width: 140px;">Qty Ditimbang ({{ $prodUom }})</th>
                                                    <th style="width: 200px;">Status Checking</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($formulaDetails as $i => $fd)
                                                    @php $isChecked = $mixing?->bahanBaku?->firstWhere('ingredient_master_id', $fd->ingredient_master_id)?->is_checked ?? false; @endphp
                                                    <tr>
                                                        <td>{{ $i + 1 }}</td>
                                                        <td>{{ $fd->phase ?? '-' }}</td>
                                                        <td>{{ $fd->nama_bahan }}</td>
                                                        <td>{{ $fmtPercent($fd->persentase) }}</td>
                                                        <td>{{ $fd->batch_no }}</td>
                                                        <td>{{ $fmt($fd->qty_dibutuhkan) }}</td>
                                                        <td>{{ $fmt($fd->qty_ditimbang) }}</td>
                                                        <td>
                                                            <span
                                                                class="status-badge {{ $isChecked ? 'success' : 'default' }}"
                                                                data-check-detail-id="{{ $fd->check_detail_id }}">
                                                                {{ $isChecked ? 'Sudah' : 'Belum' }}
                                                            </span>
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="8" class="text-center text-muted">Tidak ada data
                                                            formulasi.</td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>

                                    <!-- Prosedur -->
                                    <div role="tabpanel" class="tab-pane" id="s2-prosedur">
                                        <table class="table-custom">
                                            <thead>
                                                <tr>
                                                    <th style="width: 50px;">No</th>
                                                    <th>Prosedur Pengolahan</th>
                                                    <th style="width: 320px;">Hasil</th>
                                                    <th style="width: 220px;">Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($procedures as $i => $proc)
                                                    @php
                                                        $procStatus = $proc->procedure_status ?? 'pending';
                                                        $procLabels = [
                                                            'pending' => 'Belum Dikerjakan',
                                                            'in_progress' => 'Sedang Dikerjakan',
                                                            'done' => 'Sudah Dikerjakan',
                                                        ];
                                                        $procClasses = [
                                                            'pending' => 'pending',
                                                            'in_progress' => 'in-progress',
                                                            'done' => 'done',
                                                        ];
                                                    @endphp
                                                    <tr>
                                                        <td>{{ $proc->step_no }}</td>
                                                        <td>{{ $proc->description }}</td>
                                                        <td style="font-size: 13px;">
                                                            @if ($canEditSteps)
                                                                <div class="proc-input-grid">
                                                                    <div class="proc-input-item">
                                                                        <span>T (Temperatur)</span>
                                                                        <input type="number" step="0.01"
                                                                            class="form-input proc-input" name="temp"
                                                                            value="{{ $proc->temp }}" placeholder="T">
                                                                    </div>
                                                                    <div class="proc-input-item">
                                                                        <span>t (Waktu)</span>
                                                                        <input type="number" step="0.01"
                                                                            class="form-input proc-input" name="waktu"
                                                                            value="{{ $proc->waktu }}" placeholder="t">
                                                                    </div>
                                                                    <div class="proc-input-item">
                                                                        <span>V (Kecepatan)</span>
                                                                        <input type="number" step="0.01"
                                                                            class="form-input proc-input" name="speed"
                                                                            value="{{ $proc->speed }}" placeholder="V">
                                                                    </div>
                                                                </div>
                                                            @else
                                                                T = {{ $proc->temp ?? '-' }}<br>
                                                                t = {{ $proc->waktu ?? '-' }}<br>
                                                                V = {{ $proc->speed ?? '-' }}
                                                            @endif
                                                        </td>
                                                        <td>
                                                            @if ($canEditSteps)
                                                                <div class="proc-status"
                                                                    data-url="{{ route('ppic.mixing.track-procedure', $item->id) }}"
                                                                    data-tracking-id="{{ $proc->tracking_id }}"
                                                                    data-status="{{ $procStatus }}">
                                                                    <button type="button"
                                                                        class="action-btn sm proc-single-btn {{ $procClasses[$procStatus] }}"
                                                                        data-current-status="{{ $procStatus }}">
                                                                        {{ $procLabels[$procStatus] }}
                                                                    </button>
                                                                </div>
                                                            @else
                                                                <span
                                                                    class="status-badge {{ $procStatus === 'done' ? 'success' : ($procStatus === 'in_progress' ? 'info' : 'default') }}">
                                                                    {{ $procLabels[$procStatus] }}
                                                                </span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="4" class="text-center text-muted">Tidak ada
                                                            prosedur.</td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>

                                    <!-- Spesifikasi -->
                                    <div role="tabpanel" class="tab-pane" id="s2-spesifikasi">
                                        @php
                                            $spec = $formula?->specification;
                                            $specPoints = [
                                                ['name' => 'Bentuk', 'standar' => $spec->form_types ?? ''],
                                                ['name' => 'Warna', 'standar' => $spec->color ?? ''],
                                                ['name' => 'Homogenitas', 'standar' => $spec->homogeneity ?? ''],
                                                [
                                                    'name' => 'Viscositas',
                                                    'standar' =>
                                                        $spec->viscosity_standard_rotor ?? ($spec->revs_standard ?? ''),
                                                ],
                                                ['name' => 'pH', 'standar' => $spec->ph_standard ?? ''],
                                                ['name' => 'Berat Jenis', 'standar' => $spec->density_standard ?? ''],
                                                ['name' => 'Rotor visco/rpm', 'standar' => $spec->revs_standard ?? ''],
                                                ['name' => 'Torq/Angle', 'standar' => $spec->angle_standard ?? ''],
                                                ['name' => 'Bau', 'standar' => $spec->odor ?? ''],
                                            ];
                                        @endphp
                                        @if ($spec)
                                            <div class="info-grid" style="grid-template-columns: repeat(3, 1fr);">
                                                @foreach ($specPoints as $p)
                                                    <div class="info-item">
                                                        <span class="info-label">{{ $p['name'] }}</span>
                                                        <span class="info-value">{{ $p['standar'] ?: '-' }}</span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <p class="text-muted">Tidak ada spesifikasi.</p>
                                        @endif
                                    </div>
                                </div>

                                @if ($canEditSteps)
                                    <div class="step-nav"
                                        style="margin-top: 24px; text-align: right; display: flex; justify-content: flex-end; gap: 12px;">
                                        <form method="POST" action="{{ route('ppic.mixing.advance-step', $item->id) }}"
                                            style="display: inline;">
                                            @csrf
                                            <input type="hidden" name="step" value="1">
                                            <button type="submit" class="action-btn secondary">
                                                <i class="fa fa-arrow-left"></i>
                                                Kembali ke Step 1
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('ppic.mixing.advance-step', $item->id) }}"
                                            style="display: inline;">
                                            @csrf
                                            <input type="hidden" name="step" value="3">
                                            <button type="submit" class="action-btn primary">
                                                Lanjut ke Step 3
                                                <i class="fa fa-arrow-right"></i>
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </div>

                            <!-- Step 3: Monitoring & Adjustment -->
                            <div id="step-3" style="display: {{ $currentStep === 3 ? 'block' : 'none' }};">
                                <div class="card-title">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <i class="fa fa-eye"></i>
                                        {{ $stepTitles[3] }}
                                    </div>
                                </div>

                                <ul class="nav nav-tabs-custom" role="tablist">
                                    <li role="presentation" class="active">
                                        <a href="#s3-bahan-baku" aria-controls="s3-bahan-baku" role="tab"
                                            data-toggle="tab">
                                            <i class="fa fa-cubes"></i> Bahan Baku
                                        </a>
                                    </li>
                                    <li role="presentation">
                                        <a href="#s3-prosedur" aria-controls="s3-prosedur" role="tab"
                                            data-toggle="tab">
                                            <i class="fa fa-list-ol"></i> Prosedur
                                        </a>
                                    </li>
                                    <li role="presentation">
                                        <a href="#s3-catatan" aria-controls="s3-catatan" role="tab"
                                            data-toggle="tab">
                                            <i class="fa fa-file-text"></i> Catatan
                                        </a>
                                    </li>
                                </ul>

                                <div class="tab-content">
                                    <div role="tabpanel" class="tab-pane active" id="s3-bahan-baku">
                                        <div class="card" style="margin-bottom: 24px;">
                                            <div class="card-title">
                                                Bahan Baku Mixing
                                            </div>
                                            <table class="table-custom" style="font-size: 13px;">
                                                <thead>
                                                    <tr>
                                                        <th>Nama Bahan</th>
                                                        <th style="width: 110px;">Persentase</th>
                                                        <th style="width: 140px;">No. Batch BB</th>
                                                        <th style="width: 150px;">Qty Dibutuhkan ({{ $prodUom }})
                                                        </th>
                                                        <th style="width: 150px;">Qty Ditimbang ({{ $prodUom }})
                                                        </th>
                                                        <th style="width: 140px;">Status Checking</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @forelse($formulaDetails as $fd)
                                                        @php $isChecked = $mixing?->bahanBaku?->firstWhere('ingredient_master_id', $fd->ingredient_master_id)?->is_checked ?? false; @endphp
                                                        <tr>
                                                            <td>{{ $fd->nama_bahan }}</td>
                                                            <td>{{ $fmtPercent($fd->persentase) }}</td>
                                                            <td>{{ $fd->batch_no }}</td>
                                                            <td>{{ $fmt($fd->qty_dibutuhkan) }}</td>
                                                            <td>{{ $fmt($fd->qty_ditimbang) }}</td>
                                                            <td>
                                                                <span
                                                                    class="status-badge {{ $isChecked ? 'success' : 'default' }}">
                                                                    {{ $isChecked ? 'Sudah' : 'Belum' }}
                                                                </span>
                                                            </td>
                                                        </tr>
                                                    @empty
                                                        <tr>
                                                            <td colspan="6" class="text-muted text-center">Tidak ada
                                                                data bahan baku.</td>
                                                        </tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>

                                        <div class="card">
                                            <div class="card-title">
                                                <span>Riwayat Bahan Baku Tambahan</span>
                                                @if ($canEditSteps)
                                                    <button type="button" class="action-btn sm btn-tambah-bahan-baku"
                                                        style="background:#ffffff; color:#00a995; border:1px solid #00a995;">
                                                        <i class="fa fa-plus"></i> Tambah Bahan Baku
                                                    </button>
                                                @endif
                                            </div>
                                            <table class="table-custom" style="font-size: 13px;">
                                                <thead>
                                                    <tr>
                                                        <th style="width: 40px;">No</th>
                                                        <th>Nama Bahan</th>
                                                        <th style="width: 140px;">No. Batch</th>
                                                        <th style="width: 110px;">Persentase</th>
                                                        <th style="width: 150px;">Qty Ditambahkan</th>
                                                        @if ($canEditSteps)
                                                            <th style="width: 160px;">Aksi</th>
                                                        @endif
                                                    </tr>
                                                </thead>
                                                <tbody id="tambahan-bahan-tbody">
                                                    @forelse($mixing->tambahanBahanBaku as $i => $tb)
                                                        <tr id="tambahan-bahan-row-{{ $tb->id }}">
                                                            <td>{{ $i + 1 }}</td>
                                                            <td>{{ $tb->ingredientMaster?->name ?? '-' }}</td>
                                                            <td>{{ $tb->batch_no ?? '-' }}</td>
                                                            <td>{{ $fmtPercent($tb->percentage) }}</td>
                                                            <td>{{ $fmt($tb->qty_added) }} {{ $prodUom }}</td>
                                                            @if ($canEditSteps)
                                                                <td>
                                                                    <div style="display:flex; gap:8px;">
                                                                        <button type="button"
                                                                            class="action-btn secondary sm btn-edit-tambahan-bahan"
                                                                            data-id="{{ $tb->id }}"
                                                                            data-stock-id="{{ $tb->stock_id }}"
                                                                            data-ingredient-name="{{ $tb->ingredientMaster?->name ?? '-' }}"
                                                                            data-percentage="{{ $tb->percentage }}"
                                                                            data-qty-added="{{ $tb->qty_added }}">
                                                                            <i class="fa fa-edit"></i> Edit
                                                                        </button>
                                                                        <form method="POST"
                                                                            action="{{ route('ppic.mixing.hapus-bahan-baku', [$item->id, $tb->id]) }}"
                                                                            onsubmit="return confirm('Hapus bahan baku tambahan ini?');">
                                                                            @csrf
                                                                            <button type="submit"
                                                                                class="action-btn danger sm">
                                                                                <i class="fa fa-trash"></i> Hapus
                                                                            </button>
                                                                        </form>
                                                                    </div>
                                                                </td>
                                                            @endif
                                                        </tr>
                                                    @empty
                                                        <tr id="tambahan-bahan-empty-row">
                                                            <td colspan="{{ $canEditSteps ? '6' : '5' }}"
                                                                class="text-muted text-center">Belum ada bahan baku
                                                                tambahan.</td>
                                                        </tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>

                                    <div role="tabpanel" class="tab-pane" id="s3-prosedur">
                                        <div class="card" style="margin-bottom: 24px;">
                                            <div class="card-title">
                                                Prosedur Pengolahan
                                            </div>
                                            <table class="table-custom" style="font-size: 13px;">
                                                <thead>
                                                    <tr>
                                                        <th style="width: 40px;">No</th>
                                                        <th>Prosedur Pengolahan</th>
                                                        <th style="width: 160px;">T / t / V</th>
                                                        <th style="width: 150px;">Status</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @forelse($procedures as $proc)
                                                        @php
                                                            $procStatus = $proc->procedure_status ?? 'pending';
                                                            $procLabels = [
                                                                'pending' => 'Belum Dikerjakan',
                                                                'in_progress' => 'Sedang Dikerjakan',
                                                                'done' => 'Sudah Dikerjakan',
                                                            ];
                                                        @endphp
                                                        <tr>
                                                            <td>{{ $proc->step_no }}</td>
                                                            <td>{{ $proc->description }}</td>
                                                            <td>
                                                                T: {{ $proc->temp ?? '-' }}<br>
                                                                t: {{ $proc->waktu ?? '-' }}<br>
                                                                V: {{ $proc->speed ?? '-' }}
                                                            </td>
                                                            <td>
                                                                <span
                                                                    class="status-badge {{ $procStatus === 'done' ? 'success' : ($procStatus === 'in_progress' ? 'info' : 'default') }}">
                                                                    {{ $procLabels[$procStatus] }}
                                                                </span>
                                                            </td>
                                                        </tr>
                                                    @empty
                                                        <tr>
                                                            <td colspan="4" class="text-muted text-center">Tidak ada
                                                                data prosedur.</td>
                                                        </tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>

                                        <div class="card" style="margin-bottom: 24px;">
                                            <div class="card-title">
                                                <span>Prosedur Tambahan / Perbaikan</span>
                                                @if ($canEditSteps)
                                                    <button type="button" class="action-btn sm btn-tambah-prosedur"
                                                        style="background:#ffffff; color:#00a995; border:1px solid #00a995;">
                                                        <i class="fa fa-plus"></i> Tambah Prosedur
                                                    </button>
                                                @endif
                                            </div>
                                            <table class="table-custom" style="font-size: 13px;">
                                                <thead>
                                                    <tr>
                                                        <th style="width: 40px;">No</th>
                                                        <th style="width: 100px;">Tipe</th>
                                                        <th>Prosedur</th>
                                                        <th style="width: 160px;">T / t / V</th>
                                                        @if ($canEditSteps)
                                                            <th style="width: 160px;">Aksi</th>
                                                        @endif
                                                    </tr>
                                                </thead>
                                                <tbody id="tambahan-prosedur-tbody">
                                                    @forelse($mixing->tambahanProsedur as $tp)
                                                        <tr id="tambahan-prosedur-row-{{ $tp->id }}">
                                                            <td>{{ $tp->step_no }}</td>
                                                            <td>
                                                                <span
                                                                    class="status-badge {{ $tp->type === 'tambah' ? 'success' : 'warning' }}">
                                                                    {{ $tp->type === 'tambah' ? 'Tambah' : 'Perbaiki' }}
                                                                </span>
                                                            </td>
                                                            <td>{{ $tp->description }}</td>
                                                            <td>
                                                                T: {{ $tp->temp !== null ? $fmt($tp->temp) : '-' }}<br>
                                                                t: {{ $tp->waktu !== null ? $fmt($tp->waktu) : '-' }}<br>
                                                                V: {{ $tp->speed !== null ? $fmt($tp->speed) : '-' }}
                                                            </td>
                                                            @if ($canEditSteps)
                                                                <td>
                                                                    <div style="display:flex; gap:8px;">
                                                                        <button type="button"
                                                                            class="action-btn secondary sm btn-edit-tambahan-prosedur"
                                                                            data-id="{{ $tp->id }}"
                                                                            data-type="{{ $tp->type }}"
                                                                            data-step-no="{{ $tp->step_no }}"
                                                                            data-original-procedure-id="{{ $tp->original_procedure_id }}"
                                                                            data-description="{{ $tp->description }}"
                                                                            data-temp="{{ $tp->temp }}"
                                                                            data-waktu="{{ $tp->waktu }}"
                                                                            data-speed="{{ $tp->speed }}">
                                                                            <i class="fa fa-edit"></i> Edit
                                                                        </button>
                                                                        <form method="POST"
                                                                            action="{{ route('ppic.mixing.hapus-prosedur', [$item->id, $tp->id]) }}"
                                                                            onsubmit="return confirm('Hapus prosedur tambahan ini?');">
                                                                            @csrf
                                                                            <button type="submit"
                                                                                class="action-btn danger sm">
                                                                                <i class="fa fa-trash"></i> Hapus
                                                                            </button>
                                                                        </form>
                                                                    </div>
                                                                </td>
                                                            @endif
                                                        </tr>
                                                    @empty
                                                        <tr id="tambahan-prosedur-empty-row">
                                                            <td colspan="{{ $canEditSteps ? '5' : '4' }}"
                                                                class="text-muted text-center">Belum ada prosedur tambahan
                                                                / perbaikan.</td>
                                                        </tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>

                                    <div role="tabpanel" class="tab-pane" id="s3-catatan">
                                        <div class="card">
                                            <div class="card-title">
                                                <div style="display: flex; align-items: center; gap: 8px;">
                                                    <i class="fa fa-file-text"></i>
                                                    Catatan Produksi
                                                </div>
                                            </div>

                                            @if ($canEditSteps)
                                                <div style="margin-bottom: 20px;">
                                                    <input type="hidden" id="catatan_id">
                                                    <div class="form-group">
                                                        <textarea name="note" id="catatan_note" class="form-input" rows="3"
                                                            placeholder="Tulis catatan produksi..."></textarea>
                                                    </div>
                                                    <div style="font-size: 12px; color: #6b7280;">
                                                        Catatan akan tersimpan otomatis saat klik "Selesaikan Proses".
                                                    </div>
                                                </div>
                                            @endif

                                            <div id="catatan-list" style="max-height: 400px; overflow-y: auto;">
                                                @if ($mixing->catatan->isNotEmpty())
                                                    @foreach ($mixing->catatan->sortByDesc('created_at') as $cat)
                                                        <div class="well-custom" id="catatan-row-{{ $cat->id }}">
                                                            <div class="well-meta"
                                                                style="display: flex; justify-content: space-between; align-items: center;">
                                                                <span>
                                                                    <i class="fa fa-clock-o"
                                                                        style="margin-right: 4px;"></i>
                                                                    {{ $cat->created_at->format('d/m/Y H:i') }} oleh
                                                                    {{ $cat->creator?->name ?? '-' }}
                                                                </span>
                                                                @if ($canEditSteps)
                                                                    <div style="display: flex; gap: 8px;">
                                                                        <button type="button"
                                                                            class="action-btn secondary sm btn-edit-catatan"
                                                                            data-id="{{ $cat->id }}"
                                                                            data-note="{{ $cat->note }}">
                                                                            <i class="fa fa-edit"></i> Edit
                                                                        </button>
                                                                        <form method="POST"
                                                                            action="{{ route('ppic.mixing.hapus-catatan', [$item->id, $cat->id]) }}"
                                                                            class="hapus-catatan-form"
                                                                            onsubmit="return confirm('Hapus catatan ini?');">
                                                                            @csrf
                                                                            <button type="submit"
                                                                                class="action-btn danger sm">
                                                                                <i class="fa fa-trash"></i> Hapus
                                                                            </button>
                                                                        </form>
                                                                    </div>
                                                                @endif
                                                            </div>
                                                            <div class="well-content">{{ $cat->note }}</div>
                                                        </div>
                                                    @endforeach
                                                @else
                                                    <p class="text-muted" style="text-align: center; padding: 20px;">Belum
                                                        ada catatan.</p>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                @if ($canEditSteps)
                                    <div class="step-nav"
                                        style="margin-top: 24px; text-align: right; display: flex; justify-content: space-between; align-items: center;">
                                        <div style="display: flex; gap: 12px;">
                                            <form method="POST"
                                                action="{{ route('ppic.mixing.advance-step', $item->id) }}"
                                                style="display: inline;">
                                                @csrf
                                                <input type="hidden" name="step" value="1">
                                                <button type="submit" class="action-btn secondary">
                                                    <i class="fa fa-arrow-left"></i>
                                                    Kembali ke Step 1
                                                </button>
                                            </form>
                                            <form method="POST"
                                                action="{{ route('ppic.mixing.advance-step', $item->id) }}"
                                                style="display: inline;">
                                                @csrf
                                                <input type="hidden" name="step" value="2">
                                                <button type="submit" class="action-btn secondary">
                                                    <i class="fa fa-arrow-left"></i>
                                                    Kembali ke Step 2
                                                </button>
                                            </form>
                                        </div>
                                        @if ($mixing->status === 'proses' || ($mixing->status === 'revisi' && $revisionStarted))
                                            <form method="POST" action="{{ route('ppic.mixing.selesai', $item->id) }}"
                                                style="display: inline;" id="selesai-form"
                                                onsubmit="return confirm('Selesaikan proses mixing? Status akan berubah menjadi Cek QC.');">
                                                @csrf
                                                <input type="hidden" name="catatan_id" id="selesai_catatan_id">
                                                <input type="hidden" name="note" id="selesai_note">
                                                <button type="submit" class="action-btn success">
                                                    <i class="fa fa-check"></i>
                                                    Selesaikan Proses
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @else
            <!-- No Mixing Yet -->
            <div class="row">
                <div class="col-md-12">
                    <div class="card" style="text-align: center; padding: 60px 24px;">
                        <div
                            style="width: 80px; height: 80px; border-radius: 50%; background: #dbeafe; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 16px;">
                            <i class="fa fa-play-circle" style="font-size: 40px; color: #1e40af;"></i>
                        </div>
                        <h3 style="font-size: 20px; font-weight: 700; color: #111827; margin: 0 0 8px 0;">Mulai Proses
                            Mixing</h3>
                        <p style="font-size: 14px; color: #6b7280; margin: 0 0 24px 0;">Tekan tombol di bawah untuk memulai
                            proses mixing produksi</p>
                        <div style="display: flex; justify-content: center; gap: 12px;">
                            <a href="{{ route('ppic.mixing.index') }}" class="action-btn secondary">
                                <i class="fa fa-arrow-left"></i>
                                Kembali
                            </a>
                            <form method="POST" action="{{ route('ppic.mixing.start', $item->id) }}"
                                style="display: inline;">
                                @csrf
                                <button type="submit" class="action-btn primary">
                                    <i class="fa fa-play"></i>
                                    Mulai Proses
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- Modal Bahan Baku Tambahan --}}
    <div class="modal fade" id="modalTambahanBahan" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <form method="POST" action="{{ route('ppic.mixing.tambah-bahan-baku', $item->id) }}"
                id="tambahan-bahan-form">
                @csrf
                <input type="hidden" name="tambahan_bahan_baku_id" id="tambahan_bahan_baku_id">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title" id="modal-tambahan-bahan-title">Tambah Bahan Baku Tambahan</h4>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label class="info-label">Batch Bahan Baku</label>
                            <select name="stock_id" id="additional_stock_id" class="form-input searchable-stock-select"
                                required>
                                <option value="">-- Pilih Batch --</option>
                                @foreach ($availableAdditionalStocks as $stock)
                                    @php
                                        $stockIngredientName =
                                            $stock->ingredientTechnical?->ingredientMaster?->name ??
                                            ($stock->ingredientTechnical?->ingredient_name ?? '-');
                                        $stockLabel =
                                            $stock->batch_number .
                                            ' - ' .
                                            $stockIngredientName .
                                            ' (Avail: ' .
                                            $fmt($stock->qty_available) .
                                            ' ' .
                                            ($stock->uom?->symbol ?? '') .
                                            ')';
                                    @endphp
                                    <option value="{{ $stock->id }}"
                                        data-ingredient-name="{{ $stockIngredientName }}"
                                        data-batch-number="{{ $stock->batch_number }}">
                                        {{ $stockLabel }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="info-label">Nama Bahan Baku</label>
                            <div class="auto-fill-box" id="additional_ingredient_name">Pilih batch terlebih dahulu</div>
                        </div>
                        <div class="form-group">
                            <label class="info-label">Persentase (%)</label>
                            <input type="number" step="0.001" name="percentage" id="additional_percentage"
                                class="form-input" required>
                        </div>
                        <div class="form-group">
                            <label class="info-label">Qty Ditambahkan ({{ $prodUom }})</label>
                            <input type="number" step="0.001" name="qty_added" id="additional_qty_added"
                                class="form-input" required>
                        </div>
                        <div id="tambahan-bahan-feedback" style="font-size:12px;color:#6b7280;"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="action-btn secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="action-btn primary" id="btn-submit-bahan">
                            <i class="fa fa-plus"></i> Simpan Bahan Baku
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Prosedur Tambahan --}}
    <div class="modal fade" id="modalTambahanProsedur" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <form method="POST" action="{{ route('ppic.mixing.tambah-prosedur', $item->id) }}"
                id="tambahan-prosedur-form">
                @csrf
                <input type="hidden" name="tambahan_prosedur_id" id="tambahan_prosedur_id">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title" id="modal-tambahan-prosedur-title">Tambah Prosedur</h4>
                    </div>
                    <div class="modal-body">
                        <div class="modal-grid-3"
                            style="display: grid; grid-template-columns: 120px 120px 1fr; gap: 12px;">
                            <div class="form-group">
                                <label class="info-label">Tipe</label>
                                <select name="type" id="tambahan_prosedur_type" class="form-input" required>
                                    <option value="tambah">Tambah</option>
                                    <option value="perbaiki">Perbaiki</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="info-label">Step No</label>
                                <input type="number" name="step_no" id="tambahan_prosedur_step_no" class="form-input"
                                    required min="1">
                            </div>
                            <div class="form-group">
                                <label class="info-label">Prosedur Asli (jika perbaiki)</label>
                                <select name="original_procedure_id" id="tambahan_prosedur_original_procedure_id"
                                    class="form-input">
                                    <option value="">-- Pilih --</option>
                                    @foreach ($procedures as $proc)
                                        <option value="{{ $proc->id }}">{{ $proc->step_no }}.
                                            {{ Str::limit($proc->description, 50) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="modal-proc-grid"
                            style="display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:12px;">
                            <div class="form-group">
                                <label class="info-label">T (Temperatur)</label>
                                <input type="number" step="0.001" name="temp" id="tambahan_prosedur_temp"
                                    class="form-input" placeholder="Temperatur">
                            </div>
                            <div class="form-group">
                                <label class="info-label">t (Waktu)</label>
                                <input type="number" step="0.001" name="waktu" id="tambahan_prosedur_waktu"
                                    class="form-input" placeholder="Waktu">
                            </div>
                            <div class="form-group">
                                <label class="info-label">V (Kecepatan)</label>
                                <input type="number" step="0.001" name="speed" id="tambahan_prosedur_speed"
                                    class="form-input" placeholder="Kecepatan">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="info-label">Deskripsi</label>
                            <textarea name="description" id="tambahan_prosedur_description" class="form-input" rows="2" required></textarea>
                        </div>
                        <div id="tambahan-prosedur-feedback" style="font-size:12px; color:#6b7280;"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="action-btn secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="action-btn primary" id="btn-submit-prosedur">
                            <i class="fa fa-save"></i> Simpan
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Tunda --}}
    <div class="modal fade" id="modalTunda" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <form method="POST" action="{{ route('ppic.mixing.pending', $item->id) }}">
                @csrf
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Tunda Proses Mixing</h4>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Alasan Penundaan <span style="color:red;">*</span></label>
                            <textarea name="note" class="form-control" rows="3" placeholder="Masukkan alasan penundaan..." required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning"><i class="fa fa-pause"></i> Tunda Proses</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
@push('styles')
    <style>
        :root {
            --ppic-primary: #00a995;
            --ppic-primary-hover: #008f7f;
            --ppic-primary-soft: rgba(0, 169, 149, 0.12);
        }

        body {
            background-color: #f7f8fc;
        }

        .status-card {
            background: white;
            border-radius: 12px;
            padding: 16px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
        }

        .info-item {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .info-label {
            font-size: 12px;
            color: #6b7280;
            font-weight: 500;
        }

        .info-value {
            font-size: 14px;
            color: #111827;
            font-weight: 600;
        }

        .step-indicator {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 24px;
            gap: 0;
        }

        .step-item {
            display: flex;
            align-items: center;
            cursor: {{ $canEditSteps ? 'pointer' : 'default' }};
        }

        .step-circle {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 16px;
            border: 2px solid #e5e7eb;
            background: white;
            color: #9ca3af;
            flex-shrink: 0;
        }

        .step-circle.active {
            border-color: var(--ppic-primary);
            background: var(--ppic-primary);
            color: white;
        }

        .step-circle.completed {
            border-color: var(--ppic-primary);
            background: var(--ppic-primary);
            color: white;
        }

        .step-label {
            margin-left: 8px;
            font-size: 13px;
            font-weight: 600;
            color: #9ca3af;
            white-space: nowrap;
        }

        .step-label.active {
            color: var(--ppic-primary);
        }

        .step-label.completed {
            color: var(--ppic-primary);
        }

        .step-connector {
            width: 80px;
            height: 3px;
            background: #e5e7eb;
            margin: 0 16px;
            border-radius: 2px;
        }

        .step-connector.completed {
            background: var(--ppic-primary);
        }

        .step-connector.active {
            background: var(--ppic-primary);
        }

        .step-body {
            min-height: 400px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
            padding: 24px;
        }

        .action-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
        }

        .action-btn.sm {
            padding: 7px 12px;
            border-radius: 8px;
            font-size: 12px;
        }

        .segmented {
            display: inline-flex;
            gap: 8px;
            flex-wrap: wrap;
            align-items: center;
        }

        .seg-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 7px 10px;
            border-radius: 10px;
            border: 1px solid #e5e7eb;
            background: #fff;
            color: #6b7280;
            font-weight: 700;
            font-size: 12px;
            line-height: 1;
            cursor: pointer;
            transition: all 0.2s;
            min-width: 140px;
        }

        .seg-btn:hover {
            background: #f9fafb;
        }

        .seg-btn.active {
            background: var(--ppic-primary);
            border-color: var(--ppic-primary);
            color: #fff;
            box-shadow: 0 6px 16px rgba(0, 169, 149, 0.18);
        }

        .seg-btn.danger.active {
            background: #ef4444;
            border-color: #ef4444;
            color: #fff;
            box-shadow: 0 6px 16px rgba(239, 68, 68, 0.18);
        }

        .bb-single-btn {
            min-width: 170px;
        }

        .bb-single-btn.pending {
            background: #fff7ed;
            border-color: #fed7aa;
            color: #c2410c;
        }

        .bb-single-btn.accepted {
            background: #ecfdf5;
            border-color: #a7f3d0;
            color: #047857;
        }

        .proc-input-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
        }

        .proc-input-item {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .proc-input-item span {
            font-size: 11px;
            color: #6b7280;
            font-weight: 600;
        }

        .auto-fill-box {
            min-height: 40px;
            display: flex;
            align-items: center;
            padding: 10px 14px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            background: #f9fafb;
            color: #374151;
            font-size: 14px;
            font-weight: 600;
        }

        .proc-single-btn {
            min-width: 180px;
            justify-content: center;
        }

        .proc-single-btn.pending {
            background: #fff7ed;
            border: 1px solid #fed7aa;
            color: #c2410c;
        }

        .proc-single-btn.in-progress {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1d4ed8;
        }

        .proc-single-btn.done {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #047857;
            cursor: default;
        }

        .action-btn.primary {
            background: var(--ppic-primary);
            color: white;
        }

        .action-btn.primary:hover {
            background: var(--ppic-primary-hover);
        }

        .action-btn.secondary {
            background: white;
            color: #374151;
            border: 1px solid #e5e7eb;
        }

        .action-btn.secondary:hover {
            background: #f9fafb;
        }

        .action-btn.warning {
            background: #f59e0b;
            color: white;
        }

        .action-btn.warning:hover {
            background: #d97706;
        }

        .action-btn.success {
            background: #10b981;
            color: white;
        }

        .action-btn.success:hover {
            background: #059669;
        }

        .action-btn.danger {
            background: #ef4444;
            color: white;
        }

        .action-btn.danger:hover {
            background: #dc2626;
        }

        .nav-tabs-custom {
            border: none;
            margin-bottom: 18px;
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .nav-tabs-custom>li>a {
            border: 1px solid #d1d5db;
            border-radius: 10px;
            padding: 9px 16px;
            background: #ffffff;
            color: #374151;
            font-weight: 600;
            font-size: 13px;
            margin-right: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            min-height: 38px;
            line-height: 1;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
            cursor: pointer;
            transition: all 0.15s ease;
            user-select: none;
        }

        .nav-tabs-custom>li>a i {
            font-size: 13px;
        }

        .nav-tabs-custom>li>a:hover {
            background: #eef2f7;
            border-color: var(--ppic-primary);
            color: var(--ppic-primary);
            box-shadow: 0 2px 6px rgba(0, 169, 149, 0.15);
            transform: translateY(-1px);
        }

        .nav-tabs-custom>li>a:active {
            transform: translateY(0);
            box-shadow: none;
        }

        .nav-tabs-custom>li.active>a,
        .nav-tabs-custom>li.active>a:hover,
        .nav-tabs-custom>li.active>a:focus {
            background: var(--ppic-primary);
            color: white !important;
            border-color: var(--ppic-primary);
            box-shadow: 0 4px 12px rgba(0, 169, 149, 0.3);
        }

        .table-custom {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }

        .table-custom thead th {
            background: #f9fafb;
            padding: 10px 14px;
            text-align: left;
            font-size: 12px;
            font-weight: 600;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .table-custom thead th:first-child {
            border-top-left-radius: 8px;
        }

        .table-custom thead th:last-child {
            border-top-right-radius: 8px;
        }

        .table-custom tbody td {
            padding: 10px 14px;
            font-size: 14px;
            color: #111827;
            border-bottom: 1px solid #f3f4f6;
        }

        .table-custom tbody tr:last-child td {
            border-bottom: none;
        }

        .table-custom tbody tr:hover {
            background: #f9fafb;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-badge.default {
            background: #f3f4f6;
            color: #6b7280;
        }

        .status-badge.success {
            background: #d1fae5;
            color: #065f46;
        }

        .status-badge.warning {
            background: #fef3c7;
            color: #92400e;
        }

        .status-badge.info {
            background: #dbeafe;
            color: #1e40af;
        }

        .status-badge.primary {
            background: #d1fae5;
            color: #065f46;
        }

        .status-badge.danger {
            background: #fee2e2;
            color: #991b1b;
        }

        .btn-check {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 8px;
            border: 2px solid #e5e7eb;
            background: white;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-check.checked {
            background: var(--ppic-primary);
            border-color: var(--ppic-primary);
            color: white;
        }

        .form-input {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.2s;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--ppic-primary);
            box-shadow: 0 0 0 3px var(--ppic-primary-soft);
        }

        .two-col-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
        }

        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
            padding: 20px;
        }

        .card-title {
            font-size: 16px;
            font-weight: 700;
            color: #ffffff;
            margin: -20px -20px 20px -20px;
            padding: 16px 20px;
            background: #00a995;
            border-radius: 12px 12px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .well-custom {
            background: #f9fafb;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 12px;
        }

        .well-meta {
            font-size: 12px;
            color: #6b7280;
            margin-bottom: 8px;
        }

        .well-content {
            font-size: 14px;
            color: #111827;
        }

        /* ===== Responsive (tablet & mobile) ===== */
        @media (max-width: 991.98px) {
            .info-grid {
                grid-template-columns: repeat(2, 1fr) !important;
            }

            .two-col-grid {
                grid-template-columns: 1fr !important;
                gap: 16px;
            }
        }

        @media (max-width: 767.98px) {
            .card {
                padding: 16px;
            }

            .card-title {
                margin: -16px -16px 16px -16px;
                padding: 14px 16px;
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }

            .card-title>div {
                flex-wrap: wrap;
                justify-content: flex-start;
            }

            .info-grid {
                grid-template-columns: 1fr !important;
                gap: 12px;
            }

            .info-value {
                word-break: break-word;
            }

            .table-custom,
            .table.table-bordered {
                display: block;
                width: 100%;
                overflow-x: auto;
                white-space: nowrap;
            }

            .segmented {
                gap: 8px;
            }

            .seg-btn,
            .bb-single-btn,
            .proc-single-btn {
                min-width: 0;
            }

            .action-btn {
                padding: 9px 14px;
            }

            .step-nav {
                flex-direction: column;
                align-items: stretch !important;
                justify-content: center !important;
                gap: 10px !important;
            }

            .step-nav form,
            .step-nav .action-btn {
                width: 100%;
                justify-content: center;
            }

            .step-nav>div {
                flex-wrap: wrap;
                gap: 10px;
                justify-content: center;
            }

            .well-meta {
                flex-wrap: wrap;
                gap: 8px;
            }

            .modal-grid-3,
            .modal-proc-grid {
                grid-template-columns: 1fr !important;
            }
        }
    </style>
@endpush

@push('scripts')
    <script>
        $(document).ready(function() {
            var deleteTambahanBaseUrl = @json(route('ppic.mixing.hapus-bahan-baku', [$item->id, '__ID__']));
            var deleteTambahanProsedurBaseUrl = @json(route('ppic.mixing.hapus-prosedur', [$item->id, '__ID__']));
            var canEditTambahan = @json($canEditSteps);

            function escapeHtml(value) {
                return $('<div>').text(value == null ? '' : value).html();
            }

            function escapeAttr(value) {
                return escapeHtml(value).replace(/"/g, '&quot;').replace(/'/g, '&#39;');
            }

            function updateAdditionalIngredientName() {
                var selected = $('#additional_stock_id option:selected');
                var ingredientName = selected.data('ingredient-name') || 'Pilih batch terlebih dahulu';
                $('#additional_ingredient_name').text(ingredientName);
            }

            function initAdditionalStockSelect() {
                if ($.fn.select2) {
                    $('#additional_stock_id').select2({
                        width: '100%',
                        placeholder: '-- Pilih Batch --',
                        allowClear: true,
                        dropdownParent: $('#modalTambahanBahan')
                    });
                }
            }

            function updateTambahanRowNumbers() {
                $('#tambahan-bahan-tbody tr').not('#tambahan-bahan-empty-row').each(function(index) {
                    $(this).find('td:first').text(index + 1);
                });
            }

            function buildTambahanProsedurRow(item) {
                var badgeClass = item.type === 'tambah' ? 'success' : 'warning';
                var aksiHtml = '';

                if (canEditTambahan) {
                    var deleteUrl = deleteTambahanProsedurBaseUrl.replace('__ID__', item.id);
                    aksiHtml = `
                <td>
                    <div style="display:flex; gap:8px;">
                        <button type="button"
                            class="action-btn secondary sm btn-edit-tambahan-prosedur"
                            data-id="${item.id}"
                            data-type="${escapeAttr(item.type)}"
                            data-step-no="${item.step_no}"
                            data-description="${escapeAttr(item.description)}"
                            data-temp="${item.temp}"
                            data-waktu="${item.waktu}"
                            data-speed="${item.speed}"
                        >
                            <i class="fa fa-edit"></i> Edit
                        </button>
                        <form method="POST" action="${deleteUrl}" onsubmit="return confirm('Hapus prosedur tambahan ini?');">
                            <input type="hidden" name="_token" value="{{ csrf_token() }}">
                            <button type="submit" class="action-btn danger sm">
                                <i class="fa fa-trash"></i> Hapus
                            </button>
                        </form>
                    </div>
                </td>
            `;
                }

                return `
            <tr id="tambahan-prosedur-row-${item.id}">
                <td>${escapeHtml(item.step_no)}</td>
                <td>
                    <span class="status-badge ${badgeClass}">
                        ${escapeHtml(item.type_text)}
                    </span>
                </td>
                <td>${escapeHtml(item.description)}</td>
                <td>
                    T: ${escapeHtml(item.temp_text)}<br>
                    t: ${escapeHtml(item.waktu_text)}<br>
                    V: ${escapeHtml(item.speed_text)}
                </td>
                ${aksiHtml}
            </tr>
        `;
            }

            function buildTambahanRow(item) {
                var aksiHtml = '';

                if (canEditTambahan) {
                    var deleteUrl = deleteTambahanBaseUrl.replace('__ID__', item.id);
                    aksiHtml = `
                <td>
                    <div style="display:flex; gap:8px;">
                        <button type="button"
                            class="action-btn secondary sm btn-edit-tambahan-bahan"
                            data-id="${item.id}"
                            data-stock-id="${item.stock_id || ''}"
                            data-ingredient-name="${escapeAttr(item.ingredient_name)}"
                            data-percentage="${item.percentage}"
                            data-qty-added="${item.qty_added}"
                        >
                            <i class="fa fa-edit"></i> Edit
                        </button>
                        <form method="POST" action="${deleteUrl}" onsubmit="return confirm('Hapus bahan baku tambahan ini?');">
                            <input type="hidden" name="_token" value="{{ csrf_token() }}">
                            <button type="submit" class="action-btn danger sm">
                                <i class="fa fa-trash"></i> Hapus
                            </button>
                        </form>
                    </div>
                </td>
            `;
                }

                return `
            <tr id="tambahan-bahan-row-${item.id}">
                <td></td>
                <td>${escapeHtml(item.ingredient_name)}</td>
                <td>${escapeHtml(item.batch_no)}</td>
                <td>${escapeHtml(item.percentage_text)}</td>
                <td>${escapeHtml(item.qty_added_text)} {{ $prodUom }}</td>
                ${aksiHtml}
            </tr>
        `;
            }

            function resetTambahanBahanForm() {
                $('#tambahan_bahan_baku_id').val('');
                $('#additional_stock_id').val('').trigger('change');
                $('#additional_percentage').val('');
                $('#additional_qty_added').val('');
                $('#additional_ingredient_name').text('Pilih batch terlebih dahulu');
                $('#btn-submit-bahan').html('<i class="fa fa-plus"></i> Simpan Bahan Baku');
                $('#tambahan-bahan-feedback').text('');
                $('#modal-tambahan-bahan-title').text('Tambah Bahan Baku Tambahan');
            }

            function resetTambahanProsedurForm() {
                var form = $('#tambahan-prosedur-form');
                form.trigger('reset');
                $('#tambahan_prosedur_id').val('');
                $('#btn-submit-prosedur').html('<i class="fa fa-save"></i> Simpan');
                $('#tambahan-prosedur-feedback').text('');
                $('#modal-tambahan-prosedur-title').text('Tambah Prosedur');
            }

            $(document).on('click', '.bb-set', function() {
                var btn = $(this);
                var group = btn.closest('.bb-status');
                if (!group.length) return;

                var url = group.data('url');
                var id = group.data('id');
                var checkDetailId = group.data('check-detail-id');
                var isCheckedNow = String(group.data('checked')) === '1';
                var value = isCheckedNow ? 0 : 1;
                var groups = $('.bb-status[data-id="' + id + '"]');

                var origHtml = group.find('button').html();
                var loadingHtml = '<i class="fa fa-spinner fa-spin"></i> Menyimpan...';
                groups.find('button').prop('disabled', true).html(loadingHtml);

                $.ajax({
                    url: url,
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        bahan_baku_id: id,
                        is_checked: value
                    },
                    success: function(res) {
                        var isChecked = !!res.is_checked;
                        groups.data('checked', isChecked ? '1' : '0');
                        groups.each(function() {
                            $(this).find('.bb-set')
                                .removeClass('pending accepted')
                                .addClass(isChecked ? 'accepted' : 'pending')
                                .text(isChecked ? 'Sudah Diterima' : 'Belum Diterima');
                        });

                        if (checkDetailId) {
                            var badge = $('span.status-badge[data-check-detail-id="' +
                                checkDetailId + '"]');
                            badge.removeClass('success default').addClass(isChecked ?
                                'success' : 'default').text(isChecked ? 'Sudah' : 'Belum');
                        }
                    },
                    error: function() {
                        alert('Gagal memperbarui status pengecekan.');
                        groups.find('button').html(origHtml);
                    },
                    complete: function() {
                        groups.find('button').prop('disabled', false);
                    }
                });
            });

            $('#additional_stock_id').on('change', updateAdditionalIngredientName);

            $(document).on('click', '.btn-tambah-bahan-baku', function() {
                resetTambahanBahanForm();
                $('#modalTambahanBahan').modal('show');
            });

            $(document).on('click', '.btn-edit-tambahan-bahan', function() {
                var btn = $(this);

                $('#tambahan_bahan_baku_id').val(btn.data('id') || '');
                $('#additional_stock_id').val(String(btn.data('stock-id') || '')).trigger('change');
                $('#additional_percentage').val(btn.data('percentage') || '');
                $('#additional_qty_added').val(btn.data('qty-added') || '');
                $('#additional_ingredient_name').text(btn.data('ingredient-name') ||
                    'Pilih batch terlebih dahulu');
                $('#btn-submit-bahan').html('<i class="fa fa-save"></i> Update Bahan Baku');
                $('#modal-tambahan-bahan-title').text('Edit Bahan Baku Tambahan');

                $('#modalTambahanBahan').modal('show');
            });

            $('#modalTambahanBahan').on('hidden.bs.modal', function() {
                resetTambahanBahanForm();
            });

            $(document).on('click', '.btn-tambah-prosedur', function() {
                resetTambahanProsedurForm();
                $('#modalTambahanProsedur').modal('show');
            });

            $(document).on('click', '.btn-edit-tambahan-prosedur', function() {
                var btn = $(this);

                $('#tambahan_prosedur_id').val(btn.data('id') || '');
                $('#tambahan_prosedur_type').val(btn.data('type') || 'tambah');
                $('#tambahan_prosedur_step_no').val(btn.data('step-no') || '');
                $('#tambahan_prosedur_original_procedure_id').val(btn.data('original-procedure-id') || '');
                $('#tambahan_prosedur_description').val(btn.data('description') || '');
                $('#tambahan_prosedur_temp').val(btn.data('temp') || '');
                $('#tambahan_prosedur_waktu').val(btn.data('waktu') || '');
                $('#tambahan_prosedur_speed').val(btn.data('speed') || '');
                $('#btn-submit-prosedur').html('<i class="fa fa-save"></i> Update Prosedur');
                $('#modal-tambahan-prosedur-title').text('Edit Prosedur Tambahan');

                $('#modalTambahanProsedur').modal('show');
            });

            $('#modalTambahanProsedur').on('hidden.bs.modal', function() {
                resetTambahanProsedurForm();
            });

            $('#tambahan-bahan-form').on('submit', function(e) {
                e.preventDefault();

                var form = $(this);
                var submitBtn = $('#btn-submit-bahan');
                var feedback = $('#tambahan-bahan-feedback');

                submitBtn.prop('disabled', true);
                feedback.css('color', '#6b7280').text('Menyimpan bahan baku...');

                $.ajax({
                    url: form.attr('action'),
                    method: 'POST',
                    data: form.serialize(),
                    success: function(res) {
                        if (!res || !res.item) {
                            feedback.css('color', '#dc2626').text(
                                'Gagal memproses respons server.');
                            return;
                        }

                        $('#tambahan-bahan-empty-row').remove();

                        var rowHtml = buildTambahanRow(res.item);
                        var existingRow = $('#tambahan-bahan-row-' + res.item.id);

                        if (existingRow.length) {
                            existingRow.replaceWith(rowHtml);
                        } else {
                            $('#tambahan-bahan-tbody').append(rowHtml);
                        }

                        updateTambahanRowNumbers();
                        resetTambahanBahanForm();
                        $('#modalTambahanBahan').modal('hide');
                        feedback.css('color', '#047857').text(res.message ||
                            'Bahan baku berhasil disimpan.');
                    },
                    error: function(xhr) {
                        var message = 'Gagal menyimpan bahan baku tambahan.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            message = xhr.responseJSON.message;
                        }
                        feedback.css('color', '#dc2626').text(message);
                    },
                    complete: function() {
                        submitBtn.prop('disabled', false);
                    }
                });
            });

            $('#tambahan-prosedur-form').on('submit', function(e) {
                e.preventDefault();

                var form = $(this);
                var submitBtn = $('#btn-submit-prosedur');
                var feedback = $('#tambahan-prosedur-feedback');

                submitBtn.prop('disabled', true);
                feedback.css('color', '#6b7280').text('Menyimpan prosedur...');

                $.ajax({
                    url: form.attr('action'),
                    method: 'POST',
                    data: form.serialize(),
                    success: function(res) {
                        if (!res || !res.item) {
                            feedback.css('color', '#dc2626').text(
                                'Gagal memproses respons server.');
                            return;
                        }

                        $('#tambahan-prosedur-empty-row').remove();

                        var rowHtml = buildTambahanProsedurRow(res.item);
                        var existingRow = $('#tambahan-prosedur-row-' + res.item.id);

                        if (existingRow.length) {
                            existingRow.replaceWith(rowHtml);
                        } else {
                            $('#tambahan-prosedur-tbody').prepend(rowHtml);
                        }

                        resetTambahanProsedurForm();
                        $('#modalTambahanProsedur').modal('hide');
                        feedback.css('color', '#047857').text(res.message ||
                            'Prosedur berhasil disimpan.');
                    },
                    error: function(xhr) {
                        var message = 'Gagal menyimpan prosedur tambahan.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            message = xhr.responseJSON.message;
                        }
                        feedback.css('color', '#dc2626').text(message);
                    },
                    complete: function() {
                        submitBtn.prop('disabled', false);
                    }
                });
            });

            // Catatan handlers
            $(document).on('click', '.btn-edit-catatan', function() {
                var btn = $(this);

                $('#catatan_id').val(btn.data('id') || '');
                $('#catatan_note').val(btn.data('note') || '');
                $('#catatan_note').focus();
            });

            $('#selesai-form').on('submit', function() {
                $('#selesai_catatan_id').val($('#catatan_id').val() || '');
                $('#selesai_note').val($('#catatan_note').val() || '');
            });

            $(document).on('submit', '.hapus-catatan-form', function(e) {
                e.preventDefault();

                var form = $(this);
                var row = form.closest('.well-custom');

                $.ajax({
                    url: form.attr('action'),
                    method: 'POST',
                    data: form.serialize(),
                    success: function(res) {
                        if (res.success) {
                            row.remove();

                            // Check if there are no more catatan
                            if ($('#catatan-list .well-custom').length === 0) {
                                $('#catatan-list').html(
                                    '<p class="text-muted" style="text-align: center; padding: 20px;">Belum ada catatan.</p>'
                                );
                            }
                        }
                    },
                    error: function(xhr) {
                        alert('Gagal menghapus catatan.');
                    }
                });
            });

            $(document).on('click', '.proc-single-btn', function() {
                var btn = $(this);
                var group = btn.closest('.proc-status');
                if (!group.length) return;

                var url = group.data('url');
                var trackingId = group.data('tracking-id');
                if (!trackingId) return;
                var currentStatus = btn.data('current-status');
                var nextStatus = currentStatus === 'pending' ? 'in_progress' : (currentStatus ===
                    'in_progress' ? 'done' : 'done');
                var row = btn.closest('tr');
                var temp = row.find('input[name="temp"]').val();
                var waktu = row.find('input[name="waktu"]').val();
                var speed = row.find('input[name="speed"]').val();

                var labels = {
                    pending: 'Belum Dikerjakan',
                    in_progress: 'Sedang Dikerjakan',
                    done: 'Sudah Dikerjakan'
                };

                var classes = 'pending in-progress done';

                var origHtml = btn.html();
                group.find('button').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');
                row.find('.proc-input').prop('disabled', true);

                $.ajax({
                    url: url,
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        tracking_id: trackingId,
                        procedure_status: nextStatus,
                        temp: temp,
                        waktu: waktu,
                        speed: speed
                    },
                    success: function(res) {
                        var status = res.procedure_status || nextStatus;

                        btn.removeClass(classes)
                            .addClass(status === 'in_progress' ? 'in-progress' : status)
                            .data('current-status', status)
                            .text(labels[status] || labels.pending);
                    },
                    error: function() {
                        alert('Gagal memperbarui status prosedur.');
                        btn.html(origHtml);
                    },
                    complete: function() {
                        group.find('button').prop('disabled', false);
                        row.find('.proc-input').prop('disabled', false);
                    },
                });
            });

            // Auto-save input T/t/V saat status prosedur = proses (in_progress)
            function saveProcedureInputs(input) {
                var row = input.closest('tr');
                var group = row.find('.proc-status');
                var btn = row.find('.proc-single-btn');
                if (!group.length) return;

                if (btn.data('current-status') !== 'in_progress') return;

                var url = group.data('url');
                var trackingId = group.data('tracking-id');
                if (!trackingId) return;

                var origHtml = btn.html();
                btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

                $.ajax({
                    url: url,
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        tracking_id: trackingId,
                        procedure_status: 'in_progress',
                        temp: row.find('input[name="temp"]').val(),
                        waktu: row.find('input[name="waktu"]').val(),
                        speed: row.find('input[name="speed"]').val()
                    },
                    error: function() {
                        alert('Gagal menyimpan input prosedur.');
                    },
                    complete: function() {
                        btn.prop('disabled', false).html(origHtml);
                    }
                });
            }

            var procInputTimers = {};

            $(document).on('input', '.proc-input', function() {
                var input = $(this);
                var row = input.closest('tr');
                var trackingId = row.find('.proc-status').data('tracking-id') || 'x';
                clearTimeout(procInputTimers[trackingId]);
                procInputTimers[trackingId] = setTimeout(function() {
                    saveProcedureInputs(input);
                }, 800);
            });

            $(document).on('change', '.proc-input', function() {
                var input = $(this);
                var row = input.closest('tr');
                var trackingId = row.find('.proc-status').data('tracking-id');
                clearTimeout(procInputTimers[trackingId || 'x']);
                saveProcedureInputs(input);
            });
            function getTabSlug(hash) {
                return (hash || '').replace(/^#(?:s\d)-/, '');
            }

            function getTabParam() {
                var m = window.location.search.match(/[?&]tab=([^&]*)/);
                return m ? decodeURIComponent(m[1]) : null;
            }

            function setTabParam(slug) {
                var base = window.location.href.split('?')[0];
                var params = new URLSearchParams(window.location.search);
                params.set('tab', slug);
                history.replaceState(null, '', base + '?' + params.toString());
            }

            function applyTabFromUrl() {
                var slug = getTabParam();
                if (!slug) return;
                var link = $('.nav-tabs-custom a[data-toggle="tab"]').filter(function() {
                    return getTabSlug(this.getAttribute('href')) === slug;
                }).first();
                if (link.length) {
                    link.tab('show');
                }
            }

            $(document).on('shown.bs.tab', '.nav-tabs-custom a[data-toggle="tab"]', function() {
                var slug = getTabSlug(this.getAttribute('href'));
                if (slug) {
                    setTabParam(slug);
                }
            });

            applyTabFromUrl();

            initAdditionalStockSelect();
            updateAdditionalIngredientName();
        });
    </script>
@endpush
