@extends('layouts.admin.app')
@section('title', $page)

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet" />
@endpush

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-certificate"></i> {{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-12">
                        <div class="pull-right">
                            @can('edit hki')
                            <a href="{{ route('registration.hki.edit', $hki->id) }}" class="btn btn-warning btn-sm">
                                <i class="fa fa-edit"></i> Edit
                            </a>
                            @endcan
                            @can('delete hki')
                            <button type="button" id="deleteHki" class="btn btn-danger btn-sm" data-id="{{ $hki->id }}">
                                <i class="fa fa-trash"></i> Hapus
                            </button>
                            @endcan
                            <a href="{{ route('registration.hki.index') }}" class="btn btn-default btn-sm">
                                <i class="fa fa-arrow-left"></i> Kembali
                            </a>
                        </div>
                        <div class="clearfix"></div>
                        <hr>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-condensed">
                            <tr>
                                <th width="35%">Customer</th>
                                <td>{{ $hki->customer->nama_customer ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Merek / Brand</th>
                                <td><strong>{{ $hki->brand->brand_name ?? '-' }}</strong></td>
                            </tr>
                            <tr>
                                <th>Tanggal Pengajuan</th>
                                <td>{{ $hki->created_at ? $hki->created_at->translatedFormat('d F Y H:i') : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Diajukan Oleh</th>
                                <td>{{ $hki->creator->name ?? '-' }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-condensed">
                            <tr>
                                <th width="35%">Email</th>
                                <td>{{ $hki->email }}</td>
                            </tr>
                            <tr>
                                <th>No. HP</th>
                                <td>{{ $hki->phone }}</td>
                            </tr>
                            <tr>
                                <th>Alamat Surat Menyurat</th>
                                <td>{{ $hki->mailing_address }}</td>
                            </tr>
                        </table>
                    </div>
                </div>

                <hr>

                <h4><i class="fa fa-list-ol"></i> Kelas HKI</h4>
                <div style="margin-bottom: 20px;">
                    @forelse($hki->classes->sortBy('class_number') as $class)
                    <span class="label label-primary" style="font-size: 13px; display: inline-block; margin: 0 6px 6px 0; padding: 6px 10px;">
                        Kelas {{ $class->class_number }}
                    </span>
                    @empty
                    <span class="text-muted">Belum ada kelas HKI.</span>
                    @endforelse
                </div>

                <hr>

                <h4><i class="fa fa-paperclip"></i> Dokumen Pendukung</h4>
                <div class="row">
                    <div class="col-md-4">
                        @php($ktpExtension = strtolower(pathinfo($hki->ktp_file, PATHINFO_EXTENSION)))
                        <div class="panel panel-default">
                            <div class="panel-heading"><strong>KTP ({{ strtoupper($ktpExtension) }})</strong></div>
                            <div class="panel-body text-center">
                                @if($ktpExtension === 'pdf')
                                <a href="{{ asset('storage/' . $hki->ktp_file) }}" target="_blank" class="btn btn-danger">
                                    <i class="fa fa-file-pdf-o"></i> Lihat KTP
                                </a>
                                @elseif(in_array($ktpExtension, ['doc', 'docx']))
                                <a href="{{ asset('storage/' . $hki->ktp_file) }}" target="_blank" class="btn btn-primary">
                                    <i class="fa fa-file-word-o"></i> Lihat KTP ({{ strtoupper($ktpExtension) }})
                                </a>
                                @else
                                <a href="{{ asset('storage/' . $hki->ktp_file) }}" target="_blank">
                                    <img src="{{ asset('storage/' . $hki->ktp_file) }}" alt="KTP"
                                        style="max-width: 100%; max-height: 180px; border: 1px solid #ddd; border-radius: 4px; padding: 4px;">
                                </a>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="panel panel-default">
                            <div class="panel-heading"><strong>Logo</strong></div>
                            <div class="panel-body text-center">
                                <a href="{{ asset('storage/' . $hki->logo_file) }}" target="_blank">
                                    <img src="{{ asset('storage/' . $hki->logo_file) }}" alt="Logo {{ $hki->brand->brand_name ?? '' }}"
                                        style="max-width: 100%; max-height: 180px; border: 1px solid #ddd; border-radius: 4px; padding: 4px;">
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="panel panel-default">
                            <div class="panel-heading"><strong>TTD Elektronik Pemilik Merek</strong></div>
                            <div class="panel-body text-center">
                                <a href="{{ asset('storage/' . $hki->signature_file) }}" target="_blank">
                                    <img src="{{ asset('storage/' . $hki->signature_file) }}" alt="TTD Pemilik Merek"
                                        style="max-width: 100%; max-height: 180px; border: 1px solid #ddd; border-radius: 4px; padding: 4px;">
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('#deleteHki').on('click', function() {
        const hkiId = $(this).data('id');

        Swal.fire({
            title: 'Hapus Pengajuan HKI?',
            text: 'Data pengajuan beserta kelas dan dokumennya akan dihapus permanen!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ url('portal/registration/hki') }}/" + hkiId,
                    type: 'DELETE',
                    data: {
                        _token: "{{ csrf_token() }}"
                    },
                    success: function(response) {
                        if (response.success) {
                            window.location.href = "{{ route('registration.hki.index') }}";
                        } else {
                            Swal.fire('Error', response.message, 'error');
                        }
                    },
                    error: function(xhr) {
                        Swal.fire('Error', xhr.responseJSON?.message || 'Terjadi kesalahan saat menghapus data', 'error');
                    }
                });
            }
        });
    });
});
</script>
@endpush
