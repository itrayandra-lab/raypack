@extends('layouts.admin.app')
@section('title', $page)
@section('content')
@php
    $isEdit = $spec->exists;
    $subjectLabel = match ($type) {
        'RAW_MATERIAL' => 'Nama Bahan Baku',
        'PACKAGING' => 'Nama Bahan Pengemas',
        default => 'Nama Produk',
    };
    $subjectKey = match ($type) {
        'RAW_MATERIAL' => 'ingredient_technical_id',
        'PACKAGING' => 'packaging_type_id',
        default => 'product_id',
    };
    $subjectId = $isEdit ? $spec->{$subjectKey} : ($prefill['id'] ?? null);
    $subjectText = $isEdit
        ? ($type === 'RAW_MATERIAL'
            ? trim(($spec->ingredientTechnical?->ingredient_name ?? '') . ($spec->ingredientTechnical?->supplier?->full_name ? ' — ' . $spec->ingredientTechnical->supplier->full_name : ''))
            : $spec->subjectName())
        : ($prefill['text'] ?? '');
    $actionUrl = $isEdit
        ? route('qc.specifications.update', [$slug, $spec->id])
        : route('qc.specifications.store', $slug);
@endphp
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title" style="margin:0;">{{ $isEdit ? 'Edit' : 'Buat' }} {{ $page }}</h3>
            </div>
            <div class="panel-body">
                <form id="form-spec" action="{{ $actionUrl }}" method="POST" enctype="multipart/form-data" onsubmit="return false;">
                    @csrf
                    @if($isEdit) @method('PUT') @endif

                    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; margin-bottom:15px;">
                        <p style="margin:0;">
                            <strong>{{ $page }}</strong>
                        </p>

                        <div class="hpp-actions">
                            <a href="{{ route('qc.specifications.index', $slug) }}" class="btn btn-default btn-sm">
                                <i class="fa fa-arrow-left"></i> Kembali
                            </a>
                            <button type="button" id="btn-save" class="btn btn-primary btn-sm">
                                <i class="fa fa-save"></i> Simpan
                            </button>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ $subjectLabel }} <span class="text-danger">*</span></label>
                                @if($subjectId)
                                    {{-- Dari "Buat Spesifikasi" (job list) atau edit: data sudah ditentukan, tidak bisa diganti. --}}
                                    <input type="text" class="form-control" value="{{ $subjectText }}" readonly style="background:#f5f5f5;">
                                    <input type="hidden" id="subject" name="{{ $subjectKey }}" value="{{ $subjectId }}">
                                @else
                                    <select id="subject" name="{{ $subjectKey }}" class="form-control" style="width:100%;"></select>
                                @endif
                            </div>
                        </div>

                        @if($type !== 'BULK')
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ \App\Models\QcSpecification::physicalFormLabel($type) }}</label>
                                <input type="text" id="physical_form" name="physical_form" class="form-control" maxlength="255"
                                       value="{{ old('physical_form', $isEdit ? $spec->physical_form : ($prefill['physical_form'] ?? '')) }}"
                                       placeholder="{{ $type === 'RAW_MATERIAL' ? 'Contoh: Cairan Kental' : ($type === 'PACKAGING' ? 'Contoh: Lip Case' : ($type === 'BULK' ? 'Contoh: Krim' : 'Contoh: Krim')) }}">
                            </div>
                        </div>
                        @endif

                        @if($type === 'BULK')
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>No Formulasi</label>
                                <input type="text" id="formula_no" class="form-control" readonly value="{{ $isEdit ? $spec->formula?->formula_no : ($prefill['formula_no'] ?? '') }}" placeholder="Otomatis dari produk">
                                <input type="hidden" name="formula_id" id="formula_id" value="{{ $isEdit ? $spec->formula_id : ($prefill['formula_id'] ?? '') }}">
                            </div>
                        </div>
                        @endif

                        @if(in_array($type, ['FINISHED_GOOD', 'PACKAGING']))
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ $type === 'PACKAGING' ? 'Lampiran (Foto Kemasan)' : 'Gambar' }}</label>
                                <input type="file" name="image" id="image" class="form-control" accept="image/png,image/jpeg">
                                <div style="margin-top:8px;">
                                    <img id="image-preview" src="{{ $spec->image ? asset('storage/' . $spec->image) : '' }}"
                                         style="max-height:120px; {{ $spec->image ? '' : 'display:none;' }}" alt="{{ $type === 'PACKAGING' ? 'Foto kemasan' : 'Gambar produk' }}">
                                </div>
                            </div>
                        </div>
                        @endif
                    </div>

                    <h4 style="margin-top:10px;">Poin Spesifikasi</h4>

                    <div class="table-responsive">
                        <table class="table table-bordered" id="items-table">
                            <thead>
                                <tr style="background:#bebebe;">
                                    <th class="text-center" style="width:50px;">No</th>
                                    <th style="width:30%;">Tes</th>
                                    <th>Spesifikasi</th>
                                    <th style="width:22%;">Metode</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>

                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    var TYPE = @json($type);
    var POM_POINT = @json(\App\Models\QcSpecification::POM_NA_POINT);
    var initialItems = @json($items);
    var tbody = document.querySelector('#items-table tbody');
    var idx = 0;

    function esc(v) {
        return String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    // Kemasan: poin berformat "BAGIAN - Tes" dikelompokkan dengan baris judul kuning; nomor mulai dari 1 per bagian.
    var IS_PKG = TYPE === 'PACKAGING';
    var curSection = null;
    var rowNo = 0;

    // Viskositas: satuan default mPa.s, cukup isi angkanya.
    function IS_VISC(name) { return /^(viscosity|viscositas|viskositas)$/i.test(String(name).trim()); }

    function autosize(el) {
        el.style.height = 'auto';
        el.style.height = el.scrollHeight + 'px';
    }

    function addRow(item) {
        item = item || {};
        var i = idx++;
        var point = item.specification_point || '';
        var label = point;

        if (IS_PKG && point.indexOf(' - ') > -1) {
            var sec = point.split(' - ')[0];
            label = point.substring(sec.length + 3);
            if (sec !== curSection) {
                curSection = sec;
                rowNo = 0;
                var head = document.createElement('tr');
                head.innerHTML = '<td colspan="4" class="text-center" style="background:#ffff00; font-weight:700;">' + esc(sec) + '</td>';
                tbody.appendChild(head);
            }
        }
        rowNo++;

        var tr = document.createElement('tr');
        tr.innerHTML =
            '<td class="text-center" style="vertical-align:middle;">' + rowNo + '</td>' +
            '<td style="vertical-align:middle;">' + esc(label) +
                '<input type="hidden" class="spec-point" name="items[' + i + '][specification_point]" value="' + esc(point) + '"></td>' +
            '<td>' + (IS_VISC(label) ? '<div class="input-group">' : '') +
                '<textarea class="form-control input-sm spec-value" rows="1" style="resize:none; overflow:hidden;" name="items[' + i + '][specification]">' + esc(item.specification) + '</textarea>' +
                (IS_VISC(label) ? '<span class="input-group-addon">mPa.s</span></div>' : '') + '</td>' +
            '<td><input type="text" class="form-control input-sm" name="items[' + i + '][method]" value="' + esc(item.method) + '"></td>';
        tbody.appendChild(tr);
        autosize(tr.querySelector('textarea'));
    }

    $(tbody).on('input', 'textarea.spec-value', function () { autosize(this); });

    // Ruahan: Warna, Bentuk Sediaan, Bau, Homogenitas dan semua kolom metode otomatis berhuruf kapital di awal kata.
    var PROPER_POINTS = @json(\App\Models\QcSpecification::PROPER_POINTS);
    function properCase(v) {
        return String(v).replace(/\S+/g, function (w) { return /[A-Z]/.test(w) ? w : w.charAt(0).toUpperCase() + w.slice(1); });
    }
    if (TYPE === 'BULK') {
        $(tbody).on('blur', 'textarea.spec-value', function () {
            var point = $(this).closest('tr').find('.spec-point').val().trim().toLowerCase();
            if (PROPER_POINTS.indexOf(point) > -1) { this.value = properCase(this.value); autosize(this); }
        });
        $(tbody).on('blur', 'input[name$="[method]"]', function () { this.value = properCase(this.value); });
    }

    var PREFILL = @json($prefill);
    initialItems.forEach(addRow);
    fillPomNa(PREFILL && PREFILL.no_bpom);

    // Produk jadi: isi "Kesesuaian POM NA" dari No. NA produk bila kolom masih kosong (tetap bisa diedit).
    function fillPomNa(noBpom) {
        if (TYPE !== 'FINISHED_GOOD' || ! noBpom) return;
        $('#items-table tbody tr').each(function () {
            var point = $(this).find('.spec-point').val().trim().toLowerCase();
            var field = $(this).find('.spec-value');
            if (point === POM_POINT.toLowerCase() && ! field.val().trim()) {
                field.val(noBpom);
            }
        });
    }


    // Subjek (Select2 AJAX)
    if ($('#subject').is('select')) $('#subject').select2({
        placeholder: 'Cari...',
        allowClear: true,
        ajax: {
            url: '{{ route('qc.specifications.search', $slug) }}',
            dataType: 'json',
            delay: 250,
            data: function (params) { return { q: params.term || '', page: params.page || 1 }; },
            processResults: function (data) { return { results: data.results, pagination: data.pagination }; }
        }
    });

    // Ruahan: no formulasi otomatis. Produk jadi: No. NA POM otomatis bila kolom masih kosong.
    $('#subject').on('select2:select', function (e) {
        var d = e.params.data;
        if (TYPE === 'BULK') {
            $('#formula_id').val(d.formula_id || '');
            $('#formula_no').val(d.formula_no || '');
        }
        fillPomNa(d.no_bpom);
        // Bentuk sediaan / jenis kemasan: isi otomatis dari data induk bila kolom masih kosong (tetap bisa diedit).
        if (d.physical_form && $('#physical_form').length && ! $('#physical_form').val().trim()) {
            $('#physical_form').val(d.physical_form);
        }
    });
    $('#subject').on('select2:clear', function () {
        if (TYPE === 'BULK') { $('#formula_id').val(''); $('#formula_no').val(''); }
    });

    $('#image').on('change', function () {
        var f = this.files && this.files[0];
        var img = document.getElementById('image-preview');
        if (! f) return;
        img.src = URL.createObjectURL(f);
        img.style.display = '';
    });

    // Simpan via AJAX + loading button (Aturan 2)
    var btn = document.getElementById('btn-save');
    var original = btn.innerHTML;

    btn.addEventListener('click', function () {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Memproses...';

        var form = document.getElementById('form-spec');

        fetch(form.action, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: new FormData(form)
        })
        .then(function (response) {
            return response.json().then(function (data) { return { ok: response.ok, status: response.status, data: data }; });
        })
        .then(function (res) {
            if (! res.ok) {
                var msg = res.data && res.data.errors
                    ? Object.keys(res.data.errors).map(function (k) { return res.data.errors[k][0]; }).join('<br>')
                    : ((res.data && res.data.message) || 'Terjadi kesalahan. Coba lagi.');
                Swal.fire({ icon: 'error', title: 'Gagal!', html: msg });
                return;
            }
            Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.data.message, showConfirmButton: false, timer: 1500 })
                .then(function () { window.location.href = res.data.redirect; });
            setTimeout(function () { window.location.href = res.data.redirect; }, 1600);
        })
        .catch(function () {
            Swal.fire('Gagal!', 'Terjadi kesalahan. Coba lagi.', 'error');
        })
        .finally(function () {
            btn.disabled = false;
            btn.innerHTML = original;
        });
    });
});
</script>
@endpush
