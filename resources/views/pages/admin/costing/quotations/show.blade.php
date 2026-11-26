@extends('layouts.admin.app')

@section('title', 'Quotation')

@section('content')
@php
    $isApproved = $quotation->isApproved();
    $fmt = fn ($v) => number_format((float) $v, 0, ',', '.');
    $fmtNetto = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', '.'), '0'), ',');
@endphp
<div class="row">
    <div class="col-md-12">
        @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
        @if(session('error')) <div class="alert alert-danger">{{ session('error') }}</div> @endif

        <div class="panel panel-primary">
            <div class="panel-heading clearfix">
                <h3 class="panel-title pull-left">Quotation {{ $quotation->label() }}
                    <span class="label {{ $isApproved ? 'label-success' : 'label-warning' }}">{{ $isApproved ? 'Disetujui' : 'Draft' }}</span>
                </h3>
            </div>
            <div class="panel-body">
                <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; margin-bottom:15px;">
                    <p style="margin:0;"><strong>Customer:</strong> {{ $quotation->customer?->full_name ?? '-' }} &nbsp;&nbsp; <strong>Perusahaan:</strong> {{ $quotation->company?->nama ?? '-' }}</p>

                    {{-- Tombol aksi sejajar dengan info customer, di pojok kanan --}}
                    <div class="hpp-actions">
                        <a class="btn btn-default btn-sm" href="{{ route('costing.quotations.index') }}">Kembali</a>
                        <a class="btn btn-danger btn-sm" href="{{ route('costing.quotations.pdf', $quotation) }}" target="_blank" rel="noopener"><i class="fa fa-file-pdf-o"></i> Preview PDF</a>
                        @can('edit quotations')
                        <button type="button" class="btn btn-info btn-sm" id="btn-share-quotation" data-url="{{ route('costing.quotations.share', $quotation) }}">
                            <i class="fa fa-link"></i> Bagikan Link
                        </button>
                        @if(! $isApproved)
                            <a class="btn btn-warning btn-sm" href="{{ route('costing.quotations.edit', $quotation) }}"><i class="fa fa-edit"></i> Edit</a>
                        @endif
                        @endcan
                        @can('approve quotations')
                            @if(! $isApproved)
                                <form method="POST" action="{{ route('costing.quotations.approve', $quotation) }}" style="display:inline" id="form-approve-quotation">
                                    @csrf
                                    <button type="submit" class="btn btn-success btn-sm"><i class="fa fa-check"></i> ACC</button>
                                </form>
                            @endif
                        @endcan
                        @can('create quotations')
                            @if($isApproved)
                                <form method="POST" action="{{ route('costing.quotations.revise', $quotation) }}" style="display:inline" id="form-revise-quotation">
                                    @csrf
                                    <button type="submit" class="btn btn-warning btn-sm"><i class="fa fa-refresh"></i> Buat Revisi</button>
                                </form>
                            @endif
                        @endcan
                    </div>
                </div>

                <div class="alert alert-success" id="share-link-box" style="display:{{ session('share_url') ? 'block' : 'none' }}; margin-top:10px;">
                    <strong>Link persetujuan customer:</strong><br>
                    <div class="input-group">
                        <input type="text" class="form-control" id="share-link-url" value="{{ session('share_url', '') }}" readonly onclick="this.select()">
                        <span class="input-group-btn">
                            <button type="button" class="btn btn-default" id="btn-copy-share-link"><i class="fa fa-copy"></i> Salin</button>
                        </span>
                    </div>
                    <small class="text-muted">Bagikan link ini ke customer. Tidak perlu login.</small>
                </div>

                @if($quotation->isJasa())
                <div class="table-responsive">
                    <table class="table table-bordered" style="font-size:13px;">
                        <thead>
                            <tr>
                                <th style="width:45px">No</th>
                                <th>Nama Item</th>
                                <th style="width:170px">Harga (Rp)</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($quotation->items as $item)
                            <tr>
                                <td class="text-center">{{ $loop->iteration }}</td>
                                <td>
                                    <strong>{{ $item->item_name ?: '-' }}</strong>
                                    <br><span class="label {{ $item->status === 'disetujui' ? 'label-success' : ($item->status === 'revisi' ? 'label-danger' : 'label-warning') }}">{{ $item->statusLabel() }}</span>
                                    @if($item->status === 'revisi' && $item->feedback_note)<br><small class="text-danger">Revisi: {{ $item->feedback_note }}</small>@endif
                                    @if($item->feedback_name)<br><small class="text-muted">Oleh {{ $item->feedback_name }} · {{ $item->feedback_at?->format('d/m/Y H:i') }}</small>@endif
                                </td>
                                <td class="text-right"><strong>{{ $fmt($item->price) }}</strong></td>
                                <td>{{ $item->keterangan ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted">Belum ada item di quotation ini.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                @else
                <div class="table-responsive">
                    <table class="table table-bordered" style="font-size:13px;">
                        <thead>
                            <tr>
                                <th style="width:45px">No</th>
                                <th>Nama Item</th>
                                <th style="width:90px">MoQ (Pcs)</th>
                                <th style="width:90px">Netto (g/ml)</th>
                                <th style="width:150px">Penawaran Harga/Pcs</th>
                                <th>Ket</th>
                            </tr>
                        </thead>
                        @forelse($quotation->items as $item)
                            @php
                                $rows = $item->hpp?->quotationRows ?? collect();
                                $span = max($rows->count(), 1);
                            @endphp
                            <tbody>
                            @forelse($rows as $row)
                                <tr>
                                    @if($loop->first)
                                        <td class="text-center" rowspan="{{ $span }}">{{ $loop->parent->iteration }}</td>
                                        <td rowspan="{{ $span }}">
                                            <strong>{{ $item->hpp?->formula?->product_name ?? '-' }}</strong><br>
                                            <small class="text-muted">{{ $item->hpp?->hpp_no ?? '-' }} · {{ $item->hpp?->formula_number ?? '-' }}</small>
                                            <br><span class="label {{ $item->status === 'disetujui' ? 'label-success' : ($item->status === 'revisi' ? 'label-danger' : 'label-warning') }}">{{ $item->statusLabel() }}</span>
                                            @if($item->status === 'revisi' && $item->feedback_note)<br><small class="text-danger">Revisi: {{ $item->feedback_note }}</small>@endif
                                            @if($item->feedback_name)<br><small class="text-muted">Oleh {{ $item->feedback_name }} · {{ $item->feedback_at?->format('d/m/Y H:i') }}</small>@endif
                                        </td>
                                    @endif
                                    <td class="text-right">{{ $fmt($row->moq) }}</td>
                                    <td class="text-right">{{ $fmtNetto($row->netto_ml) }}</td>
                                    <td class="text-right"><strong>{{ $fmt($row->offer_price) }}</strong></td>
                                    <td>{{ $row->keterangan ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="text-center">{{ $loop->iteration }}</td>
                                    <td>
                                        <strong>{{ $item->hpp?->formula?->product_name ?? '-' }}</strong><br>
                                        <small class="text-muted">{{ $item->hpp?->hpp_no ?? '-' }}</small>
                                    </td>
                                    <td colspan="4" class="text-center text-muted">HPP ini belum punya baris harga per MOQ.</td>
                                </tr>
                            @endforelse
                            </tbody>
                        @empty
                            <tbody>
                                <tr><td colspan="6" class="text-center text-muted">Belum ada produk di quotation ini.</td></tr>
                            </tbody>
                        @endforelse
                    </table>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    var btn = document.getElementById('btn-share-quotation');
    var box = document.getElementById('share-link-box');
    var input = document.getElementById('share-link-url');
    var copyBtn = document.getElementById('btn-copy-share-link');

    function notifyCopied() {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: 'Link tersalin',
            showConfirmButton: false,
            timer: 1200
        });
    }

    if (btn) {
        btn.addEventListener('click', function () {
            var original = btn.innerHTML;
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
                if (! response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                return response.json();
            })
            .then(function (data) {
                input.value = data.share_url;
                box.style.display = 'block';
                Swal.fire({
                    icon: 'success',
                    title: 'Link siap!',
                    text: 'Link persetujuan customer sudah dibuat.',
                    showConfirmButton: false,
                    timer: 1500
                });
            })
            .catch(function () {
                Swal.fire('Gagal!', 'Tidak bisa membuat link. Coba lagi.', 'error');
            })
            .finally(function () {
                btn.disabled = false;
                btn.innerHTML = original;
            });
        });
    }

    if (copyBtn) {
        copyBtn.addEventListener('click', function () {
            input.select();
            input.setSelectionRange(0, 99999);

            var copied = false;
            try {
                copied = document.execCommand('copy');
            } catch (e) {}

            if (copied) {
                notifyCopied();
            } else if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(input.value).then(notifyCopied, function () {
                    Swal.fire('Salin manual', 'Tekan Ctrl+C untuk menyalin link.', 'info');
                });
            } else {
                Swal.fire('Salin manual', 'Tekan Ctrl+C untuk menyalin link.', 'info');
            }
        });
    }

    var approveForm = document.getElementById('form-approve-quotation');
    if (approveForm) {
        approveForm.addEventListener('submit', function (e) {
            e.preventDefault();

            Swal.fire({
                title: 'Setujui quotation ini?',
                text: 'HPP di dalamnya akan terkunci.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, setujui',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then(function (result) {
                if (result.isConfirmed) {
                    approveForm.submit();
                }
            });
        });
    }

    var reviseForm = document.getElementById('form-revise-quotation');
    if (reviseForm) {
        reviseForm.addEventListener('submit', function (e) {
            e.preventDefault();

            Swal.fire({
                title: 'Buat revisi quotation?',
                text: 'HPP akan disalin dan bisa diedit.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#f0ad4e',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, buat revisi',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then(function (result) {
                if (result.isConfirmed) {
                    reviseForm.submit();
                }
            });
        });
    }
})();
</script>
@endpush
@endsection
