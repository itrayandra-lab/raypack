@extends('layouts.admin.app')
@section('title', $page)

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<style>
    .form-group { margin-bottom: 15px; }
    .select2-container { width: 100% !important; }
    .form-group label.required:after { content: " *"; color: red; }
    .table-responsive { overflow-x: auto; }
    #details-table th, #details-table td { text-align: center; vertical-align: middle; white-space: nowrap; }
    #details-table th { background-color: #f8f9fa; }
    .input-group .form-control:last-child { border-top-left-radius: 0; border-bottom-left-radius: 0; }
    .btn-xs { padding: 2px 6px; font-size: 11px; }
</style>
@endpush

@section('content')
<form id="deliveryNoteForm" action="{{ route('rnd-delivery-note.update', $deliveryNote->id) }}" method="POST">
    @csrf
    @method('PUT')
    <div id="details-container" style="display:none;"></div>

    <!-- === FORM UTAMA === -->
    <div class="row">
        <div class="col-md-7">
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h3 class="panel-title">Formulir Delivery Note</h3>
                </div>
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="required">Nomor Pengiriman</label>
                                <input type="text" class="form-control" name="delivery_number" value="{{ $deliveryNote->delivery_number }}" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="required">Tanggal</label>
                                <input type="date" class="form-control" name="date" value="{{ \Carbon\Carbon::parse($deliveryNote->date)->format('Y-m-d') }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="required">Customer</label>
                                <select class="form-control select2" name="customer_id" id="customer_id" required>
                                    <option value="">Pilih Customer</option>
                                    @foreach ($customers as $customer)
                                        <option value="{{ $customer->id }}"
                                            data-address="{{ $customer->address }}"
                                            {{ $deliveryNote->customer_id == $customer->id ? 'selected' : '' }}>
                                            {{ $customer->prefix }} {{ $customer->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Status</label>
                                <select class="form-control" name="status">
                                    <option value="Delivery" {{ $deliveryNote->status == 'Delivery' ? 'selected' : '' }}>Delivery</option>
                                    <option value="Draft" {{ $deliveryNote->status == 'Draft' ? 'selected' : '' }}>Draft</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Alamat</label>
                                <textarea class="form-control" name="address" id="address" rows="3">{{ $deliveryNote->address }}</textarea>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Pengirim</label>
                                <select class="form-control select2" name="sender">
                                    <option value="">- pilih -</option>
                                    @foreach ($employees as $item)
                                        <option value="{{ $item->name }}" {{ $deliveryNote->sender == $item->name ? 'selected' : '' }}>
                                            {{ $item->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Penerima</label>
                                <input type="text" class="form-control" name="receiver" value="{{ $deliveryNote->receiver }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Kode Pengiriman</label>
                                <input type="text" class="form-control" name="delivery_code" value="{{ $deliveryNote->delivery_code }}">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- === TAMBAH ITEM === -->
        <div class="col-md-5">
            <div class="panel panel-color panel-warning">
                <div class="panel-heading">
                    <h3 class="panel-title">Tambah Item</h3>
                </div>
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-10">
                            <div class="form-group">
                                <label>Formulasi / Produk</label>
                                <select class="form-control select2" id="detail_formulation">
                                    <option value="">Pilih Formulasi</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <p class="text-muted" style="color: white;">-</p>
                                <button type="button" class="btn btn-primary btn-lihat-detail"
                                        data-toggle="modal" data-target="#modalDetailFormula">
                                    <i class="fa fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-7">
                            <div class="form-group">
                                <label>Netto / Satuan</label>
                                <div class="input-group">
                                    <input type="number" class="form-control" id="detail_netto" step="0.01" />
                                    <span class="input-group-addon b-0">/</span>
                                    <select id="detail_unit" class="form-control">
                                        <option value="">- Pilih -</option>
                                        <option value="GR">GR</option>
                                        <option value="ML">ML</option>
                                        <option value="G">G</option>
                                        <option value="KG">KG</option>
                                        <option value="PCS">PCS</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="form-group">
                                <label>Jumlah</label>
                                <input type="number" class="form-control" id="detail_quantity" min="1" value="1">
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Deskripsi</label>
                                <textarea class="form-control" id="detail_description" rows="3"></textarea>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <button type="button" id="addItemButton" class="btn btn-success btn-block">
                                    Tambah Item <i class="fa fa-plus-circle"></i>
                                </button>
                            </div>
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
                        <table id="details-table" class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th width="5%">No</th>
                                    <th>Formulasi</th>
                                    <th width="10%">Netto</th>
                                    <th width="8%">Satuan</th>
                                    <th width="8%">Jumlah</th>
                                    <th width="20%">Deskripsi</th>
                                    <th width="20%">Notif</th>
                                    <th width="10%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="details-table-body"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- === TOMBOL SIMPAN === -->
    <div class="row">
        <div class="col-md-12">
            <div class="panel">
                <div class="panel-body text-right">
                    <button type="button" onclick="history.back()" class="btn btn-default">Kembali</button>
                    <button type="submit" id="submitFormButton" class="btn btn-primary">
                        Update Delivery Note
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

<!-- === MODAL EDIT ITEM === -->
<div class="modal fade" id="modalEditItem" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Item</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="edit_index">
                <div class="form-group">
                    <label>Formulasi</label>
                    <input type="text" id="edit_formulation_name" class="form-control" readonly>
                </div>
                <div class="form-group">
                    <label>Netto</label>
                    <input type="number" id="edit_netto" class="form-control" step="0.01">
                </div>
                <div class="form-group">
                    <label>Satuan</label>
                    <select id="edit_unit" class="form-control">
                        <option value="GR">GR</option>
                        <option value="ML">ML</option>
                        <option value="G">G</option>
                        <option value="KG">KG</option>
                        <option value="PCS">PCS</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Jumlah</label>
                    <input type="number" id="edit_quantity" class="form-control" min="1">
                </div>
                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea id="edit_description" class="form-control" rows="3"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="saveEditButton">Simpan</button>
            </div>
        </div>
    </div>
</div>

<!-- === MODAL DETAIL FORMULASI === -->
<div class="modal fade" id="modalDetailFormula" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detail Formulasi</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <p><strong>No. Formula:</strong> <span id="detailNoFormula">-</span></p>
                <p><strong>Tanggal:</strong> <span id="detailTanggal">-</span></p>
                <p><strong>Nama Produk:</strong> <span id="detailNamaProduk">-</span></p>
                <p><strong>Customer:</strong> <span id="detailCustomer">-</span></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    $(document).ready(function() {
        $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });
        $('.select2').select2();

        let hasUnsavedData = false;
        let itemIndex = 0;
        const existingDetails = @json($deliveryNote->details);

        existingDetails.forEach(detail => {
            const formulationName = detail.formulation?.code ?? 'Unknown';
            addItemToTable({
                id: detail.id,
                formulation_id: detail.formulations_id,
                formulation_name: formulationName,
                netto: detail.netto,
                unit: detail.unit,
                quantity: detail.quantity,
                description: detail.description,
                status: detail.sample_status
            }, true);
        });

        function markUnsaved() { hasUnsavedData = true; }
        function markSaved() { hasUnsavedData = false; }

        window.addEventListener('beforeunload', e => {
            if (hasUnsavedData) {
                e.preventDefault();
                e.returnValue = 'Data belum disimpan.';
            }
        });

        $(document).on('click', 'a', function(e) {
            if (hasUnsavedData) {
                const href = $(this).attr('href');
                const target = $(this).attr('target');
                const dataToggle = $(this).data('bs-toggle') || $(this).data('toggle');

                if (!href || href === '#' || href.startsWith('javascript:') || target === '_blank' || dataToggle) {
                    return;
                }

                if ($(this).closest('form').length > 0 || $(this).hasClass('btn-submit')) {
                    return;
                }

                e.preventDefault();
                Swal.fire({
                    title: 'Data Belum Disimpan',
                    text: "Anda memiliki perubahan yang belum disimpan. Yakin ingin meninggalkan halaman?",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Ya, Tinggalkan',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        markSaved();
                        window.location.href = href;
                    }
                });
            }
        });

        $('#customer_id').on('change', function() {
            $('#address').val($(this).find('option:selected').data('address') || '');
            updateFormulationOptions($(this).val());
            markUnsaved();
        });

        function updateFormulationOptions(customerId) {
            const $select = $('#detail_formulation');
            $select.empty().append('<option value="">Memuat...</option>').prop('disabled', true);
            if (!customerId) {
                $select.empty().append('<option value="">Pilih Customer</option>');
                return;
            }
            $.get(`/portal/rnd/delivery-note/customers/${customerId}/formulations`)
                .done(data => {
                    $select.empty().append('<option value="">Pilih Formulasi</option>');
                    data.forEach(f => $select.append(`<option value="${f.id}" data-name="${f.code}">${f.code}</option>`));
                    $select.prop('disabled', false);
                })
                .fail(() => Swal.fire('Error', 'Gagal memuat formulasi.', 'error'));
        }

        @if($deliveryNote->customer_id)
            updateFormulationOptions({{ $deliveryNote->customer_id }});
        @endif

        $('.btn-lihat-detail').on('click', function() {
            const code = $('#detail_formulation option:selected').data('name');
            if (!code) return Swal.fire('Pilih formulasi!', '', 'warning');
            $.post('/portal/rnd/formulation/details/get/formulation', { no_formula: code })
                .done(res => {
                    if (res.status === 'success') {
                        $('#detailNoFormula').text(res.data.code);
                        $('#detailTanggal').text(res.data.created_at);
                        $('#detailNamaProduk').text(res.data.product_name);
                        $('#detailCustomer').text($('#customer_id option:selected').text());
                    }
                });
        });

        $('#addItemButton').on('click', function() {
            const formulationId = $('#detail_formulation').val();
            const formulationName = $('#detail_formulation option:selected').text();
            const netto = $('#detail_netto').val();
            const unit = $('#detail_unit').val();
            const quantity = $('#detail_quantity').val();
            const description = $('#detail_description').val().trim();

            if (!formulationId || !netto || !unit || !quantity) {
                return Swal.fire('Lengkapi field wajib!', '', 'error');
            }

            addItemToTable({ formulation_id: formulationId, formulation_name: formulationName, netto, unit, quantity, description, status });
            resetAddForm();
        });

        function resetAddForm() {
            $('#detail_formulation').val(null).trigger('change');
            $('#detail_netto').val('');
            $('#detail_unit').val('');
            $('#detail_quantity').val('1');
            $('#detail_description').val('');
        }

        function addItemToTable(item, isExisting = false) {
            const index = isExisting ? `existing_${item.id}` : itemIndex++;
            const getStatusBadge = (status) => {
                switch (status) {
                    case 'reject':
                        return '<span class="text-danger fw-semibold">Sample ditolak oleh customer</span>';
                    case 'revision':
                        return '<span class="text-warning fw-semibold">Sample direvisi oleh customer</span>';
                    case 'success':
                        return '<span class="text-success fw-semibold">Sample diterima</span>';
                    default:
                        return '<span class="text-muted fst-italic">Menunggu respon customer</span>';
                }
            };

            const row = `
                <tr data-index="${index}" data-id="${item.id || ''}">
                    <td class="no">${$('#details-table-body tr').length + 1}</td>
                    <td>${item.formulation_name}</td>
                    <td>${item.netto}</td>
                    <td>${item.unit}</td>
                    <td>${item.quantity}</td>
                    <td>${item.description || '-'}</td>
                    <td>${getStatusBadge(item.status)}</td>
                    <td>
                        <button type="button" class="btn btn-xs btn-warning edit-item" title="Edit">
                            <i class="fa fa-edit"></i>
                        </button>
                        <button type="button" class="btn btn-xs btn-danger delete-item" title="Hapus">
                            <i class="fa fa-trash"></i>
                        </button>
                    </td>
                </tr>
            `;

            $('#details-table-body').append(row);


            const hidden = `
                <input type="hidden" name="details[${index}][formulation_id]" value="${item.formulation_id}">
                <input type="hidden" name="details[${index}][netto]" value="${item.netto}">
                <input type="hidden" name="details[${index}][unit]" value="${item.unit}">
                <input type="hidden" name="details[${index}][quantity]" value="${item.quantity}">
                <input type="hidden" name="details[${index}][description]" value="${item.description || ''}">
                ${isExisting ? `<input type="hidden" name="details[${index}][id]" value="${item.id}">` : ''}
            `;
            $('#details-container').append(hidden);

            if (!isExisting) markUnsaved();
        }

        $('#details-table-body').on('click', '.edit-item', function() {
            const $row = $(this).closest('tr');
            const index = $row.data('index');

            $('#edit_index').val(index);
            $('#edit_formulation_name').val($row.find('td:eq(1)').text());
            $('#edit_netto').val($row.find('td:eq(2)').text());
            $('#edit_unit').val($row.find('td:eq(3)').text());
            $('#edit_quantity').val($row.find('td:eq(4)').text());
            $('#edit_description').val($row.find('td:eq(5)').text() === '-' ? '' : $row.find('td:eq(5)').text());

            $('#modalEditItem').modal('show');
        });

        $('#saveEditButton').on('click', function() {
            const index = $('#edit_index').val();
            const netto = $('#edit_netto').val();
            const unit = $('#edit_unit').val();
            const quantity = $('#edit_quantity').val();
            const description = $('#edit_description').val().trim();

            if (!netto || !unit || !quantity) {
                return Swal.fire('Lengkapi field!', '', 'error');
            }

            const $row = $(`tr[data-index="${index}"]`);
            $row.find('td:eq(2)').text(netto);
            $row.find('td:eq(3)').text(unit);
            $row.find('td:eq(4)').text(quantity);
            $row.find('td:eq(5)').text(description || '-');

            $(`#details-container input[name="details[${index}][netto]"]`).val(netto);
            $(`#details-container input[name="details[${index}][unit]"]`).val(unit);
            $(`#details-container input[name="details[${index}][quantity]"]`).val(quantity);
            $(`#details-container input[name="details[${index}][description]"]`).val(description);

            $('#modalEditItem').modal('hide');
            markUnsaved();
        });

        $('#details-table-body').on('click', '.delete-item', function() {
            const $row = $(this).closest('tr');
            const index = $row.data('index');
            $row.remove();
            $(`#details-container input[name^="details[${index}]"]`).remove();
            renumberTable();
            markUnsaved();
        });

        function renumberTable() {
            $('#details-table-body tr').each((i, el) => $(el).find('td.no').text(i + 1));
        }

        $('#deliveryNoteForm').on('submit', function(e) {
            e.preventDefault();
            if ($('#details-table-body tr').length === 0) {
                return Swal.fire('Error', 'Tambahkan minimal 1 item!', 'error');
            }

            const formData = new FormData(this);
            $('#submitFormButton').prop('disabled', true).html('Menyimpan...');

            $.ajax({
                url: $(this).attr('action'),
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: res => {
                    if (res.success) {
                        markSaved();
                        Swal.fire('Sukses!', res.message, 'success').then(() => {
                            history.back();
                        });
                    }
                },
                error: xhr => {
                    const msg = xhr.responseJSON?.errors
                        ? Object.values(xhr.responseJSON.errors).flat().join('<br>')
                        : 'Gagal menyimpan.';
                    Swal.fire('Error', msg, 'error');
                },
                complete: () => {
                    $('#submitFormButton').prop('disabled', false).html('Update Delivery Note');
                }
            });
        });

        $('input, select, textarea').on('change input', markUnsaved);
    });

    document.addEventListener('keydown', e => {
        if (e.ctrlKey) {
            if (e.key === '+' || e.key === '=') { e.preventDefault(); $('#addItemButton').click(); }
            if (e.key === 'Enter') { e.preventDefault(); $('#submitFormButton').click(); }
        }
    });
</script>
@endpush