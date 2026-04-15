@extends('layouts.admin.app')
@section('title', 'Proses Quality Control')
@section('content')
<div class="row">
    <div class="col-md-8 col-md-offset-2">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Proses Quality Control</h3>
            </div>
            <div class="panel-body">

                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                @endif

                {{-- Info Stok --}}
                <div class="panel panel-default">
                    <div class="panel-heading"><strong>Informasi Stok</strong></div>
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-6">
                                <dl class="dl-horizontal">
                                    <dt>Batch Number</dt>
                                    <dd>{{ $stock->batch_number }}</dd>
                                    <dt>Nama Item</dt>
                                    <dd>{{ optional($stock->item)->ingredient_name ?? '-' }}</dd>
                                    <dt>Supplier</dt>
                                    <dd>{{ optional($stock->supplier)->supplier_name ?? optional($stock->supplier)->full_name ?? '-' }}</dd>
                                </dl>
                            </div>
                            <div class="col-md-6">
                                <dl class="dl-horizontal">
                                    <dt>Qty Total</dt>
                                    <dd>{{ fmt_qty($stock->qty_total) }} {{ uom_lowest_label($stock->uom) }}</dd>
                                    <dt>Tanggal Masuk</dt>
                                    <dd>{{ $stock->date_in ? $stock->date_in->format('d/m/Y') : '-' }}</dd>
                                    <dt>Status QC</dt>
                                    <dd>
                                        @php
                                            $badgeMap = ['Check QC' => 'warning', 'Karantina' => 'info'];
                                            $badge = $badgeMap[$stock->status_qc] ?? 'default';
                                        @endphp
                                        <span class="label label-{{ $badge }}">{{ $stock->status_qc }}</span>
                                    </dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Form Proses QC --}}
                <form action="{{ route('warehouse.qc.update', $stock) }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <div class="form-group {{ $errors->has('qty_sampling') ? 'has-error' : '' }}">
                        <label>Qty Sampling</label>
                        <input type="number" name="qty_sampling" class="form-control"
                               value="{{ old('qty_sampling') }}" step="0.001" min="0"
                               placeholder="Kosongkan jika tidak ada sampling">
                        <span class="help-block">Jumlah qty yang diambil sebagai sampel (opsional).</span>
                        @error('qty_sampling')<span class="help-block text-danger">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group {{ $errors->has('status') ? 'has-error' : '' }}">
                        <label>Status QC <span class="text-danger">*</span></label>
                        <select name="status" class="form-control" required>
                            <option value="">-- Pilih Status --</option>
                            @foreach(['Release', 'Tolak', 'Karantina'] as $s)
                                <option value="{{ $s }}" {{ old('status') == $s ? 'selected' : '' }}>{{ $s }}</option>
                            @endforeach
                        </select>
                        @error('status')<span class="help-block text-danger">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group {{ $errors->has('notes') ? 'has-error' : '' }}">
                        <label>Catatan</label>
                        <textarea name="notes" class="form-control" rows="3"
                                  placeholder="Catatan hasil QC (opsional)...">{{ old('notes') }}</textarea>
                        @error('notes')<span class="help-block text-danger">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group {{ $errors->has('coa_file') ? 'has-error' : '' }}">
                        <label>Upload COA (Certificate of Analysis)</label>
                        <input type="file" name="coa_file" class="form-control"
                               accept=".pdf,.jpg,.jpeg,.png">
                        <span class="help-block">Format: pdf, jpg, jpeg, png — maks 5MB (opsional).</span>
                        @if($stock->coa)
                            <p class="help-block">
                                <i class="fa fa-paperclip"></i>
                                COA saat ini:
                                <a href="{{ asset('storage/' . $stock->coa->file_path) }}" target="_blank">
                                    Lihat File
                                </a>
                                (upload baru akan menggantikan file lama)
                            </p>
                        @endif
                        @error('coa_file')<span class="help-block text-danger">{{ $message }}</span>@enderror
                    </div>

                    <hr>
                    <div class="row">
                        <div class="col-md-12">
                            <a href="{{ route('warehouse.qc.antrian') }}" class="btn btn-default">
                                <i class="fa fa-arrow-left"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-check"></i> Simpan Hasil QC
                            </button>
                        </div>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>
@endsection
