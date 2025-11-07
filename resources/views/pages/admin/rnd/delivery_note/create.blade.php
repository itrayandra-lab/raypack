@extends('layouts.admin.app')
@section('title', $page)

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<style>
    .form-group { margin-bottom: 15px; }
    .select2-container { width: 100% !important; }
    .form-group label.required:after { content: " *"; color: red; }
    #details-table th, #details-table td { text-align: center; vertical-align: middle; }
    #details-table th { background-color: #f8f9fa; }
    .input-group .form-control:last-child { border-top-left-radius: 0; border-bottom-left-radius: 0; }
</style>
@endpush

@section('content')
<form id="deliveryNoteForm">
    @csrf
    <div id="details-container" style="display:none;"></div>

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
                                <input type="text" class="form-control" name="delivery_number" value="{{ $deliveryNumber }}" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="required">Tanggal</label>
                                <input type="date" class="form-control" name="date" value="{{ $date }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="required">Customer</label>
                                <select class="form-control select2" name="customer_id" id="customer_id" required>
                                    <option value="">Pilih Customer</option>
                                    @foreach ($customers as $customer)
                                        <option value="{{ $customer->id }}" data-address="{{ $customer->address }}">{{ $customer->prefix }} {{ $customer->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Status</label>
                                <select class="form-control" name="status">
                                    <option value="Delivery">Delivery</option>
                                    <option value="Draft">Draft</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Alamat</label>
                                <textarea class="form-control" name="address" id="address" rows="3"></textarea>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Pengirim</label>
                                <select class="form-control select2" name="sender">
                                    <option value="">- pilih -</option>
                                    @foreach ($employees as $item)
                                        <option value="{{ $item->name }}">{{ $item->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Penerima</label>
                                <input type="text" class="form-control" name="receiver">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Kode Pengiriman (Opsional)</label>
                                <input type="text" class="form-control" name="delivery_code">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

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
                                <button type="button" class="btn waves-effect waves-light btn-primary btn-lihat-detail"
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
                                <label>Deskripsi (Opsional)</label>
                                <textarea class="form-control" id="detail_description" rows="4"></textarea>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <button type="button" id="addItemButton" class="btn btn-success btn-block">
                                    Tambah Item ke Daftar <i class="fa fa-plus-circle"></i>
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
                    <table id="details-table" class="table table-bordered table-striped" style="width:100%">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Produk / Formulasi</th>
                                <th>Netto</th>
                                <th>Satuan</th>
                                <th>Jumlah</th>
                                <th>Deskripsi</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="details-table-body"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="panel">
                <div class="panel-body text-right">
                    <button type="button" onclick="history.back()" class="btn btn-default">Kembali</button>
                    <button type="submit" id="submitFormButton" class="btn btn-primary">
                        Simpan Delivery Note
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

<div class="modal fade" id="modalDetailFormula" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detail Formulasi</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <p><strong>No. Formula:</strong> <span id="detailNoFormula">Memuat...</span></p>
                <p><strong>Tanggal:</strong> <span id="detailTanggal">Memuat...</span></p>
                <p><strong>Nama Produk:</strong> <span id="detailNamaProduk">Memuat...</span></p>
                <p><strong>Customer:</strong> <span id="detailCustomer">Memuat...</span></p>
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
<script>
    $(document).ready(function() {
        $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });
        $('.select2').select2();

        let hasUnsavedData = false;
        let itemIndex = 0;

        function markUnsaved() { hasUnsavedData = true; }
        function markSaved() { hasUnsavedData = false; }

        window.addEventListener('beforeunload', function(e) {
            if (hasUnsavedData) {
                e.preventDefault();
                e.returnValue = 'Data belum disimpan. Yakin ingin meninggalkan halaman?';
            }
        });

        $(document).on('click', 'a', function(e) {
            if (hasUnsavedData) {
                const href = $(this).attr('href');
                const target = $(this).attr('target');
                const dataToggle = $(this).data('bs-toggle');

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
                $select.empty().append('<option value="">Pilih Customer Dahulu</option>');
                return;
            }

            $.get(`/portal/rnd/delivery-note/customers/${customerId}/formulations`)
                .done(function(data) {
                    $select.empty().append('<option value="">Pilih Formulasi</option>');
                    data.forEach(f => $select.append(`<option value="${f.id}" data-name="${f.code}">${f.code}</option>`));
                    $select.prop('disabled', false);
                })
                .fail(() => Swal.fire('Error', 'Gagal memuat formulasi.', 'error'));
        }

        $('.btn-lihat-detail').on('click', function() {
            const code = $('#detail_formulation option:selected').data('name');
            if (!code) return Swal.fire('Pilih formulasi terlebih dahulu!', '', 'warning');

            $.post('/portal/rnd/formulation/details/get/formulation', { no_formula: code })
                .done(function(res) {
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
                return Swal.fire('Lengkapi semua field wajib!', '', 'error');
            }

            const row = `
                <tr data-index="${itemIndex}">
                    <td>${$('#details-table-body tr').length + 1}</td>
                    <td>${formulationName}</td>
                    <td>${netto}</td>
                    <td>${unit}</td>
                    <td>${quantity}</td>
                    <td>${description || '-'}</td>
                    <td>
                        <button type="button" class="btn btn-xs btn-danger delete-item"><i class="fa fa-trash"></i></button>
                    </td>
                </tr>`;
            $('#details-table-body').append(row);

            const hidden = `
                <input type="hidden" name="details[${itemIndex}][formulation_id]" value="${formulationId}">
                <input type="hidden" name="details[${itemIndex}][netto]" value="${netto}">
                <input type="hidden" name="details[${itemIndex}][unit]" value="${unit}">
                <input type="hidden" name="details[${itemIndex}][quantity]" value="${quantity}">
                <input type="hidden" name="details[${itemIndex}][description]" value="${description}">
            `;
            $('#details-container').append(hidden);

            itemIndex++;
            markUnsaved();

            $('#detail_formulation').val(null).trigger('change');
            $('#detail_netto').val('');
            $('#detail_unit').val('');
            $('#detail_quantity').val('1');
            $('#detail_description').val('');
        });

        $('#details-table-body').on('click', '.delete-item', function() {
            const index = $(this).closest('tr').data('index');
            $(this).closest('tr').remove();
            $(`#details-container input[name^="details[${index}]"]`).remove();
            $('#details-table-body tr').each((i, el) => $(el).find('td:first').text(i + 1));
            markUnsaved();
        });

        $('#deliveryNoteForm').on('submit', function(e) {
            e.preventDefault();
            if ($('#details-table-body tr').length === 0) {
                return Swal.fire('Error', 'Tambahkan minimal 1 item!', 'error');
            }

            const formData = new FormData(this);
            $('#submitFormButton').prop('disabled', true).html('Menyimpan...');

            $.ajax({
                url: '{{ route('rnd-delivery-note.store') }}',
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function(res) {
                    if (res.success) {
                        markSaved();
                        Swal.fire('Sukses!', res.message, 'success').then(() => {
                            location.href = "/portal/rnd/delivery-note";
                        });
                    } else {
                        Swal.fire('Error', res.message, 'error');
                    }
                },
                error: function(xhr) {
                    const errors = xhr.responseJSON?.errors;
                    let msg = 'Gagal menyimpan data.';
                    if (errors) {
                        msg = Object.values(errors).flat().join('<br>');
                    }
                    Swal.fire('Error', msg, 'error');
                },
                complete: function() {
                    $('#submitFormButton').prop('disabled', false).html('Simpan Delivery Note');
                }
            });
        });

        $('input, select, textarea').on('change input', markUnsaved);
    });


    document.addEventListener('keydown', function(event) {
      if (event.ctrlKey) {
        if (event.key === '+' || event.key === '=') { 
          event.preventDefault(); 
          const addButton = document.getElementById('addItemButton');
          if (addButton) addButton.click();
        }

        if (event.key === 'Enter') {
          event.preventDefault(); 
          const submitButton = document.getElementById('submitFormButton');
          if (submitButton) {
            submitButton.click();
          }
        }
      }
    });
</script>
@endpush