@extends('layouts.admin.app')
@section('title', $page)
@section('content')
@php
    $latestReview = $reviews->first();
    $isLocked = $formula->isLockedByReview();
    $canRequest = Auth::user()->can('request review customer request price formulas') && ! $isLocked;
    $canSubmit = $canRequest && (! $latestReview || $latestReview->decision === \App\Models\Feedback::DECISION_REVISION);
    $canReview = Auth::user()->can('review customer request price formulas');
    $reviewStatus = $latestReview?->decision ?? 'none';
    $alertClass = match ($reviewStatus) {
        \App\Models\Feedback::DECISION_PENDING => 'alert-warning',
        \App\Models\Feedback::DECISION_ACCEPTED => 'alert-success',
        \App\Models\Feedback::DECISION_REVISION => 'alert-danger',
        default => 'alert-secondary',
    };
    $fmt = fn ($value, $decimals = 4) => rtrim(rtrim(number_format((float) $value, $decimals, ',', '.'), '0'), ',');
@endphp
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title">
                    {{ $page }} - {{ $formula->formula_no }}
                    <span class="badge {{ $formula->status_color }}">{{ $formula->status_label }}</span>
                </h3>
            </div>
            <div class="panel-body">
                {{-- Aksi sejajar dengan info utama di baris pertama --}}
                <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; margin-bottom:15px;">
                    <p style="margin:0;"><strong>Customer:</strong> {{ $formula->customer->full_name ?? '-' }}</p>

                    <div>
                        @if(in_array($formula->status, ['draft', 'in_progress']) && ! $isLocked && Auth::user()->can('edit customer request price formulas'))
                            <a href="{{ route('formulas.edit', $formula->id) }}" class="btn btn-warning btn-sm">
                                <i class="fa fa-edit"></i> Edit Formulasi
                            </a>
                        @endif
                        @can('create trial')
                            <button type="button" class="btn btn-primary btn-sm btn-create-trial" data-url="{{ route('formulas.create-trial', $formula->id) }}" data-is-crp="1" data-allow-rnd="1">
                                <i class="fa fa-plus"></i> Buat Trial Baru
                            </button>
                        @endcan
                        <a href="{{ route('formulas-crp.index') }}" class="btn btn-default btn-sm">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </a>
                    </div>
                </div>

                {{-- Review RnD: status, info pengaju/reviewer, catatan revisi, dan tombol aksi --}}
                <div id="crp-review-panel" class="alert {{ $alertClass }}" style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;">
                    <div>
                        <strong><i class="fa fa-search"></i> Review RnD:</strong>
                        <span id="crp-review-badge">
                            @switch($reviewStatus)
                                @case(\App\Models\Feedback::DECISION_PENDING)
                                    <span class="label label-warning">Menunggu RnD</span>
                                    @break
                                @case(\App\Models\Feedback::DECISION_ACCEPTED)
                                    <span class="label label-success">Diterima</span>
                                    @break
                                @case(\App\Models\Feedback::DECISION_REVISION)
                                    <span class="label label-danger">Revisi</span>
                                    @break
                                @default
                                    <span class="label label-default">Belum diajukan</span>
                            @endswitch
                        </span>
                        <div id="crp-review-info">
                            @if($latestReview)
                                <small>Diajukan oleh {{ $latestReview->requester->name ?? '-' }} pada {{ $latestReview->created_at?->format('d/m/Y H:i') ?? '-' }}</small>
                                @if($latestReview->reviewed_at)
                                    <br><small>Direview oleh {{ $latestReview->reviewer->name ?? '-' }} pada {{ $latestReview->reviewed_at->format('d/m/Y H:i') }}</small>
                                @endif
                            @endif
                        </div>
                        <div id="crp-review-note">
                            @if($reviewStatus === \App\Models\Feedback::DECISION_REVISION && $latestReview->note)
                                <div class="text-danger" style="margin-top:6px;"><strong>Catatan revisi:</strong> {{ $latestReview->note }}</div>
                            @endif
                        </div>
                    </div>

                    <div>
                        @if($canReview)
                            <div id="crp-review-actions" class="{{ $reviewStatus === \App\Models\Feedback::DECISION_PENDING ? '' : 'hidden' }}">
                                <button type="button" class="btn btn-success btn-sm btn-review-crp" data-url="{{ $latestReview ? route('formulas-crp.review', $latestReview->id) : '' }}" data-decision="accepted">
                                    <i class="fa fa-check"></i> Terima
                                </button>
                                <button type="button" class="btn btn-warning btn-sm btn-review-crp" data-url="{{ $latestReview ? route('formulas-crp.review', $latestReview->id) : '' }}" data-decision="revision">
                                    <i class="fa fa-undo"></i> Revisi
                                </button>
                            </div>
                        @endif
                        @if($canRequest)
                            <div id="crp-request-review" class="{{ $canSubmit ? '' : 'hidden' }}">
                                <button type="button" class="btn btn-primary btn-sm btn-request-review-crp" data-url="{{ route('formulas-crp.review-request', $formula->id) }}" data-label="{{ $latestReview ? 'Ajukan Ulang Review RnD' : 'Ajukan Review RnD' }}">
                                    <i class="fa fa-paper-plane"></i> {{ $latestReview ? 'Ajukan Ulang Review RnD' : 'Ajukan Review RnD' }}
                                </button>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Informasi CRP --}}
                <h4 class="text-primary"><i class="fa fa-info-circle"></i> Informasi Formulasi CRP</h4>
                <hr>
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr>
                                <td width="40%"><strong>No. Formulasi CRP</strong></td>
                                <td>{{ $formula->formula_no }}</td>
                            </tr>
                            <tr>
                                <td><strong>No. Formulasi Sebelumnya</strong></td>
                                <td>
                                    @if($formula->sourceFormula)
                                        <a href="{{ route('formulas.show', $formula->sourceFormula->id) }}" target="_blank"><strong>{{ $formula->sourceFormula->formula_no }}</strong></a>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>No. Percobaan / No. Urut</strong></td>
                                <td>{{ $formula->trial_no }} | {{ $formula->sequence_no }}</td>
                            </tr>
                            <tr>
                                <td><strong>Customer</strong></td>
                                <td>{{ $formula->customer->full_name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Sales</strong></td>
                                <td>{{ $formula->customer->salesPic->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Nama Produk</strong></td>
                                <td>{{ $formula->product_name }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr>
                                <td width="40%"><strong>Tanggal Formulasi</strong></td>
                                <td>{{ $formula->trial_date?->format('d/m/Y') ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Netto</strong></td>
                                <td>{{ $fmt($formula->netto, 3) }} {{ $formula->unit }}</td>
                            </tr>
                            <tr>
                                <td><strong>Total Persentase</strong></td>
                                <td>
                                    <span class="{{ $formula->total_percentage == 100 ? 'text-success' : 'text-warning' }}">
                                        <strong>{{ $fmt($formula->total_percentage) }}%</strong>
                                    </span>
                                    @if($formula->total_percentage != 100)
                                        <small class="text-muted">(Belum 100%)</small>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Untuk Marketing</strong></td>
                                <td>{{ $formula->for_marketing ? 'Ya' : 'Tidak' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Dibuat oleh</strong></td>
                                <td>{{ $formula->creator->name ?? '-' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>

                {{-- Riwayat review RnD (satu baris per pengajuan) --}}
                <h4 class="text-primary"><i class="fa fa-comments"></i> Riwayat Review RnD</h4>
                <hr>
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tanggal Diajukan</th>
                                <th>Diajukan Oleh</th>
                                <th>Status</th>
                                <th>Catatan Revisi</th>
                                <th>Direview Oleh</th>
                                <th>Tanggal Review</th>
                            </tr>
                        </thead>
                        <tbody id="crp-review-history">
                            @forelse($reviews as $index => $review)
                                <tr data-review-id="{{ $review->id }}">
                                    <td>{{ $reviews->count() - $index }}</td>
                                    <td>{{ $review->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                                    <td>{{ $review->requester->name ?? '-' }}</td>
                                    <td class="cell-status">
                                        @if($review->decision === \App\Models\Feedback::DECISION_PENDING)
                                            <span class="label label-warning">Menunggu RnD</span>
                                        @elseif($review->decision === \App\Models\Feedback::DECISION_ACCEPTED)
                                            <span class="label label-success">Diterima</span>
                                        @else
                                            <span class="label label-danger">Revisi</span>
                                        @endif
                                    </td>
                                    <td class="cell-note">{{ $review->note ?? '-' }}</td>
                                    <td class="cell-reviewer">{{ $review->reviewer->name ?? '-' }}</td>
                                    <td class="cell-reviewed">{{ $review->reviewed_at?->format('d/m/Y H:i') ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr id="crp-history-empty">
                                    <td colspan="7" class="text-center text-muted">Belum ada riwayat review RnD.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- HPP dan quotation yang memakai formulasi ini --}}
                <h4 class="text-primary"><i class="fa fa-calculator"></i> HPP Terkait</h4>
                <hr>
                @if($hppCalculations->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>No. HPP</th>
                                    <th>No. Quotation</th>
                                    <th>Customer</th>
                                    <th>Harga / Gram</th>
                                    <th>Status</th>
                                    <th>Tanggal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($hppCalculations as $index => $hpp)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td>{{ $hpp->hpp_no ?? '-' }}</td>
                                        <td>{{ $hpp->quotation_no ?? '-' }}</td>
                                        <td>{{ $hpp->customer->full_name ?? '-' }}</td>
                                        <td class="text-right">{{ $hpp->final_price_per_gram !== null ? $fmt($hpp->final_price_per_gram, 4) : '-' }}</td>
                                        <td>{{ $hpp->status ?? '-' }}</td>
                                        <td>{{ $hpp->created_at?->format('d/m/Y') ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-muted">Formulasi ini belum dipakai di HPP.</p>
                @endif

                {{-- Komposisi: kiri = RnD (formulasi sebelumnya), kanan = CRP (formulasi ini) --}}
                <h4 class="text-primary"><i class="fa fa-flask"></i> Komposisi Formula</h4>
                <hr>
                <div class="row">
                    <div class="col-md-6">
                        <h5 class="text-primary">
                            <strong>Komposisi Formula RnD</strong>
                            @if($formula->sourceFormula)
                                <small>({{ $formula->sourceFormula->formula_no }})</small>
                            @endif
                        </h5>
                        @if($formula->sourceFormula)
                            @include('pages.admin.rnd.formula.crp.partials.composition-table', [
                                'details' => $formula->sourceFormula->details,
                                'unit' => $formula->sourceFormula->unit,
                                'totalPercentage' => $formula->sourceFormula->total_percentage,
                            ])
                        @else
                            <div class="alert alert-secondary">
                                <i class="fa fa-info-circle"></i> Formulasi ini tidak punya formulasi sebelumnya.
                            </div>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <h5 class="text-primary">
                            <strong>Komposisi Formula CRP</strong>
                            <small>({{ $formula->formula_no }})</small>
                        </h5>
                        @include('pages.admin.rnd.formula.crp.partials.composition-table', [
                            'details' => $formula->details,
                            'unit' => $formula->unit,
                            'totalPercentage' => $formula->total_percentage,
                        ])
                    </div>
                </div>

                @if($formula->notes)
                    <h4 class="text-primary"><i class="fa fa-comments"></i> Catatan</h4>
                    <hr>
                    <p>{{ $formula->notes }}</p>
                @endif

                @can('view formula ingredient history')
                    <h4 class="text-primary"><i class="fa fa-history"></i> Riwayat Perubahan Bahan Baku</h4>
                    <hr>
                    <div class="table-responsive">
                        <table id="table-formula-detail-history" class="table table-striped table-bordered" style="width:100%">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Waktu</th>
                                    <th>Perubahan</th>
                                    <th>User</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                @endcan
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@include('pages.admin.rnd.formula.partials.trial-action-script')
<script>
$(function () {
    // Riwayat perubahan bahan baku (DataTables server-side)
    @can('view formula ingredient history')
    $('#table-formula-detail-history').DataTable({
        processing: true,
        serverSide: true,
        order: [[1, 'desc']],
        pageLength: 10,
        ajax: {
            url: '{{ route('formulas.ingredient-history', $formula->id) }}',
            type: 'GET',
            error: function (xhr) {
                if (xhr && xhr.status !== 0) {
                    Swal.fire('Gagal!', 'Riwayat perubahan bahan tidak dapat dimuat.', 'error');
                }
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'waktu', name: 'created_at' },
            { data: 'deskripsi', name: 'deskripsi', orderable: false, searchable: false },
            { data: 'user', name: 'created_by', orderable: false, searchable: false }
        ],
        language: { emptyTable: 'Belum ada riwayat perubahan bahan.' }
    });
    @endcan

    var ALERT_CLASS = {
        pending: 'alert-warning',
        accepted: 'alert-success',
        revision: 'alert-danger',
        none: 'alert-secondary'
    };
    var BADGE = {
        pending: '<span class="label label-warning">Menunggu RnD</span>',
        accepted: '<span class="label label-success">Diterima</span>',
        revision: '<span class="label label-danger">Revisi</span>',
        none: '<span class="label label-default">Belum diajukan</span>'
    };
    var STATUS_TEXT = { pending: 'Menunggu RnD', accepted: 'Diterima', revision: 'Revisi' };

    function nowText() {
        var d = new Date();
        function pad(n) { return (n < 10 ? '0' : '') + n; }
        return pad(d.getDate()) + '/' + pad(d.getMonth() + 1) + '/' + d.getFullYear() + ' ' + pad(d.getHours()) + ':' + pad(d.getMinutes());
    }

    function setPanelStatus(status) {
        var panel = $('#crp-review-panel');
        panel.removeClass('alert-warning alert-success alert-danger alert-secondary').addClass(ALERT_CLASS[status]);
        $('#crp-review-badge').html(BADGE[status]);
    }

    function setInfo(html) {
        $('#crp-review-info').html(html);
    }

    function setNote(note) {
        $('#crp-review-note').empty();
        if (note) {
            $('#crp-review-note').append($('<div class="text-danger" style="margin-top:6px;">')
                .append($('<strong>').text('Catatan revisi: '))
                .append(document.createTextNode(note)));
        }
    }

    function setRowCells(reviewId, status, note, reviewer, reviewedAt) {
        var row = $('#crp-review-history').find('tr[data-review-id="' + reviewId + '"]');
        if (! row.length) return;
        row.find('.cell-status').html(BADGE[status]);
        row.find('.cell-note').text(note || '-');
        row.find('.cell-reviewer').text(reviewer || '-');
        row.find('.cell-reviewed').text(reviewedAt || '-');
    }

    function prependHistoryRow(reviewId, requestedBy, requestedAt) {
        $('#crp-history-empty').remove();
        var no = $('#crp-review-history tr[data-review-id]').length + 1;
        var row = $('<tr>').attr('data-review-id', reviewId).append(
            $('<td>').text(no),
            $('<td>').text(requestedAt),
            $('<td>').text(requestedBy),
            $('<td class="cell-status">').html(BADGE.pending),
            $('<td class="cell-note">').text('-'),
            $('<td class="cell-reviewer">').text('-'),
            $('<td class="cell-reviewed">').text('-')
        );
        $('#crp-review-history').prepend(row);
    }

    // Ajukan review / ajukan ulang setelah revisi
    $(document).on('click', '.btn-request-review-crp', function () {
        var btn = this;
        var originalHtml = btn.innerHTML;

        Swal.fire({
            title: 'Ajukan ke RnD?',
            text: 'Formulasi akan masuk daftar Menunggu RnD.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, ajukan',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (! result.isConfirmed) return;

            btn.disabled = true;
            btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Memproses...';

            fetch(btn.dataset.url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(function (response) {
                return response.json().then(function (data) {
                    if (! response.ok) throw new Error(data.message || 'HTTP ' + response.status);
                    return data;
                });
            })
            .then(function (data) {
                Swal.fire({ icon: 'success', title: 'Berhasil!', text: data.message, showConfirmButton: false, timer: 1500 });

                setPanelStatus('pending');
                setInfo('<small>Diajukan oleh ' + $('<span>').text(data.requested_by).html() + ' pada ' + data.requested_at + '</small>');
                setNote(null);
                $('#crp-review-actions').removeClass('hidden');
                $('#crp-review-actions .btn-review-crp').attr('data-url', data.review_url);
                $('#crp-request-review').addClass('hidden');
                prependHistoryRow(data.review_id, data.requested_by, data.requested_at);
            })
            .catch(function (error) {
                Swal.fire('Gagal!', error.message || 'Terjadi kesalahan. Coba lagi.', 'error');
            })
            .finally(function () {
                btn.disabled = false;
                btn.innerHTML = originalHtml;
            });
        });
    });

    @can('review customer request price formulas')
    function postReview(btn, decision, note) {
        var originalHtml = btn.innerHTML;
        var buttons = $('#crp-review-actions .btn');
        var reviewUrl = btn.dataset.url;
        var reviewId = $('#crp-review-history tr[data-review-id]').first().data('review-id');
        var body = new FormData();
        body.append('decision', decision);
        if (note) body.append('note', note);

        buttons.prop('disabled', true);
        btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Memproses...';

        fetch(reviewUrl, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: body
        })
        .then(function (response) {
            return response.json().then(function (data) {
                if (! response.ok) throw new Error(data.message || (data.errors ? Object.values(data.errors)[0][0] : 'HTTP ' + response.status));
                return data;
            });
        })
        .then(function (data) {
            Swal.fire({ icon: 'success', title: 'Berhasil!', text: data.message, showConfirmButton: false, timer: 1500 });

            var reviewer = @json(Auth::user()->name);
            setPanelStatus(decision);
            setInfo($('#crp-review-info').html() + '<br><small>Direview oleh ' + $('<span>').text(reviewer).html() + ' pada ' + nowText() + '</small>');
            setNote(decision === 'revision' ? note : null);
            $('#crp-review-actions').addClass('hidden');
            if (decision === 'revision') {
                $('#crp-request-review').removeClass('hidden');
            } else {
                $('#crp-request-review').addClass('hidden');
            }
            setRowCells(reviewId, decision, decision === 'revision' ? note : null, reviewer, nowText());
        })
        .catch(function (error) {
            Swal.fire('Gagal!', error.message || 'Terjadi kesalahan. Coba lagi.', 'error');
        })
        .finally(function () {
            btn.innerHTML = originalHtml;
            buttons.prop('disabled', false);
        });
    }

    $(document).on('click', '.btn-review-crp', function () {
        var btn = this;

        if (btn.dataset.decision === 'accepted') {
            Swal.fire({
                title: 'Terima formulasi CRP ini?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, terima',
                cancelButtonText: 'Batal'
            }).then(function (result) {
                if (result.isConfirmed) postReview(btn, 'accepted', null);
            });
            return;
        }

        Swal.fire({
            title: 'Catatan revisi',
            input: 'textarea',
            inputPlaceholder: 'Tulis revisi yang diminta',
            showCancelButton: true,
            confirmButtonText: 'Kirim revisi',
            cancelButtonText: 'Batal',
            inputValidator: function (value) {
                if (! value || ! value.trim()) return 'Catatan revisi wajib diisi.';
            }
        }).then(function (result) {
            if (result.isConfirmed) postReview(btn, 'revision', result.value.trim());
        });
    });
    @endcan
});
</script>
@endpush
