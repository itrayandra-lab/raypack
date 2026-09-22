@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-leaf"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-condensed table-borderless">
                            <tr><td width="35%"><strong>Ingredient</strong></td><td>: {{ $ingredient->ingredient_name ?? '-' }}</td></tr>
                            <tr><td><strong>Kode</strong></td><td>: {{ $ingredient->ingredient_code ?? '-' }}</td></tr>
                            <tr><td><strong>Supplier</strong></td><td>: {{ $ingredient->supplier->full_name ?? '-' }}</td></tr>
                        </table>
                    </div>
                </div>

                <hr>

                <div class="panel panel-info">
                    <div class="panel-heading">
                        <h3 class="panel-title"><i class="fa fa-edit"></i> Input Data Halal</h3>
                    </div>
                    <div class="panel-body">
                        @can('update halal bahan baku')
                        <form id="halal-ingredient-form" method="POST" enctype="multipart/form-data">
                            @csrf

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Status Halal</label>
                                        <select name="halal_status" id="halal_status" class="form-control">
                                            <option value="Belum" {{ $ingredient->halal_status === 'Belum' ? 'selected' : '' }}>Belum</option>
                                            <option value="Halal" {{ $ingredient->halal_status === 'Halal' ? 'selected' : '' }}>Halal</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Lembaga Sertifikasi</label>
                                        <input type="text" name="halal_certification_body" id="halal_certification_body" class="form-control"
                                               value="{{ $ingredient->halal_certification_body }}"
                                               placeholder="Contoh: MUI, BPJPH, JAKIM">
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label>No. Sertifikat Halal</label>
                                <input type="text" name="halal_certificate_number" id="halal_certificate_number" class="form-control"
                                       value="{{ $ingredient->halal_certificate_number }}"
                                       placeholder="Contoh: 00150123456789">
                                <small class="text-muted"><i class="fa fa-info-circle"></i> Nomor Sertifikat Halal</small>
                            </div>

                            <div class="panel panel-info">
                                <div class="panel-heading" style="padding:6px 10px;">
                                    <strong><i class="fa fa-calendar"></i> Masa Berlaku Sertifikat Halal</strong>
                                </div>
                                <div class="panel-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Start Date (dd/mm/yyyy)</label>
                                                <input type="date" name="halal_certificate_start_date" id="halal_certificate_start_date" class="form-control" value="{{ $ingredient->halal_certificate_start_date ? $ingredient->halal_certificate_start_date->format('Y-m-d') : '' }}">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>End Date (dd/mm/yyyy)</label>
                                                <input type="date" name="halal_certificate_expired_date" id="halal_certificate_expired_date" class="form-control" value="{{ $ingredient->halal_certificate_expired_date ? $ingredient->halal_certificate_expired_date->format('Y-m-d') : '' }}">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group" style="margin-bottom:0;">
                                        <label>Attachment/Bukti File</label>
                                        <input type="file" name="halal_certificate_file" id="halal_certificate_file" class="form-control">
                                        @if($ingredient->halal_certificate_file_path)
                                            <small class="text-muted"><i class="fa fa-paperclip"></i> File terakhir: <a href="{{ asset('storage/' . $ingredient->halal_certificate_file_path) }}" target="_blank">Lihat file</a></small>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Keterangan</label>
                                <textarea name="notes" id="notes" class="form-control" rows="2"
                                          placeholder="Catatan atau keterangan tambahan..."></textarea>
                            </div>

                            <div class="form-group" style="margin-top: 10px;">
                                <button type="submit" class="btn btn-primary btn-block">
                                    <i class="fa fa-save"></i> Simpan Update
                                </button>
                            </div>
                        </form>
                        @else
                        <div class="alert alert-warning" style="margin-bottom:0;">
                            <i class="fa fa-lock"></i> Anda memiliki akses lihat, namun tidak memiliki izin untuk mengupdate data halal bahan baku.
                        </div>
                        @endcan
                    </div>
                </div>

                <div class="panel panel-success">
                    <div class="panel-heading">
                        <h3 class="panel-title"><i class="fa fa-check-circle"></i> Data Halal Saat Ini</h3>
                    </div>
                    <div class="panel-body">
                        <table class="table table-bordered" style="margin-bottom:0;">
                            <tr>
                                <td width="25%"><strong>Status</strong></td>
                                <td>
                                    <span class="label {{ $ingredient->halal_status_badge }}">{{ $ingredient->halal_status_label }}</span>
                                </td>
                            </tr>
                            <tr><td><strong>Lembaga Sertifikasi</strong></td><td>{{ $ingredient->halal_certification_body ?? '-' }}</td></tr>
                            <tr><td><strong>No. Sertifikat</strong></td><td><strong>{{ $ingredient->halal_certificate_number ?? '-' }}</strong></td></tr>
                            <tr><td><strong>Masa Berlaku</strong></td><td>
                                {{ $ingredient->halal_certificate_start_date ? $ingredient->halal_certificate_start_date->format('d/m/Y') : '-' }} s/d {{ $ingredient->halal_certificate_expired_date ? $ingredient->halal_certificate_expired_date->format('d/m/Y') : '-' }}
                            </td></tr>
                            <tr><td><strong>File</strong></td><td>
                                @if($ingredient->halal_certificate_file_path)
                                    <a href="{{ asset('storage/' . $ingredient->halal_certificate_file_path) }}" target="_blank" class="btn btn-xs btn-primary"><i class="fa fa-paperclip"></i> Lihat file</a>
                                @else
                                    -
                                @endif
                            </td></tr>
                        </table>
                    </div>
                </div>

                <h4 style="font-size:14px;font-weight:700;margin:20px 0 10px;"><i class="fa fa-history"></i> History Sertifikat Halal</h4>
                @if($halalHistories->isNotEmpty())
                    <table class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th>Version</th>
                                <th>Status</th>
                                <th>No. Sertifikat</th>
                                <th>Masa Berlaku</th>
                                <th>Diubah oleh</th>
                                <th>Tanggal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($halalHistories as $h)
                                <tr>
                                    <td>v{{ $h->version }}</td>
                                    <td>
                                        <span class="label {{ $h->halal_status === 'Halal' ? 'badge-success' : 'badge-warning' }}">{{ $h->halal_status === 'Halal' ? 'Halal' : 'Belum Halal' }}</span>
                                    </td>
                                    <td>{{ $h->halal_certificate_number ?? '-' }}</td>
                                    <td>
                                        {{ $h->halal_certificate_start_date ? $h->halal_certificate_start_date->format('d/m/Y') : '-' }} s/d {{ $h->halal_certificate_expired_date ? $h->halal_certificate_expired_date->format('d/m/Y') : '-' }}
                                    </td>
                                    <td>{{ $h->changedBy?->name ?? '-' }}</td>
                                    <td>{{ $h->created_at ? $h->created_at->format('d/m/Y H:i') : '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="text-muted text-center">Belum ada history.</div>
                @endif
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('#halal-ingredient-form').on('submit', function(e) {
        e.preventDefault();

        Swal.fire({
            title: 'Konfirmasi',
            text: 'Apakah Anda yakin ingin menyimpan update halal ini?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya, Simpan!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (!result.isConfirmed) return;

            Swal.fire({
                title: 'Menyimpan...',
                text: 'Mohon tunggu',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.ajax({
                url: '{{ route("halal.update-ingredient-doc", $ingredient->id) }}',
                method: 'POST',
                data: new FormData($('#halal-ingredient-form')[0]),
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
                        errorMessage = Object.values(xhr.responseJSON.errors).flat().join('<br>');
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
        });
    });
});
</script>
@endpush