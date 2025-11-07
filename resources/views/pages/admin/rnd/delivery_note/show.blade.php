@extends('layouts.admin.app')
@section('title', $page)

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
    .status-delivery { background-color: #00a65a; }
    .status-draft { background-color: #f39c12; }
    .status-approve { background-color: #00c0ef; }
    .status-success { background-color: #00a65a; }
    .status-reject { background-color: #dd4b39; }
    .status-revision { background-color: #f39c12; }
    .status-pending { background-color: #777; }

    #items-table th,
    #items-table td {
        text-align: center;
        vertical-align: middle;
    }

    .rnd-badge {
        padding: 4px 8px;
        border-radius: 4px;
        color: #fff;
        font-weight: 600;
        font-size: 0.85em;
        text-transform: capitalize;
    }
    .rnd-pending { background: #777; }
    .rnd-cancel { background: #dd4b39; }
    .rnd-proses-rnd { background: #f39c12; }
    .rnd-selesai-rnd { background: #00a65a; }
    .rnd-release { background: #00c0ef; }
    .rnd-proses-stabtest { background: #9c27b0; }
    .rnd-selesai-stabtest { background: #009688; }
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
                                    <td>: {{ \Carbon\Carbon::parse($deliveryNote->date)->format('d F Y') }}</td>
                                </tr>
                                <tr>
                                    <td>Customer</td>
                                    <td>: {{ $deliveryNote->customer->prefix ?? '' }} {{ $deliveryNote->customer->name ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td>Status DN</td>
                                    <td>:
                                        <span class="status-badge status-{{ strtolower($deliveryNote->status) }}">
                                            {{ $deliveryNote->status }}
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
                <h3 class="panel-title">Daftar Item</h3>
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
                                <th width="10%">Status Sampel</th>
                                <th width="15%">Catatan Revisi</th>
                                <th width="12%">RND Checked</th>
                                <th width="10%">Ketersediaan Kemasan</th>
                                <th width="15%">Catatan RND</th>
                                <th width="10%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($deliveryNote->details as $detail)
                                <tr id="row-{{ $detail->id }}">
                                    <td>{{ $loop->iteration }}.</td>
                                    <td style="text-align: start;">
                                        <small><code>{{ $detail->formulation->code }}</code></small><br>
                                        {{ $detail->formulation->request->product_name ?? $detail->formulation->code ?? 'N/A' }}
                                    </td>
                                    <td>{{ $detail->netto }}</td>
                                    <td>{{ $detail->unit }}</td>
                                    <td>{{ $detail->quantity }}</td>
                                    <td class="status-cell">
                                        <span class="status-badge status-{{ strtolower($detail->sample_status ?? 'pending') }}">
                                            {{ $detail->sample_status ?? 'Masih Dicek Customer' }}
                                        </span>
                                    </td>
                                    <td class="revision-note-cell">{{ $detail->revision_note ?? '-' }}</td>
                                    <td class="rnd-checked-cell">
                                        @if($detail->rnd_checked)
                                            @php
                                                $slug = strtolower(str_replace(' ', '-', $detail->rnd_checked));
                                            @endphp
                                            <span class="rnd-badge rnd-{{ $slug }}">
                                                {{ $detail->rnd_checked }}
                                            </span>
                                        @else
                                            <span class="rnd-badge rnd-pending">pending</span>
                                        @endif
                                    </td>
                                    <td class="packaging-availability-cell">{{ $detail->packaging_availability ?? '-' }}</td>
                                    <td class="rnd-note-cell">{{ $detail->rnd_note ?? '-' }}</td>
                                    <td class="action-cell">
                                        @php $status = $detail->sample_status; @endphp
                                        @if ($status === 'reject' || $status === 'revision')
                                            <button type="button" class="btn btn-xs btn-warning btn-update-feedback"
                                                data-toggle="modal"
                                                data-target="#modalUpdateFeedback"
                                                data-id="{{ $detail->id }}"
                                                data-rnd-checked="{{ $detail->rnd_checked }}"
                                                data-packaging-availability="{{ $detail->packaging_availability }}"
                                                data-rnd-note="{{ $detail->rnd_note }}">
                                                <i class="fa fa-edit"></i> Update
                                            </button>
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11" class="text-center">Tidak ada item detail.</td>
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

<div class="modal fade" id="modalUpdateFeedback" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="formUpdateFeedback">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Update Feedback RND</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="detail_id" name="detail_id">
                    <div class="form-group">
                        <label class="required">RND Checked</label>
                        <select class="form-control" id="rnd_checked" name="rnd_checked" required>
                            @foreach (rnd_checked() as $item)
                                <option value="{{ $item }}">- {{ $item }} -</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Ketersediaan Kemasan</label>
                        <input type="text" class="form-control" id="packaging_availability" name="packaging_availability" placeholder="misal: Tersedia / PO 2 Minggu / etc">
                    </div>
                    <div class="form-group">
                        <label>Catatan RND</label>
                        <textarea class="form-control" id="rnd_note" name="rnd_note" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnSaveFeedback">Simpan Perubahan</button>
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

    $('.btn-update-feedback').on('click', function() {
        const id = $(this).data('id');
        const rndChecked = $(this).data('rnd-checked');
        const packagingAvailability = $(this).data('packaging-availability');
        const rndNote = $(this).data('rnd-note');

        $('#detail_id').val(id);
        $('#rnd_checked').val(rndChecked || 'pending');
        $('#packaging_availability').val(packagingAvailability);
        $('#rnd_note').val(rndNote);
    });

    $('#formUpdateFeedback').on('submit', function(e) {
        e.preventDefault();

        const $form = $(this);
        const $button = $('#btnSaveFeedback');
        const detailId = $('#detail_id').val();

        const formData = {
            rnd_checked: $('#rnd_checked').val(),
            packaging_availability: $('#packaging_availability').val(),
            rnd_note: $('#rnd_note').val(),
        };

        if (!formData.rnd_checked) {
            Swal.fire('Error!', 'Status RND Checked wajib diisi.', 'error');
            return;
        }

        $button.prop('disabled', true).html('Menyimpan...');

        $.ajax({
            url: `/portal/rnd/delivery-note/${detailId}/feedback/update`,
            method: 'PUT',
            data: formData,
            success: function(response) {
                $('#modalUpdateFeedback').modal('hide');
                Swal.fire('Sukses!', 'Feedback RND berhasil diperbarui.', 'success');

                const $row = $(`#row-${detailId}`);

                const slug = formData.rnd_checked ? formData.rnd_checked.toLowerCase().replace(/ /g, '-') : 'pending';
                const badgeHtml = `<span class="rnd-badge rnd-${slug}">${formData.rnd_checked || 'pending'}</span>`;

                $row.find('.rnd-checked-cell').html(badgeHtml);
                $row.find('.packaging-availability-cell').text(formData.packaging_availability || '-');
                $row.find('.rnd-note-cell').text(formData.rnd_note || '-');

                const $updateButton = $row.find('.btn-update-feedback');
                $updateButton.data('rnd-checked', formData.rnd_checked);
                $updateButton.data('packaging-availability', formData.packaging_availability);
                $updateButton.data('rnd-note', formData.rnd_note);
            },
            error: function(xhr) {
                const msg = xhr.responseJSON?.message || 'Gagal memperbarui feedback.';
                Swal.fire('Error!', msg, 'error');
            },
            complete: function() {
                $button.prop('disabled', false).html('Simpan Perubahan');
            }
        });
    });
});
</script>
@endpush