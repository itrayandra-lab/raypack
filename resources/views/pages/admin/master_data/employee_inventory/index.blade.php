@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view employees')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-exclamation-triangle"></i> Akses Ditolak</h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-warning">
                    <h4><i class="fa fa-lock"></i> Anda tidak memiliki izin untuk mengakses halaman ini</h4>
                    <p>Silakan hubungi administrator untuk mendapatkan akses ke modul <strong>{{ $page }}</strong>.</p>
                    <hr>
                    <p class="mb-0">
                        <a href="{{ route('admin.dashboard') }}" class="btn btn-primary">
                            <i class="fa fa-home"></i> Kembali ke Dashboard
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
@else
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div class="panel-action">
                    <a href="{{ $shareUrl }}" target="_blank" rel="noopener" class="btn btn-success btn-sm">
                        <i class="fa fa-external-link"></i> <span>Buka Form</span>
                    </a>
                    <button type="button" class="btn btn-info btn-sm" data-toggle="modal" data-target="#shareModal">
                        <i class="fa fa-qrcode"></i> <span>Bagikan Form</span>
                    </button>
                    <div class="pull-right text-muted" style="line-height: 30px;">
                        <i class="fa fa-cube"></i> {{ number_format($totalItems, 0, ',', '.') }} barang
                        <span class="text-muted">&bull;</span>
                        <i class="fa fa-users"></i> {{ number_format($totalEmployees, 0, ',', '.') }} karyawan
                    </div>
                </div>

                <div class="table-responsive">
                    <table id="inventory-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Karyawan</th>
                                <th>Barang</th>
                                <th>Kategori</th>
                                <th>Kondisi</th>
                                <th>Tgl Diterima</th>
                                <th>Foto</th>
                                <th>Dicatat</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endcannot

<div class="modal fade" id="shareModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title"><i class="fa fa-qrcode"></i> Bagikan Form Inventaris</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body text-center">
                <p class="text-muted">Karyawan dapat membuka tautan ini tanpa login.</p>

                @if($qrDataUri)
                <img src="{{ $qrDataUri }}" alt="QR Form Inventaris Karyawan" style="width: 220px; max-width: 100%; padding: 8px; border: 1px solid #e2e8f0; border-radius: 12px;">
                @endif

                <div class="input-group" style="margin-top: 16px;">
                    <input type="text" id="shareUrl" class="form-control" value="{{ $shareUrl }}" readonly>
                    <span class="input-group-btn">
                        <button type="button" class="btn btn-primary" id="copyShareBtn">
                            <i class="fa fa-clipboard"></i> Salin
                        </button>
                    </span>
                </div>
                <p class="text-muted" style="margin-top: 10px; font-size: 12px; margin-bottom: 0;">
                    Tempel tautan di WhatsApp/grup, atau tunjukkan QR kepada karyawan.
                </p>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="detailModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title"><i class="fa fa-cube"></i> Detail Inventaris</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="inv-detail-grid">
                    <div class="inv-detail-item">
                        <label>Karyawan</label>
                        <div id="d_employee">-</div>
                    </div>
                    <div class="inv-detail-item">
                        <label>Divisi / Perusahaan</label>
                        <div id="d_division">-</div>
                    </div>
                    <div class="inv-detail-item">
                        <label>Nama Barang</label>
                        <div id="d_item_name">-</div>
                    </div>
                    <div class="inv-detail-item">
                        <label>Kategori</label>
                        <div id="d_category">-</div>
                    </div>
                    <div class="inv-detail-item">
                        <label>Merek / Model</label>
                        <div id="d_brand_model">-</div>
                    </div>
                    <div class="inv-detail-item">
                        <label>Nomor Seri</label>
                        <div id="d_serial_number">-</div>
                    </div>
                    <div class="inv-detail-item">
                        <label>Kondisi</label>
                        <div id="d_condition">-</div>
                    </div>
                    <div class="inv-detail-item">
                        <label>Tanggal Diterima</label>
                        <div id="d_received_date">-</div>
                    </div>
                    <div class="inv-detail-item inv-detail-full">
                        <label>Spesifikasi</label>
                        <div id="d_specifications" class="inv-detail-text">-</div>
                    </div>
                    <div class="inv-detail-item inv-detail-full">
                        <label>Catatan</label>
                        <div id="d_notes" class="inv-detail-text">-</div>
                    </div>
                    <div class="inv-detail-item inv-detail-full">
                        <label>Dicatat</label>
                        <div id="d_created_at">-</div>
                    </div>
                </div>

                <div id="d_photo_wrap" class="inv-detail-photo hidden">
                    <label>Foto Barang</label>
                    <a href="#" id="d_photo_link" target="_blank" rel="noopener">
                        <img src="" alt="Foto barang" id="d_photo">
                    </a>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .inventory-thumb {
        width: 46px;
        height: 46px;
        object-fit: cover;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        background: #f8fafc;
    }
    .inv-detail-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px 24px;
    }
    .inv-detail-full { grid-column: 1 / -1; }
    .inv-detail-item label {
        display: block;
        margin-bottom: 3px;
        color: #64748b;
        font-size: 11px;
        font-weight: 600;
        letter-spacing: .03em;
        text-transform: uppercase;
    }
    .inv-detail-item > div { color: #0f172a; font-size: 14px; }
    .inv-detail-text { white-space: pre-line; }
    .inv-detail-photo { margin-top: 18px; padding-top: 16px; border-top: 1px solid #eef2f6; }
    .inv-detail-photo label {
        display: block;
        margin-bottom: 7px;
        color: #64748b;
        font-size: 11px;
        font-weight: 600;
        letter-spacing: .03em;
        text-transform: uppercase;
    }
    .inv-detail-photo img {
        display: block;
        max-width: 100%;
        max-height: 320px;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
    }
    @media (max-width: 767px) {
        .inv-detail-grid { grid-template-columns: 1fr; }
        .inv-detail-item.inv-detail-full { grid-column: auto; }
    }
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function () {
    @can('view employees')
    const table = $('#inventory-table').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        ajax: {
            url: "{{ route('employee-inventories.index') }}",
            error: function (xhr, error, code) {
                console.log('Ajax error:', xhr.responseText);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Terjadi kesalahan saat memuat data: ' + xhr.status + ' ' + xhr.statusText
                });
            }
        },
        order: [[7, 'desc']],
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'employee_info', name: 'employee_info', orderable: false, searchable: true },
            { data: 'item_info', name: 'item_info', orderable: false, searchable: true },
            { data: 'category', name: 'category', orderable: true, searchable: true },
            { data: 'condition', name: 'condition', orderable: true, searchable: true },
            { data: 'received_date', name: 'received_date', orderable: true, searchable: false },
            { data: 'photo', name: 'photo', orderable: false, searchable: false },
            { data: 'created_at', name: 'created_at', orderable: true, searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ]
    });
    @endcan

    $(document).on('click', '.view-inventory', function () {
        const id = $(this).data('id');

        $.get("{{ url('portal/employee-inventories') }}/" + id)
            .done(function (data) {
                $('#d_employee').text(data.employee_name + ' (' + data.employee_number + ')');
                $('#d_division').text([data.division, data.company].filter(Boolean).join(' / ') || '-');
                $('#d_item_name').text(data.item_name || '-');
                $('#d_category').text(data.category || '-');
                $('#d_brand_model').text([data.brand, data.model].filter(Boolean).join(' / ') || '-');
                $('#d_serial_number').text(data.serial_number || '-');
                $('#d_condition').text(data.condition || '-');
                $('#d_received_date').text(data.received_date || '-');
                $('#d_specifications').text(data.specifications || '-');
                $('#d_notes').text(data.notes || '-');
                $('#d_created_at').text(data.created_at || '-');

                if (data.photo_url) {
                    $('#d_photo').attr('src', data.photo_url);
                    $('#d_photo_link').attr('href', data.photo_url);
                    $('#d_photo_wrap').removeClass('hidden');
                } else {
                    $('#d_photo').removeAttr('src');
                    $('#d_photo_link').removeAttr('href');
                    $('#d_photo_wrap').addClass('hidden');
                }

                $('#detailModal').modal('show');
            })
            .fail(function (xhr) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: xhr.responseJSON?.message || 'Gagal memuat detail inventaris.'
                });
            });
    });

    @can('delete employees')
    $(document).on('click', '.delete-inventory', function (e) {
        e.preventDefault();
        const form = $(this).closest('form');

        Swal.fire({
            title: 'Yakin ingin menghapus?',
            text: 'Data inventaris yang dihapus tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (!result.isConfirmed) return;

            $.ajax({
                url: form.attr('action'),
                method: 'POST',
                data: form.serialize(),
                success: function (response) {
                    table.ajax.reload();
                    Swal.fire({
                        icon: 'success',
                        title: 'Terhapus!',
                        text: response.message,
                        timer: 2000
                    });
                },
                error: function (xhr) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: xhr.responseJSON?.message || 'Gagal menghapus data inventaris.'
                    });
                }
            });
        });
    });
    @endcan

    $('#copyShareBtn').on('click', function () {
        const button = $(this);
        const input = document.getElementById('shareUrl');

        function copied() {
            button.html('<i class="fa fa-check"></i> Tersalin');
            window.setTimeout(function () {
                button.html('<i class="fa fa-clipboard"></i> Salin');
            }, 2000);
        }

        function fallbackCopy() {
            input.select();
            input.setSelectionRange(0, 99999);
            document.execCommand('copy');
            copied();
        }

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(input.value).then(copied).catch(fallbackCopy);
        } else {
            fallbackCopy();
        }
    });
});
</script>
@endpush
