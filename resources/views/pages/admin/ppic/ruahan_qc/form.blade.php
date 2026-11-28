@extends('layouts.admin.app')
@section('title', $page)
@section('content')
@php
    $mode = $mode ?? 'create';
    $isEdit = !empty($ruahan) && $ruahan->exists;
    $isRecheck = $mode === 'recheck';
    $qcItems = $isEdit ? $ruahan->items->keyBy('check_point') : collect();
    $action = $isRecheck ? route('ppic.ruahan-qc.recheck-store', $ruahan->id) : ($isEdit ? route('ppic.ruahan-qc.update', $ruahan->id) : route('ppic.ruahan-qc.store'));
    $formTitle = $isRecheck ? 'Cek Ulang ' . $ruahan->qc_no : ($isEdit ? 'Edit ' . $ruahan->qc_no : 'Batch Baru');
@endphp
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading"><h3 class="panel-title">{{ $page }} - {{ $formTitle }}</h3></div>
            <div class="panel-body">
                @if($errors->any())
                    <div class="alert alert-danger"><ul style="margin:0;">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
                @endif
                @if($isRecheck)
                    <div class="alert alert-info"><i class="fa fa-refresh"></i> Cek ulang batch <strong>{{ $ruahan->batch_no }}</strong>: hasil cek saat ini akan diarsipkan ke riwayat, lalu 10 poin diperbarui di baris yang sama. Data batch/header dikunci.</div>
                @endif

                <form method="POST" action="{{ $action }}" id="ruahan-qc-form">
                    @csrf
                    @if($isEdit) @method('PUT') @endif

                    @php
                        $selectedBatch = old('batch_no', $ruahan->batch_no ?? '');
                        $selectedOption = $selectedOption ?? null;
                        $selectedFormula = $selectedOption['formula_no'] ?? '';
                    @endphp
                    <div class="row">
                        <div class="col-md-3">
                            @if($isRecheck)
                            <div class="form-group"><label>No. QC</label><input type="text" class="form-control" value="{{ $qcNo }}" disabled></div>
                            @else
                            <div class="form-group @error('qc_no') has-error @enderror"><label>No. QC *</label>
                                <input type="text" name="qc_no" class="form-control" value="{{ old('qc_no', $qcNo) }}" maxlength="50" required>
                                @error('qc_no')<span class="help-block">{{ $message }}</span>@enderror
                                <small class="text-muted">Terisi otomatis berurutan, boleh diubah.</small>
                            </div>
                            @endif
                        </div>
                        <div class="col-md-3">
                            <div class="form-group"><label>No Batch *</label>
                                @if($isRecheck)
                                <input type="text" class="form-control" value="{{ $ruahan->batch_no }}" disabled>
                                @else
                                <select name="batch_no" id="batch_no" class="form-control" required
                                        data-ajax-url="{{ route('ppic.ruahan-qc.api.batches') }}"
                                        data-exclude="{{ $selectedBatch }}">
                                    @if($selectedOption)
                                    <option value="{{ $selectedOption['batch_no'] }}" selected
                                            data-product="{{ $selectedOption['product_name'] }}"
                                            data-formula="{{ $selectedOption['formula_no'] }}">{{ $selectedOption['label'] }}</option>
                                    @endif
                                </select>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group"><label>Nama Produk *</label><input type="text" name="product_name" id="product_name" class="form-control" required value="{{ old('product_name', $ruahan->product_name ?? '') }}" placeholder="Otomatis dari batch produksi" {{ $isRecheck ? 'readonly' : '' }}></div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group"><label>Formulasi</label><input type="text" id="formula_no" class="form-control" readonly value="{{ old('formula_no', $selectedFormula === '-' ? '' : $selectedFormula) }}" placeholder="Otomatis dari batch produksi"></div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group"><label>Qty Sampel</label><input type="number" step="0.001" name="quantity_sample" class="form-control" value="{{ old('quantity_sample', $ruahan->quantity_sample ?? '') }}"></div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group"><label>Satuan</label>
                                <select name="uom" class="form-control">
                                    <option value="gr" {{ old('uom', $ruahan->uom ?? 'gr') === 'gr' ? 'selected' : '' }}>gr</option>
                                    <option value="ml" {{ old('uom', $ruahan->uom ?? '') === 'ml' ? 'selected' : '' }}>ml</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group"><label>Kondisi</label><input type="text" name="kondisi" class="form-control" value="{{ old('kondisi', $ruahan->kondisi ?? '') }}"></div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group"><label>Aging</label><input type="text" name="aging" class="form-control" value="{{ old('aging', $ruahan->aging ?? '') }}"></div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group"><label>Treatment</label><input type="text" name="treatment" class="form-control" value="{{ old('treatment', $ruahan->treatment ?? '') }}"></div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group @error('tanggal') has-error @enderror"><label>Tanggal</label>
                                <input type="date" name="tanggal" class="form-control" value="{{ old('tanggal', $isRecheck || ! $isEdit ? now()->format('Y-m-d') : (($ruahan->tanggal ?? $ruahan->created_at)?->format('Y-m-d') ?? now()->format('Y-m-d'))) }}">
                                @error('tanggal')<span class="help-block">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group"><label>Status *</label>
                                <select name="status" class="form-control" required>
                                    @foreach(['draft','pending','diterima','revisi','ditolak'] as $st)
                                    <option value="{{ $st }}" {{ old('status', $ruahan->status ?? 'draft') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group"><label>Note</label><textarea name="note" class="form-control" rows="2">{{ old('note', $ruahan->note ?? '') }}</textarea></div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group"><label>Catatan QC</label><textarea name="catatan" class="form-control" rows="2">{{ old('catatan', $ruahan->catatan ?? '') }}</textarea></div>
                        </div>
                    </div>

                    <div id="spec-missing-box" class="alert alert-warning" style="display:none;">
                        <i class="fa fa-exclamation-triangle"></i> <span id="spec-missing-text"></span>
                        Standar dikunci dan data belum bisa disimpan sebelum spesifikasi dibuat.
                        <button type="button" id="btn-open-spec" class="btn btn-warning btn-sm" style="margin-left:8px; display:none;"><i class="fa fa-plus"></i> Buat Spesifikasi</button>
                        <span id="spec-no-permission" style="display:none;"><strong>Anda tidak punya akses membuat spesifikasi; hubungi QC.</strong></span>
                    </div>

                    <div id="spec-edit-bar" class="text-right" style="display:none; margin-bottom:8px;">
                        <button type="button" id="btn-edit-spec" class="btn btn-default btn-sm"><i class="fa fa-edit"></i> Ubah Spesifikasi</button>
                    </div>

                    <h5>Poin Pengecekan</h5>
                    <table class="table table-bordered table-striped">
                        <thead><tr><th style="width:30px;">No</th><th>Point</th><th>Standar</th><th>Hasil</th><th>Status</th></tr></thead>
                        <tbody>
                            @foreach($points as $i => $name)
                            @php $existing = $qcItems->get($name); @endphp
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>{{ $name }}<input type="hidden" name="items[{{ $i }}][point_pengecekan]" value="{{ $name }}"></td>
                                <td>
                                    @if($name === 'Viscositas')
                                        {{-- Standar viskositas: Rotor, Revs, Angel, Visko dalam satu grid agar label dan input sejajar. --}}
                                        <div style="display:grid; grid-template-columns:56px 1fr 46px; gap:6px 8px; align-items:center;">
                                            @foreach(['Rotor' => 'Rotor', 'Revs' => 'Revs', 'Torq/Angle' => 'Angel'] as $vPoint => $vLabel)
                                                <span style="white-space:nowrap; font-weight:600;">{{ $vLabel }}</span>
                                                <input type="text" name="visco_std[{{ $vPoint }}]" class="form-control input-sm standar-input" data-point="{{ $vPoint }}" placeholder="Otomatis dari spesifikasi" value="{{ old('visco_std.'.$vPoint, ($qcItems->get($vPoint)->standard ?? '') !== '' ? $qcItems->get($vPoint)->standard : (($specMap ?? [])[$vPoint] ?? '')) }}">
                                                <span></span>
                                            @endforeach
                                            <span style="white-space:nowrap; font-weight:600;">Visko</span>
                                            <input type="text" name="items[{{ $i }}][standar]" class="form-control input-sm standar-input" data-point="{{ $name }}" placeholder="mis. 2500 - 3000" value="{{ old('items.'.$i.'.standar', trim(preg_replace('/\s*mPa\.?\s*s\s*$/i', '', (string) (($existing->standard ?? '') !== '' ? $existing->standard : (($specMap ?? [])[$name] ?? ''))))) }}">
                                            <span class="text-muted" style="white-space:nowrap;">mPa.s</span>
                                        </div>
                                    @else
                                        <input type="text" name="items[{{ $i }}][standar]" class="form-control standar-input" data-point="{{ $name }}" placeholder="Otomatis dari spesifikasi" value="{{ old('items.'.$i.'.standar', ($existing->standard ?? '') !== '' ? $existing->standard : (($specMap ?? [])[$name] ?? '')) }}">
                                    @endif
                                </td>
                                <td>
                                    @if($name === 'Viscositas')
                                        <div style="display:flex;align-items:center;gap:6px;">
                                            <input type="text" name="items[{{ $i }}][hasil]" class="form-control visco-hasil-display" placeholder="Rata-rata Visko" style="width:150px;" value="{{ old('items.'.$i.'.hasil', $existing->result ?? '') }}" readonly>
                                            <button type="button" class="btn btn-primary btn-sm" onclick="openViscoModal({{ $i }})"><i class="fa fa-flask"></i> Masukan Hasil</button>
                                        </div>
                                        <div id="visco-summary-{{ $i }}" style="margin-top:4px;font-size:11px;color:#666;">
                                            @if($existing && $existing->viscoSamples->isNotEmpty()) {{ $existing->viscoSamples->count() }} sampel @else Belum ada data visco @endif
                                        </div>
                                        @php
                                            $viscoSamplesJson = json_encode(
                                                $existing && $existing->viscoSamples->isNotEmpty()
                                                    ? $existing->viscoSamples->map(fn($vs) => ['rotor' => $vs->rotor, 'revs' => $vs->revs, 'angle' => $vs->angle, 'visko' => $vs->visko])->values()->all()
                                                    : [], JSON_HEX_APOS | JSON_HEX_QUOT);
                                        @endphp
                                        <div id="visco-container-{{ $i }}" data-samples='{{ $viscoSamplesJson }}'></div>
                                    @else
                                        <input type="text" name="items[{{ $i }}][hasil]" class="form-control" placeholder="Hasil" value="{{ old('items.'.$i.'.hasil', $existing->result ?? '') }}">
                                    @endif
                                </td>
                                <td>
                                    <select name="items[{{ $i }}][status]" class="form-control">
                                        <option value="">--</option>
                                        <option value="sesuai" {{ old('items.'.$i.'.status', $existing->status ?? '') === 'sesuai' ? 'selected' : '' }}>Sesuai</option>
                                        <option value="tidak_sesuai" {{ old('items.'.$i.'.status', $existing->status ?? '') === 'tidak_sesuai' ? 'selected' : '' }}>Tidak Sesuai</option>
                                    </select>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> {{ $isRecheck ? 'Simpan Hasil Cek Ulang' : ($isEdit ? 'Simpan Perubahan' : 'Simpan Record') }}</button>
                    <a href="{{ $isEdit ? route('ppic.ruahan-qc.show', $ruahan->id) : route('ppic.ruahan-qc.index') }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> Kembali</a>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="viscoModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header"><button type="button" class="close" data-dismiss="modal">&times;</button><h4 class="modal-title">Input Data Viscositas</h4></div>
            <div class="modal-body">
                <p class="text-muted">Rata-rata Visko otomatis dihitung.</p>
                <div class="table-responsive">
                    <table class="table table-bordered" id="visco-table">
                        <thead><tr><th style="width:30px;">No</th><th>Rotor</th><th>Revs</th><th>Angle (%)</th><th>Visko (mPa.s)</th><th style="width:40px;"><button type="button" class="btn btn-success btn-xs" onclick="addViscoRow()"><i class="fa fa-plus"></i></button></th></tr></thead>
                        <tbody id="visco-table-body"></tbody>
                    </table>
                </div>
                <div style="margin-top:12px;font-size:16px;font-weight:bold;">Rata-rata Visko: <span id="visco-avg-display">0</span> mPa.s</div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Batal</button><button type="button" class="btn btn-primary" onclick="saveViscoData()"><i class="fa fa-check"></i> Simpan Data Visco</button></div>
        </div>
    </div>
</div>

<div class="modal fade" id="specModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header"><button type="button" class="close" data-dismiss="modal">&times;</button><h4 class="modal-title" id="spec-modal-title">Buat Spesifikasi Produk Ruahan</h4></div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6"><div class="form-group"><label>Nama Produk</label><input type="text" id="spec-modal-product" class="form-control" readonly></div></div>
                    <div class="col-md-6"><div class="form-group"><label>No Formulasi</label><input type="text" id="spec-modal-formula" class="form-control" readonly></div></div>
                </div>
                <table class="table table-bordered">
                    <thead><tr style="background:#bebebe;"><th class="text-center" style="width:50px;">No</th><th style="width:25%;">Tes</th><th>Spesifikasi</th><th style="width:25%;">Metode</th></tr></thead>
                    <tbody id="spec-modal-body"></tbody>
                </table>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Batal</button><button type="button" id="btn-save-spec" class="btn btn-primary"><i class="fa fa-save"></i> Simpan Spesifikasi</button></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    var $batchSelect = $('#batch_no');

    // Select2 + infinite scroll: 20 batch per request, lanjut otomatis saat scroll.
    if ($batchSelect.length && $.fn.select2) {
        var batchCursor = null;
        var batchTerm = '';

        $batchSelect.select2({
            placeholder: '-- Pilih No Batch Produksi --',
            allowClear: true,
            width: '100%',
            minimumInputLength: 0,
            ajax: {
                url: $batchSelect.data('ajax-url'),
                dataType: 'json',
                delay: 300,
                cache: false,
                data: function (params) {
                    var term = params.term || '';
                    var page = params.page || 1;

                    // Kata kunci berubah / halaman pertama => mulai dari awal.
                    if (term !== batchTerm) {
                        batchTerm = term;
                        batchCursor = null;
                        page = 1;
                    }
                    if (page === 1) {
                        batchCursor = null;
                    }

                    return {
                        q: term,
                        page: page,
                        after: batchCursor || '',
                        exclude: $batchSelect.data('exclude') || ''
                    };
                },
                processResults: function (data, params) {
                    params.page = params.page || 1;

                    if (data.results && data.results.length) {
                        batchCursor = data.results[data.results.length - 1].id;
                    } else {
                        batchCursor = null;
                    }

                    return {
                        results: data.results || [],
                        pagination: { more: !!(data.pagination ? data.pagination.more : data.more) }
                    };
                }
            }
        });

        $batchSelect.on('change', function() {
            var data = $batchSelect.select2('data')[0] || {};
            var $opt = $(this).find('option:selected');
            var product = data.product_name || $opt.data('product') || '';
            var formula = data.formula_no || $opt.data('formula') || '';

            if (product) { $('#product_name').val(product); }
            $('#formula_no').val(formula === '-' ? '' : formula);

            var batch = $(this).val();
            if (batch) { loadSpec(batch); }
        });

        // Dari joblist Draft: batch sudah terpilih -> isi produk, formula dan standar otomatis.
        @if(($mode ?? '') === 'create')
        if ($batchSelect.val()) { $batchSelect.trigger('change'); }
        @endif
    } else {
        $batchSelect.on('change', function() {
            var opt = $(this).find('option:selected');
            var product = opt.data('product') || '';
            var formula = opt.data('formula') || '';
            if (product) { $('#product_name').val(product); }
            $('#formula_no').val(formula === '-' ? '' : formula);

            var batch = $(this).val();
            if (batch) { loadSpec(batch); }
        });
    }

    var specMissing = null;
    var specInfo = null; // spesifikasi yang sudah ada (untuk Ubah Spesifikasi)

    // Warna, Bentuk Sediaan, Bau, Homogenitas (standar, hasil, dan isi spesifikasi di modal) otomatis berhuruf kapital di awal kata.
    var PROPER_POINTS = @json(\App\Models\QcSpecification::PROPER_POINTS);
    function properCase(v) {
        return String(v).replace(/\S+/g, function (w) { return /[A-Z]/.test(w) ? w : w.charAt(0).toUpperCase() + w.slice(1); });
    }
    $('#ruahan-qc-form').on('blur', '.standar-input, input[name$="[hasil]"]', function () {
        var point = $(this).closest('tr').find('input[name$="[point_pengecekan]"]').val() || '';
        if (PROPER_POINTS.indexOf(point.trim().toLowerCase()) > -1) { this.value = properCase(this.value); }
    });
    $('#spec-modal-body').on('blur', '.sp-spec', function () {
        var point = $(this).closest('tr').find('.sp-point').val() || '';
        if (PROPER_POINTS.indexOf(point.trim().toLowerCase()) > -1) { this.value = properCase(this.value); }
    });
    $('#spec-modal-body').on('blur', '.sp-method', function () { this.value = properCase(this.value); });

    // Spesifikasi wajib ada: selama belum dibuat, standar dikunci dan Simpan dinonaktifkan.
    function setSpecLocked(locked, res) {
        specMissing = locked ? res : null;
        $('.standar-input').prop('readonly', locked);
        $('#ruahan-qc-form button[type="submit"]').prop('disabled', locked);
        $('#spec-missing-box').toggle(locked);
        if (locked) {
            $('#spec-missing-text').text(res.message || 'Spesifikasi belum dibuat.');
            $('#btn-open-spec').toggle(!!res.can_create);
            $('#spec-no-permission').toggle(!res.can_create);
        }
    }

    // fill=false (halaman edit saat dibuka): hanya mengambil info spesifikasi untuk tombol Ubah Spesifikasi,
    // standar yang tersimpan tidak ditimpa.
    function loadSpec(batch, fill) {
        fill = fill !== false;
        $.get('{{ route('ppic.ruahan-qc.api.specification') }}', { batch_no: batch })
            .done(function(res) {
                if (res && res.success && res.spec) {
                    specInfo = res;
                    if (fill) {
                        setSpecLocked(false);
                        $.each(res.spec, function(point, standar) {
                            if (standar) {
                                $('.standar-input[data-point="' + point + '"]').val(standar);
                            }
                        });
                    }
                    $('#spec-edit-bar').toggle(!!res.can_edit);
                } else if (res && res.message && fill) {
                    specInfo = null;
                    $('#spec-edit-bar').hide();
                    setSpecLocked(true, res);
                }
            });
    }

    // Halaman edit / cek ulang: muat info spesifikasi tanpa menimpa standar yang tersimpan.
    @if(($mode ?? '') !== 'create')
    var initialBatch = @json($ruahan->batch_no ?? null);
    if (initialBatch) { loadSpec(initialBatch, false); }
    @endif

    function specEsc(v) {
        return String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    // Satu modal untuk Buat (spesifikasi belum ada) dan Ubah (sudah ada).
    var specEditing = false;
    function openSpecModal(editing) {
        var src = editing ? specInfo : specMissing;
        if (!src) return;
        specEditing = editing;
        $('#spec-modal-title').text((editing ? 'Ubah' : 'Buat') + ' Spesifikasi Produk Ruahan');
        $('#spec-modal-product').val($('#product_name').val());
        $('#spec-modal-formula').val($('#formula_no').val());
        var rows = '';
        $.each(src.points || [], function(i, p) {
            var cur = editing ? ((src.items || {})[p.specification_point] || {}) : {};
            rows += '<tr><td class="text-center">' + (i + 1) + '</td>' +
                '<td>' + specEsc(p.specification_point) + '<input type="hidden" class="sp-point" value="' + specEsc(p.specification_point) + '"></td>' +
                '<td><input type="text" class="form-control input-sm sp-spec" value="' + specEsc(cur.specification) + '"></td>' +
                '<td><input type="text" class="form-control input-sm sp-method" value="' + specEsc(cur.method) + '"></td></tr>';
        });
        $('#spec-modal-body').html(rows);
        $('#specModal').modal('show');
    }
    $('#btn-open-spec').on('click', function() { openSpecModal(false); });
    $('#btn-edit-spec').on('click', function() { openSpecModal(true); });

    $('#btn-save-spec').on('click', function() {
        var btn = this;
        var original = btn.innerHTML;
        var filled = $('#spec-modal-body .sp-spec').filter(function() { return $.trim($(this).val()) !== ''; }).length;
        if (!filled) {
            Swal.fire('Data belum lengkap', 'Isi minimal satu spesifikasi.', 'warning');
            return;
        }

        var src = specEditing ? specInfo : specMissing;
        var fd = new FormData();
        fd.append('product_id', src.product_id);
        if (specEditing) { fd.append('_method', 'PUT'); }
        else if (src.formula_id) { fd.append('formula_id', src.formula_id); }
        $('#spec-modal-body tr').each(function(i) {
            fd.append('items[' + i + '][specification_point]', $(this).find('.sp-point').val());
            fd.append('items[' + i + '][specification]', $(this).find('.sp-spec').val());
            fd.append('items[' + i + '][method]', $(this).find('.sp-method').val());
        });

        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Memproses...';

        fetch(specEditing ? src.update_url : '{{ route('qc.specifications.store', 'bulk') }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: fd
        })
        .then(function(response) {
            return response.json().catch(function() { return {}; }).then(function(data) {
                if (!response.ok) {
                    var msg = data.message || 'HTTP ' + response.status;
                    if (data.errors) { msg = Object.values(data.errors)[0][0]; }
                    throw new Error(msg);
                }
                return data;
            });
        })
        .then(function() {
            var wasEditing = specEditing;
            $('#specModal').modal('hide');
            Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: wasEditing ? 'Spesifikasi diperbarui' : 'Spesifikasi berhasil dibuat', showConfirmButton: false, timer: 2000 });
            if (wasEditing) {
                // Standar di lembar pengecekan mengikuti spesifikasi yang diubah (tersimpan ke pengecekan saat Simpan).
                var toCheck = { 'Viskositas': 'Viscositas', 'Angel': 'Torq/Angle' };
                $('#spec-modal-body tr').each(function() {
                    var point = $(this).find('.sp-point').val();
                    var value = $.trim($(this).find('.sp-spec').val());
                    if (!value) return;
                    var target = toCheck[point] || point;
                    if (target === 'Viscositas') { value = value.replace(/\s*mPa\.?\s*s\s*$/i, ''); }
                    $('.standar-input[data-point="' + target + '"]').val(value);
                });
            }
            loadSpec($('#batch_no').val() || @json($ruahan->batch_no ?? null), !wasEditing);
        })
        .catch(function(error) {
            Swal.fire('Gagal!', error.message || 'Terjadi kesalahan. Coba lagi.', 'error');
        })
        .finally(function() {
            btn.disabled = false;
            btn.innerHTML = original;
        });
    });
});
var currentViscoIdx = -1;
var viscoRowCount = 0;
var viscoData = {};

function openViscoModal(idx) {
    currentViscoIdx = idx;
    $('#visco-table-body').empty();
    viscoRowCount = 0;
    var existing = viscoData[idx] || [];
    if (existing.length === 0) {
        var container = $('#visco-container-' + idx);
        if (container.data('samples')) { existing = container.data('samples'); }
    }
    if (existing.length === 0) { addViscoRow(); }
    else { $.each(existing, function(i, s) { addViscoRow({rotor: s.rotor, revs: s.revs, angle: s.angle, visko: s.visko}); }); }
    updateViscoAvg();
    $('#viscoModal').modal('show');
}
// Format Indonesia: titik ribuan, koma desimal, tanpa nol di belakang koma.
function fmtId(v) {
    if (v === null || v === undefined || v === '') { return ''; }
    var n = Number(v);
    if (isNaN(n)) { return String(v); }
    var parts = n.toFixed(4).replace(/\.?0+$/, '').split('.');
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    return parts.length > 1 ? parts[0] + ',' + parts[1] : parts[0];
}
function escAttr(v) {
    return (v === null || v === undefined) ? '' : String(v).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}
function addViscoRow(data) {
    data = data || {};
    var no = viscoRowCount + 1;
    var row = '<tr><td>' + no + '</td>' +
        '<td><input type="text" class="form-control visco-rotor" value="' + escAttr(data.rotor) + '"></td>' +
        '<td><input type="text" class="form-control visco-revs" value="' + escAttr(data.revs) + '"></td>' +
        '<td><input type="text" class="form-control visco-angle" value="' + escAttr(data.angle) + '"></td>' +
        '<td><input type="text" class="form-control visco-value" value="' + fmtId(data.visko) + '"></td>' +
        '<td><button type="button" class="btn btn-danger btn-xs" onclick="removeViscoRow(this)"><i class="fa fa-times"></i></button></td></tr>';
    $('#visco-table-body').append(row);
    viscoRowCount++;
}
// Kolom Visko: ribuan otomatis bertitik saat mengetik (120000 -> 120.000), koma untuk desimal.
$(document).on('input', '.visco-value', function () {
    var raw = this.value.replace(/[^\d,]/g, '');
    var parts = raw.split(',');
    var intPart = parts[0].replace(/^0+(?=\d)/, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    this.value = parts.length > 1 ? intPart + ',' + parts.slice(1).join('') : intPart;
    updateViscoAvg();
});
function removeViscoRow(btn) {
    if ($('#visco-table-body tr').length <= 1) { return; }
    $(btn).closest('tr').remove();
    $('#visco-table-body tr').each(function(i) { $(this).find('td:first').text(i + 1); });
    updateViscoAvg();
}
function formatNumber(num) {
    return Math.round(num).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}
function updateViscoAvg() {
    var total = 0, count = 0;
    $('.visco-value').each(function() {
        var val = parseFloat($(this).val().replace(/\./g, '').replace(',', '.'));
        if (!isNaN(val) && val > 0) { total += val; count++; }
    });
    $('#visco-avg-display').text(formatNumber(count > 0 ? total / count : 0));
}
function parseIdr(v) { if (!v) return ''; return v.toString().replace(/\./g, '').replace(',', '.'); }
function saveViscoData() {
    var samples = [];
    $('#visco-table-body tr').each(function() {
        var rotor = $.trim($(this).find('.visco-rotor').val());
        var revs = $.trim($(this).find('.visco-revs').val());
        var angle = $.trim($(this).find('.visco-angle').val());
        var visko = parseIdr($(this).find('.visco-value').val());
        if (visko || rotor || revs || angle) { samples.push({rotor: rotor, revs: revs, angle: angle, visko: visko}); }
    });
    if (samples.length === 0) { Swal.fire('Data belum lengkap', 'Masukkan minimal 1 sampel visco.', 'warning'); return; }
    viscoData[currentViscoIdx] = samples;
    var total = 0, count = 0;
    $.each(samples, function(i, s) { var v = parseFloat(s.visko); if (!isNaN(v) && v > 0) { total += v; count++; } });
    var avgFormatted = formatNumber(count > 0 ? total / count : 0);
    $('.visco-hasil-display').each(function() {
        if ($(this).attr('name').indexOf('items[' + currentViscoIdx + ']') !== -1) { $(this).val(avgFormatted); }
    });
    $('#visco-summary-' + currentViscoIdx).text(samples.length + ' sampel visco');
    var container = $('#visco-container-' + currentViscoIdx);
    container.empty();
    $.each(samples, function(i, s) {
        container.append($('<input type="hidden">').attr('name', 'visco_samples[' + currentViscoIdx + '][' + i + '][rotor]').val(s.rotor));
        container.append($('<input type="hidden">').attr('name', 'visco_samples[' + currentViscoIdx + '][' + i + '][revs]').val(s.revs));
        container.append($('<input type="hidden">').attr('name', 'visco_samples[' + currentViscoIdx + '][' + i + '][angle]').val(s.angle));
        container.append('<input type="hidden" name="visco_samples[' + currentViscoIdx + '][' + i + '][visko]" value="' + s.visko + '">');
    });
    $('#viscoModal').modal('hide');
}
</script>
@endpush
