@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        {{ session('success') }}
                    </div>
                @endif
                @if(session('warning'))
                    <div class="alert alert-warning alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        {{ session('warning') }}
                    </div>
                @endif
                @if(session('info'))
                    <div class="alert alert-info alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        {!! session('info') !!}
                    </div>
                @endif

                {{-- Filter --}}
                <form method="GET" action="{{ route('ppic.formula-revision.index') }}" style="margin-bottom:16px;">
                    <div class="row">
                        <div class="col-md-4">
                            <select name="status" class="form-control">
                                <option value="">-- Semua Status --</option>
                                <option value="pending"     {{ request('status') === 'pending'     ? 'selected' : '' }}>Menunggu R&D</option>
                                <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>Sedang Diproses</option>
                                <option value="selesai"     {{ request('status') === 'selesai'     ? 'selected' : '' }}>Selesai</option>
                                <option value="ditolak"     {{ request('status') === 'ditolak'     ? 'selected' : '' }}>Ditolak</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> Filter</button>
                            <a href="{{ route('ppic.formula-revision.index') }}" class="btn btn-default">Reset</a>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Tanggal</th>
                                <th>PO</th>
                                <th>Formulasi</th>
                                <th>Perubahan</th>
                                <th>Alasan</th>
                                <th>Pengaju</th>
                                <th>Status</th>
                                <th>Formula Baru</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($revisions as $i => $rev)
                            <tr>
                                <td>{{ $revisions->firstItem() + $i }}</td>
                                <td>{{ $rev->created_at->format('d/m/Y H:i') }}</td>
                                <td>
                                    <a href="{{ route('ppic.material-check.show', $rev->check_id) }}">
                                        {{ $rev->check->purchaseOrder->po_number ?? '-' }}
                                    </a>
                                </td>
                                <td>
                                    <a href="{{ route('formulas.show', $rev->formula_id) }}" target="_blank">
                                        {{ $rev->formula->formula_no ?? '-' }}
                                    </a>
                                </td>
                                <td>
                                    @foreach($rev->items as $item)
                                        <div style="margin-bottom:3px;">
                                            <span class="label label-{{ $item->type_color }}">{{ $item->type_label }}</span>
                                            @if($item->type === 'replace')
                                                <small>{{ $item->oldIngredient->name ?? '-' }} → <strong>{{ $item->newIngredient->name ?? '-' }}</strong></small>
                                            @else
                                                <small>+ <strong>{{ $item->newIngredient->name ?? '-' }}</strong></small>
                                            @endif
                                        </div>
                                    @endforeach
                                </td>
                                <td><small>{{ $rev->alasan }}</small></td>
                                <td>{{ $rev->requester->name ?? '-' }}</td>
                                <td>
                                    <span class="label label-{{ $rev->status_color }}">{{ $rev->status_label }}</span>
                                    @if($rev->rnd_note)
                                        <br><small class="text-muted">{{ $rev->rnd_note }}</small>
                                    @endif
                                </td>
                                <td>
                                    @if($rev->newFormula)
                                        <a href="{{ route('formulas.show', $rev->new_formula_id) }}" target="_blank" class="label label-success">
                                            {{ $rev->newFormula->formula_no }}
                                        </a>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td style="white-space:nowrap;">
                                    @if($rev->status === 'pending')
                                        {{-- R&D: mulai proses --}}
                                        <form action="{{ route('ppic.formula-revision.process', $rev->id) }}" method="POST" style="display:inline;">
                                            @csrf
                                            <button type="submit" class="btn btn-info btn-xs"
                                                onclick="return confirm('Mulai proses revisi? Anda akan diarahkan ke halaman formulasi.')">
                                                <i class="fa fa-play"></i> Proses
                                            </button>
                                        </form>
                                        <button type="button" class="btn btn-danger btn-xs"
                                            data-toggle="modal" data-target="#modal-tolak-{{ $rev->id }}">
                                            <i class="fa fa-times"></i> Tolak
                                        </button>
                                    @elseif($rev->status === 'in_progress')
                                        <a href="{{ route('formulas.show', $rev->formula_id) }}" target="_blank"
                                            class="btn btn-warning btn-xs">
                                            <i class="fa fa-external-link"></i> Buka Formulasi
                                        </a>
                                        <button type="button" class="btn btn-success btn-xs"
                                            data-toggle="modal" data-target="#modal-selesai-{{ $rev->id }}">
                                            <i class="fa fa-check"></i> Selesai
                                        </button>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="11" class="text-center text-muted">
                                    <i class="fa fa-inbox"></i> Tidak ada pengajuan revisi formulasi.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="text-center">
                    {{ $revisions->appends(request()->query())->links() }}
                </div>

            </div>
        </div>
    </div>
</div>

{{-- Modal Tolak --}}
@foreach($revisions as $rev)
@if($rev->status === 'pending')
<div class="modal fade" id="modal-tolak-{{ $rev->id }}" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-times"></i> Tolak Pengajuan Revisi</h4>
            </div>
            <form action="{{ route('ppic.formula-revision.reject', $rev->id) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <p>Tolak pengajuan revisi formulasi <strong>{{ $rev->formula->formula_no ?? '-' }}</strong> dari PO <strong>{{ $rev->check->purchaseOrder->po_number ?? '-' }}</strong>.</p>
                    <div class="form-group">
                        <label>Alasan Penolakan <span class="text-danger">*</span></label>
                        <textarea name="rnd_note" class="form-control" rows="3" required placeholder="Jelaskan alasan penolakan..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger"><i class="fa fa-times"></i> Tolak</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- Modal Selesai --}}
@if($rev->status === 'in_progress')
<div class="modal fade" id="modal-selesai-{{ $rev->id }}" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-check"></i> Selesaikan Revisi Formulasi</h4>
            </div>
            <form action="{{ route('ppic.formula-revision.complete', $rev->id) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-info" style="font-size:12px;">
                        Masukkan nomor formulasi baru (hasil trial) yang sudah di-release.
                    </div>
                    <div class="form-group">
                        <label>Formula Baru (Hasil Trial) <span class="text-danger">*</span></label>
                        <select name="new_formula_id" class="form-control select2-formula" required style="width:100%;">
                            <option value="">-- Cari / Pilih Formula --</option>
                            @foreach(\App\Models\Formula::where('status', 'release')->orderByDesc('id')->limit(200)->get() as $f)
                                <option value="{{ $f->id }}">{{ $f->formula_no }} — {{ $f->product_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Catatan R&D</label>
                        <textarea name="rnd_note" class="form-control" rows="2" placeholder="Catatan tambahan (opsional)"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success"><i class="fa fa-check"></i> Konfirmasi Selesai</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endforeach

@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .select2-container--default .select2-selection--single { height:34px; border:1px solid #ccc; border-radius:4px; }
    .select2-container--default .select2-selection--single .select2-selection__rendered { line-height:34px; }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height:34px; }
    .select2-dropdown { z-index: 9999; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function () {
    // Init Select2 saat modal selesai dibuka
    $('[id^="modal-selesai-"]').on('shown.bs.modal', function () {
        $(this).find('.select2-formula').select2({
            dropdownParent: $(this),
            placeholder: '-- Cari nomor / nama formulasi --',
            allowClear: true,
            width: '100%',
        });
    });
});
</script>
@endpush
