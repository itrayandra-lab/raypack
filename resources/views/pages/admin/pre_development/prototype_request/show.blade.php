@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@php
    $statusMap = \App\Models\PrototypeRequest::$statusMap;
    $current   = $statusMap[$prototypeRequest->status] ?? ['label' => $prototypeRequest->status, 'color' => 'default'];
@endphp

<div class="row">
    <div class="col-md-8 col-md-offset-2">

        @if(session('success'))
            <div class="alert alert-success alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                {{ session('success') }}
            </div>
        @endif

        {{-- Detail Panel --}}
        <div class="panel panel-primary">
            <div class="panel-heading" style="display:flex; justify-content:space-between; align-items:center;">
                <h3 class="panel-title">{{ $page }}</h3>
                <span class="badge badge-{{ $current['color'] }}" style="font-size:13px; padding:5px 12px;">
                    {{ $current['label'] }}
                </span>
            </div>
            <div class="panel-body">
                <table class="table table-bordered">
                    <tr>
                        <th width="30%">No Request</th>
                        <td>{{ $prototypeRequest->no_request }}</td>
                    </tr>
                    <tr>
                        <th>No Formulasi</th>
                        <td>{{ $prototypeRequest->no_formulasi }}</td>
                    </tr>
                    <tr>
                        <th>Nama Produk</th>
                        <td>{{ $prototypeRequest->nama_produk ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th>Netto</th>
                        <td>{{ number_format($prototypeRequest->netto, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <th>Satuan</th>
                        <td>{{ $prototypeRequest->satuan ? $prototypeRequest->satuan->symbol . ' — ' . $prototypeRequest->satuan->name : '-' }}</td>
                    </tr>
                    <tr>
                        <th>Quantity</th>
                        <td>{{ number_format($prototypeRequest->quantity, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <th>Kemasan</th>
                        <td>{{ $prototypeRequest->kemasan ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th>Keterangan</th>
                        <td>{{ $prototypeRequest->keterangan ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th>Dibuat Oleh</th>
                        <td>{{ $prototypeRequest->creator ? $prototypeRequest->creator->name : '-' }}</td>
                    </tr>
                    <tr>
                        <th>Tanggal Dibuat</th>
                        <td>{{ $prototypeRequest->created_at->format('d/m/Y H:i') }}</td>
                    </tr>
                    @if($prototypeRequest->reviewer)
                    <tr>
                        <th>Direview Oleh</th>
                        <td>{{ $prototypeRequest->reviewer->name }}</td>
                    </tr>
                    <tr>
                        <th>Tanggal Review</th>
                        <td>{{ $prototypeRequest->reviewed_at ? $prototypeRequest->reviewed_at->format('d/m/Y H:i') : '-' }}</td>
                    </tr>
                    @endif
                    @if($prototypeRequest->review_note)
                    <tr>
                        <th>Catatan Review</th>
                        <td>{{ $prototypeRequest->review_note }}</td>
                    </tr>
                    @endif
                </table>

                {{-- Tombol aksi sejajar --}}
                <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top:12px;">
                    <a href="{{ route('prototype-requests.index') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                    @can('edit prototype requests')
                        @if(in_array($prototypeRequest->status, ['new', 'rejected']))
                        <a href="{{ route('prototype-requests.edit', $prototypeRequest->id) }}" class="btn btn-warning">
                            <i class="fa fa-edit"></i> Edit
                        </a>
                        @endif
                    @endcan
                    @can('delete prototype requests')
                        @if($prototypeRequest->status === 'new')
                        <form action="{{ route('prototype-requests.destroy', $prototypeRequest->id) }}" method="POST"
                            onsubmit="return confirm('Yakin ingin menghapus data ini?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-danger">
                                <i class="fa fa-trash"></i> Hapus
                            </button>
                        </form>
                        @endif
                    @endcan
                    @can('review prototype requests')
                        @if(!in_array($prototypeRequest->status, ['sent']))
                        <button class="btn btn-primary" data-toggle="modal" data-target="#modalReview">
                            <i class="fa fa-check-circle"></i> Update Status
                        </button>
                        @endif
                    @endcan
                </div>
            </div>
        </div>

    </div>
</div>

{{-- Modal Review --}}
@can('review prototype requests')
<div class="modal fade" id="modalReview" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route('prototype-requests.update-status', $prototypeRequest->id) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title"><i class="fa fa-check-circle"></i> Update Status Permintaan</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-control" required>
                            <option value="">Pilih Status</option>
                            @foreach(\App\Models\PrototypeRequest::$statusMap as $key => $val)
                                @if($key !== 'new')
                                <option value="{{ $key }}" {{ $prototypeRequest->status === $key ? 'selected' : '' }}>
                                    {{ $val['label'] }}
                                </option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Catatan Review</label>
                        <textarea name="review_note" class="form-control" rows="3"
                            placeholder="Alasan penolakan, catatan proses, dll...">{{ $prototypeRequest->review_note }}</textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

@endsection
