@extends('layouts.admin.app')
@section('title', 'Detail Surat Jalan')
@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<style>
    .table-display td {
        padding: 8px;
        vertical-align: top;
    }
    .table-display tr td:first-child {
        font-weight: 600;
        width: 180px;
    }
    .status-badge {
        padding: 2px 5px;
        border-radius: 50px;
        font-size: 10px;
        color: #fff;
        font-weight: 300;
        text-transform: capitalize;
        white-space: nowrap;
        display: inline-block;
    }
    .status-success { background-color: #00a65a; }
    .status-delivery { background-color: #00a65a; color: rgb(255, 255, 255);}
    .status-reject { background-color: #dd4b39; }
    .status-revision { background-color: #f39c12; }
    .status-pending { background-color: #777; }
    #items-table th,
    #items-table td {
        text-align: center;
        vertical-align: middle;
    }
    #items-table td:nth-child(2) {
        text-align: left;
    }
</style>
@endpush
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Detail Delivery Note / Surat Jalan</h3>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table-display">
                            <tbody>
                                <tr>
                                    <td>Nomor Pengiriman</td>
                                    <td>: <strong>{{ $deliveryNote->delivery_number }}</strong></td>
                                </tr>
                                <tr>
                                    <td>Tanggal</td>
                                    <td>: {{ \Carbon\Carbon::parse($deliveryNote->date)->translatedFormat('d F Y') }}</td>
                                </tr>
                                <tr>
                                    <td>Customer</td>
                                    <td>: {{ $deliveryNote->customer->prefix ?? '' }} {{ $deliveryNote->customer->name ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td>Status DN</td>
                                    <td>:
                                        <span class="status-badge status-{{ strtolower($deliveryNote->status) }}">
                                            {{ ucfirst($deliveryNote->status) }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table-display">
                            <tbody>
                                <tr>
                                    <td>Pengirim</td>
                                    <td>: {{ $deliveryNote->sender }}</td>
                                </tr>
                                <tr>
                                    <td>Penerima</td>
                                    <td>: {{ $deliveryNote->receiver }}</td>
                                </tr>
                                <tr>
                                    <td>Kode Pengiriman</td>
                                    <td>: {{ $deliveryNote->delivery_code ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td>Alamat</td>
                                    <td>: {!! nl2br(e($deliveryNote->address)) !!}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-color panel-success">
            <div class="panel-heading">
                <h3 class="panel-title">Daftar Item & Feedback Customer</h3>
            </div>
            <div class="panel-body">
                <div class="table-responsive">
                    <table id="items-table" class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th width="5%">No</th>
                                <th>Formulasi / Produk</th>
                                <th width="8%">Netto</th>
                                <th width="5%">Satuan</th>
                                <th width="5%">Jumlah</th>
                                <th width="12%">Status Sampel</th>
                                <th width="20%">Catatan</th>
                                <th width="12%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($deliveryNote->details as $detail)
                                <tr id="row-{{ $detail->id }}">
                                    <td>{{ $loop->iteration }}.</td>
                                    <td>
                                        <small><code>{{ $detail->formulation->code }}</code></small><br>
                                        <small>{{ $detail->formulation->request->product_name ?? $detail->formulation->code ?? 'N/A' }}</small>
                                    </td>
                                    <td>{{ $detail->netto }}</td>
                                    <td>{{ $detail->unit }}</td>
                                    <td>{{ $detail->quantity }}</td>
                                    <td class="status-cell">
                                        <span class="status-badge status-{{ strtolower($detail->sample_status ?? 'pending') }}">
                                            {{ $detail->sample_status ? ucfirst($detail->sample_status) : 'Menunggu Feedback' }}
                                        </span>
                                    </td>
                                    <td class="revision-note-cell">
                                        {{ $detail->revision_note ?? '-' }}
                                    </td>
                                    <td class="action-cell">
                                        <button type="button" class="btn btn-xs btn-info btn-update-marketing"
                                            data-toggle="modal"
                                            data-target="#modalUpdateMarketing"
                                            data-id="{{ $detail->id }}"
                                            data-status="{{ $detail->sample_status }}"
                                            data-note="{{ $detail->revision_note }}"
                                            data-formulation-id="{{ $detail->formulation_id }}"
                                            data-request-id="{{ $detail->formulation->request_sample_id ?? '' }}">
                                            <i class="fa fa-comments"></i> Feedback
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center">Tidak ada item detail.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="panel">
            <div class="panel-body text-right">
                <button type="button" onclick="history.back()" class="btn btn-default">Kembali</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalUpdateMarketing" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="formUpdateMarketing" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="_method" value="PUT">
                <div class="modal-header">
                    <h5 class="modal-title">Feedback Customer & Notifikasi Produk</h5>
                    <button type="button" class="close" data-dismiss="modal">×</button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="mkt_detail_id" name="detail_id">
                    <input type="hidden" id="pnr_formulation_id" name="formulation_id">
                    <input type="hidden" id="pnr_request_sample_id" name="request_sample_id">

                    <div class="form-group">
                        <label class="required">Status Sampel</label>
                        <select class="form-control" id="mkt_sample_status" name="sample_status" required>
                            <option value="">- Pilih Status -</option>
                            <option value="success">Success (ACC)</option>
                            <option value="reject">Reject (Ditolak)</option>
                            <option value="revision">Revision (Revisi)</option>
                        </select>
                    </div>
                   
                    <div class="form-group" id="mkt_revision_note_group" style="display:none;">
                        <label class="required">Catatan Revisi / Penolakan</label>
                        <textarea class="form-control" id="mkt_revision_note" name="revision_note" rows="3" placeholder="Jelaskan alasan..."></textarea>
                    </div>

                    <div id="pnr_group" style="display:none; border-top: 1px dashed #ddd; padding-top: 15px; margin-top: 15px;">
                        <h5 style="margin-top:0; font-weight:bold;">Data Product Notification Request</h5>
                        
                        <div class="form-group">
                            <label class="required">Pilih Produk Jadi</label>
                            <select class="form-control select2" id="pnr_product_id" name="product_id" style="width: 100%;">
                                <option value="">- Pilih Produk -</option>
                                @foreach($products as $product)
                                    <option value="{{ $product->id }}">{{ $product->name }}</option>
                                @endforeach
                            </select>
                        </div>

                         <div class="form-group" id="mkt_file_attachment_group" >
                            <label>Upload Dokumen / Bukti</label>
                            <input type="file" class="form-control" name="file_attachment" id="mkt_file_attachment">
                        </div>


                        <div class="form-group">
                            <label>Notes (Catatan PNR)</label>
                            <textarea class="form-control" name="pnr_notes" id="pnr_notes" rows="3" placeholder="Catatan PNR..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnSaveMarketing">Simpan Feedback</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.js"></script>
<script>
$(document).ready(function() {
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    $('#mkt_sample_status').on('change', function() {
        const status = $(this).val();
        
        if (status === 'reject' || status === 'revision') {
            $('#mkt_revision_note_group').slideDown();
            $('#mkt_revision_note').prop('required', true);
            $('#pnr_group').slideUp();
            $('#pnr_product_id').prop('required', false);
        } else if (status === 'success') {
            $('#mkt_revision_note_group').slideUp();
            $('#mkt_revision_note').prop('required', false).val('');
            $('#pnr_group').slideDown();
            $('#pnr_product_id').prop('required', true);
        } else {
            $('#mkt_revision_note_group').slideUp();
            $('#pnr_group').slideUp();
            $('#mkt_revision_note').prop('required', false);
            $('#pnr_product_id').prop('required', false);
        }
    });

    $('.btn-update-marketing').on('click', function() {
        const id = $(this).data('id');
        const status = $(this).data('status');
        const note = $(this).data('note');
        const formulationId = $(this).data('formulation-id');
        const requestId = $(this).data('request-id');

        $('#formUpdateMarketing')[0].reset(); 
        $('#pnr_product_id').val('').trigger('change');

        $('#mkt_detail_id').val(id);
        $('#mkt_sample_status').val(status).trigger('change');
        $('#mkt_revision_note').val(note || '');
        $('#pnr_formulation_id').val(formulationId);
        $('#pnr_request_sample_id').val(requestId);
    });

    $('#formUpdateMarketing').on('submit', function(e) {
        e.preventDefault();
        
        const $button = $('#btnSaveMarketing');
        const detailId = $('#mkt_detail_id').val();
        const status = $('#mkt_sample_status').val();
        const note = $('#mkt_revision_note').val();
        
        if (!status) {
            Swal.fire('Error!', 'Status Sampel wajib dipilih.', 'error');
            return;
        }
        if ((status === 'reject' || status === 'revision') && !note.trim()) {
            Swal.fire('Error!', 'Catatan wajib diisi untuk status Reject atau Revision.', 'error');
            return;
        }

        let formData = new FormData(this);

        $button.prop('disabled', true).html('Menyimpan...');

        $.ajax({
            url: `/portal/rnd/delivery-note/${detailId}/feedback/update`,
            method: 'POST', 
            data: formData,
            contentType: false,
            processData: false,
            success: function(response) {
                $('#modalUpdateMarketing').modal('hide');
                Swal.fire('Sukses!', 'Feedback berhasil disimpan.', 'success');
                
                const $row = $(`#row-${detailId}`);
                const displayStatus = status.charAt(0).toUpperCase() + status.slice(1);
                const badge = `<span class="status-badge status-${status}">${displayStatus}</span>`;
                
                $row.find('.status-cell').html(badge);
                $row.find('.revision-note-cell').text(note || '-');
                
                const $btn = $row.find('.btn-update-marketing');
                $btn.data('status', status).data('note', note);
            },
            error: function(xhr) {
                const msg = xhr.responseJSON?.message || 'Gagal menyimpan feedback.';
                Swal.fire('Error!', msg, 'error');
            },
            complete: function() {
                $button.prop('disabled', false).html('Simpan Feedback');
            }
        });
    });
});
</script>
@endpush