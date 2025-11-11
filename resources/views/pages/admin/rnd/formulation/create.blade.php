@extends('layouts.admin.app')

@section('title', 'Tambah ' . $page)

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        .form-group { margin-bottom: 15px; }
        .select2-container { width: 100% !important; }
        .form-group label.required:after { content: " *"; color: red; }
        .group-title { background-color: #337ab7; color: white; padding: 12px 18px; font-weight: bold; margin: 20px 0 15px 0; border-radius: 6px; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1); font-size: 18px; }
        .layout-1 table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .layout-1 td { padding: 12px 15px; border: 1px solid #ddd; }
        .layout-1 td:first-child { background-color: #f8f9fa; font-weight: bold; width: 25%; color: #555; }
        .layout-5 table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .layout-5 tr.section-header td { background-color: #337ab7; color: white; padding: 12px; font-weight: bold; cursor: default; }
        .layout-5 td { padding: 12px; border: 1px solid #ddd; }
        .layout-5 td:first-child { background-color: #f0f0f0; font-weight: bold; width: 20%; }
        
        .panel-heading .btn-toggle {
            float: right;
            margin-top: -5px;
            color: white;
            background-color: #286090;
            border-color: #204d74;
        }
        .panel-heading .btn-toggle:hover {
            background-color: #204d74;
        }
    </style>
@endpush

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title" style="display: inline-block;">{{ $page }}</h3>
                <button id="toggleFormButton" class="btn btn-sm btn-toggle">
                    <i class="fa fa-chevron-up"></i> Sembunyikan Form
                </button>
            </div>
            <div class="panel-body" id="formPanelBody">
                <form id="formulationDetailForm" action="{{ route('formulation.store', $requestSample->id) }}" method="POST">
                    @csrf
                    
                    <input type="hidden" id="edit_detail_id" value="">

                    <div class="layout-1">
                        <table>
                            <tr>
                                <td>Kode Request</td>
                                <td>{{ $requestSample->code }}</td>
                            </tr>
                            <tr>
                                <td>Customer</td>
                                <td>{{ $requestSample?->customer?->prefix . ' ' . $requestSample?->customer?->name }}</td>
                            </tr>
                            <tr>
                                <td>Nama Produk</td>
                                <td>{{ $requestSample?->product_name }}</td>
                            </tr>
                            <tr>
                                <td>Netto</td>
                                <td>{{ $requestSample?->netto }} {{ $requestSample?->unit }}</td>
                                <input type="hidden" name="netto" value="{{ $requestSample?->netto }}">
                                <input type="hidden" name="unit" value="{{ $requestSample?->unit }}">
                            </tr>
                        </table>
                    </div>
                    <hr>

                    <div class="row" id="headerDataSection">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>No Formulasi</label>
                                <input type="text" class="form-control" name="code" id="formulation_code_input" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                    <label>Percobaan</label>
                                    <input type="text" id="trial_select" class="form-control" name="trial" value="" placeholder="Diisi 3 Digit Contoh : 001" required minlength="3" maxlength="3" pattern="\d{3}">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Tanggal</label>
                                <input type="text" class="form-control" name="date" value="{{ date('d/m/Y') }}" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>No Urut</label>
                                <input type="text" class="form-control" name="order" value="{{ $orderPadded }}" readonly>
                            </div>
                        </div>
                    </div>

                    <div class="layout-5" id="staffDataSection">
                        <table>
                            <tr class="section-header">
                                <td colspan="2">Informasi Staff</td>
                            </tr>
                            <tr>
                                <td>Sales</td>
                                <td>
                                    <select class="form-control select2" name="sales_id">
                                        <option value="">Pilih Sales</option>
                                        @foreach($sales as $item)
                                            <option value="{{ $item->id }}">{{ $item->name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <td>Analyst</td>
                                <td>
                                    <select class="form-control select2" name="analyst_id">
                                        <option value="">Pilih Analyst</option>
                                        @foreach($analyst as $item)
                                            <option value="{{ $item->id }}">{{ $item->name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <td>Formulator</td>
                                <td>
                                    <select class="form-control select2" name="formulator_id">
                                        <option value="">Pilih Formulator</option>
                                        @foreach($formulator as $item)
                                            <option value="{{ $item->id }}">{{ $item->name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                            </tr>
                        </table>
                    </div>
                    <hr>
                    
                    <h4 class="group-title" style="margin-top: 0;">Tambah Bahan Baku</h4>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Fase</label>
                                <select class="form-control select2" name="phase">
                                    @for($i = 65; $i <= 90; $i++)
                                        <option value="{{ chr($i) }}">{{ chr($i) }}</option>
                                    @endfor
                                </select>
                            </div>
                        </div>

                        <input type="hidden" name="raw_material_detail_id" id="raw_material_detail_id">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Fungsi</label>
                                <select class="form-control select2" name="fungsi">
                                    <option value="">Pilih Fungsi</option>
                                    @foreach ($func as $item)
                                        <option value="{{ $item->id }}">{{ $item->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Qty Timbang (gr/ml)</label>
                                <input type="number" step="any" name="weighing_qty" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Bahan Baku (%)</label>
                                <input type="number" step="any" name="raw_material_percentage" class="form-control">
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Supplier</label>
                                <select class="form-control select2" name="supplier_id" disabled>
                                    <option value="">Pilih Supplier</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Bahan Baku</label>
                                <select class="form-control select2" name="bahan_baku_id" disabled>
                                    <option value="">Pilih Bahan</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Jumlah Di Timbang (gr)</label>
                                <input type="number" step="0.01" name="jumlah_timbang" class="form-control" value="0">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Stok Bahan Baku</label>
                                <input type="text" id="stok_bahan_baku" class="form-control" readonly>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Status Halal</label>
                                <input type="text" id="status_halal" class="form-control" readonly>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <div class="text-right">
                        <a href="{{ route('formulation.index') }}" class="btn btn-default">Kembali ke List</a>
                        <button type="button" id="cancelEditButton" class="btn btn-warning" style="display: none;">Batal Edit</button>
                        <button type="button" id="submitDetailButton" class="btn btn-success">Simpan Bahan Baku</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Detail Formulasi (Semua Percobaan)</h3>
            </div>
            <div class="panel-body">
                <table id="details-table" class="table table-bordered table-striped" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>No. Formulasi</th>
                            <th>Trial</th>
                            <th>Fase</th>
                            <th>Fungsi</th>
                            <th>Bahan Baku</th>
                            <th>Supplier</th>
                            <th>Qty Timbang (gr/ml)</th>
                            <th>Bahan Baku (%)</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

<script>
    $(document).ready(function() {
        $('.select2').select2({
            placeholder: 'Pilih opsi',
            allowClear: true,
            width: '100%'
        });

        var userSalesCode = '{{ $userSalesCode }}';
        var orderPadded = '{{ $orderPadded }}';
        var dateFormatted = '{{ $dateFormatted }}';
        var trialSelect = $('#trial_select');
        var codeInput = $('#formulation_code_input');

        var selectFungsi = $('select[name="fungsi"]');
        var selectBahanBaku = $('select[name="bahan_baku_id"]');
        var selectSupplier = $('select[name="supplier_id"]');

        var inputStok = $('#stok_bahan_baku');
        var inputHalal = $('#status_halal');
        var inputRawMaterialDetailId = $('#raw_material_detail_id');

        var ajaxCheckUrl = "{{ route('checkRawMaterialDetail') }}";
        var detailTable;
        var isEditMode = false;
        
        var isLoadingEditData = false;
        var editDataToLoad = {};

        function updateFormulaCode() {
            var selectedTrial = trialSelect.val();
            if (selectedTrial) {
                var newCode = `${userSalesCode}/${orderPadded}/${selectedTrial}/${dateFormatted}`;
                codeInput.val(newCode);
            } else {
                codeInput.val('');
            }
        }
        
        trialSelect.on('input', function() {
            let val = $(this).val().replace(/[^a-zA-Z0-9]/g, '');
            val = val.slice(0, 3);
            $(this).val(val.toUpperCase());
            updateFormulaCode();
        });
        updateFormulaCode();


        function clearSelect(selectInstance, isDisabled = true) {
            selectInstance.empty().append('<option value="">Pilih opsi</option>').val(null).trigger('change');
            if (isDisabled) {
                selectInstance.prop('disabled', true);
            }
        }

        function clearDetailForm() {
            $('select[name="phase"]').val('A').trigger('change');
            selectFungsi.val(null).trigger('change');
            clearSelect(selectBahanBaku, true);
            clearSelect(selectSupplier, true);
            
            $('input[name="weighing_qty"]').val('');
            $('input[name="raw_material_percentage"]').val('');
            $('input[name="jumlah_timbang"]').val('0');
            inputStok.val('');
            inputHalal.val('');
            inputRawMaterialDetailId.val('');
        }

        function resetFormToCreateMode() {
            clearDetailForm();
            isEditMode = false;
            $('#edit_detail_id').val('');
            $('#trial_select').val('');
            $('#formulation_code_input').val('');
            $('#submitDetailButton').text('Simpan Bahan Baku').removeClass('btn-primary').addClass('btn-success');
            $('#cancelEditButton').hide();
            
            $('#headerDataSection input, #headerDataSection select').prop('disabled', false);
            $('#staffDataSection select').prop('disabled', false).trigger('change');
            $('#trial_select').prop('disabled', false).trigger('change');
            updateFormulaCode();
        }

        $('#toggleFormButton').on('click', function() {
            var panelBody = $('#formPanelBody');
            panelBody.slideToggle(function() {
                var icon = $(this).is(':visible') ? 'fa-chevron-up' : 'fa-chevron-down';
                var text = $(this).is(':visible') ? ' Sembunyikan Form' : ' Tampilkan Form';
                $('#toggleFormButton').html('<i class="fa ' + icon + '"></i>' + text);
            });
        });

        function initDataTable(requestId) {
            var dataUrl = "{{ route('formulation.details.data.by_request', ['request_id' => ':id']) }}";
            dataUrl = dataUrl.replace(':id', requestId);

            detailTable = $('#details-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: dataUrl,
                columns: [
                    { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'code', name: 'formulations.code' }, 
                    { data: 'trial', name: 'formulations.trial' }, 
                    { data: 'phase', name: 'formulations_details.phase' },
                    { data: 'fungsi', name: 'fungsi', orderable: false, searchable: false },
                    { data: 'bahan_baku', name: 'bahan_baku', orderable: false, searchable: false },
                    { data: 'supplier', name: 'supplier', orderable: false, searchable: false },
                    { data: 'weighing_qty', name: 'formulations_details.weighing_qty' },
                    { data: 'raw_material_percentage', name: 'formulations_details.raw_material_percentage' },
                    { data: 'action', name: 'action', orderable: false, searchable: false }
                ]
            });
        }

        initDataTable("{{ $requestSample->id }}");

        selectFungsi.on('change', function() {
            var functionId = $(this).val();
            
            if (!isLoadingEditData) {
                clearSelect(selectBahanBaku);
                clearSelect(selectSupplier);
                inputStok.val('');
                inputHalal.val('');
                inputRawMaterialDetailId.val('');
            }

            if (!functionId) return;

            $.ajax({
                url: ajaxCheckUrl,
                method: 'GET',
                data: { function_id: functionId },
                dataType: 'json',
                success: function(response) {
                    if (response.status === 'success' && response.raw_materials) {
                        selectBahanBaku.prop('disabled', false);
                        selectBahanBaku.empty().append('<option value="">Pilih Bahan</option>');
                        $.each(response.raw_materials, function(index, item) {
                            selectBahanBaku.append(new Option(item.name, item.id, false, false));
                        });
                        
                        if (isLoadingEditData && editDataToLoad.bahan_baku_id) {
                            selectBahanBaku.val(editDataToLoad.bahan_baku_id).trigger('change');
                        } else {
                            selectBahanBaku.trigger('change');
                        }
                    }
                },
                error: function(xhr) {
                    Swal.fire('Error', 'Gagal memuat data bahan baku.', 'error');
                }
            });
        });

        selectBahanBaku.on('change', function() {
            var bahanBakuId = $(this).val();
            var functionId = selectFungsi.val();

            if (!isLoadingEditData) {
                clearSelect(selectSupplier);
                inputStok.val('');
                inputHalal.val('');
                inputRawMaterialDetailId.val('');
            }

            if (!bahanBakuId || !functionId) return;

            $.ajax({
                url: ajaxCheckUrl,
                method: 'GET',
                data: {
                    function_id: functionId,
                    bahan_baku_id: bahanBakuId
                },
                dataType: 'json',
                success: function(response) {
                    if (response.status === 'success' && response.suppliers) {
                        selectSupplier.prop('disabled', false);
                        selectSupplier.empty().append('<option value="">Pilih Supplier</option>');
                        $.each(response.suppliers, function(index, item) {
                            selectSupplier.append(new Option(item.prefix + ' ' + item.name, item.id, false, false));
                        });
                        
                        if (isLoadingEditData && editDataToLoad.supplier_id) {
                            selectSupplier.val(editDataToLoad.supplier_id).trigger('change');
                        } else {
                            selectSupplier.trigger('change');
                        }
                    }
                },
                error: function(xhr) {
                    Swal.fire('Error', 'Gagal memuat data supplier.', 'error');
                }
            });
        });

        selectSupplier.on('change', function() {
            var supplierId = $(this).val();
            var bahanBakuId = selectBahanBaku.val();
            var functionId = selectFungsi.val();

            if (!isLoadingEditData) {
                inputStok.val('');
                inputHalal.val('');
                inputRawMaterialDetailId.val('');
            }
            
            if (!supplierId || !bahanBakuId || !functionId) return;

            $.ajax({
                url: ajaxCheckUrl,
                method: 'GET',
                data: {
                    function_id: functionId,
                    bahan_baku_id: bahanBakuId,
                    supplier_id: supplierId
                },
                dataType: 'json',
                success: function(response) {
                    if (response.status === 'success' && response.detail) {
                        inputStok.val(response.detail.stock);
                        inputHalal.val(response.detail.halal_status);
                        inputRawMaterialDetailId.val(response.detail.raw_material_detail_id);
                        
                        if (isLoadingEditData) {
                            isLoadingEditData = false;
                            editDataToLoad = {};
                        }
                    }
                },
                error: function(xhr) {
                    Swal.fire('Error', 'Gagal memuat detail bahan baku.', 'error');
                }
            });
        });

        $('#submitDetailButton').on('click', function(e) {
            e.preventDefault();

            var form = $('#formulationDetailForm');
            var data = form.serialize();
            var submitButton = $(this);
            var url, method;

            if (isEditMode) {
                var detailId = $('#edit_detail_id').val();
                url = "{{ url('portal/rnd/formulation/details/update') }}/" + detailId;
                method = 'POST';
            } else {
                url = form.attr('action');
                method = form.attr('method');
            }

            submitButton.prop('disabled', true).text('Menyimpan...');

            $.ajax({
                url: url,
                method: method,
                data: data,
                dataType: 'json',
                success: function(response) {
                    if (response.status === 'success') {
                        Swal.fire('Berhasil!', response.message, 'success');
                        detailTable.ajax.reload();
                        if (isEditMode) {
                            resetFormToCreateMode();
                        } else {
                            clearDetailForm();
                        }
                        
                    } else {
                        Swal.fire('Gagal!', 'Terjadi kesalahan.', 'error');
                    }
                },
                error: function(xhr) {
                    var errorMessage = 'Terjadi kesalahan. Silakan coba lagi.';
                    if (xhr.status === 422) {
                        var errors = xhr.responseJSON.errors;
                        errorMessage = 'Terdapat kesalahan validasi:<br><br>';
                        var errorList = '<ul style="text-align: left;">';
                        $.each(errors, function(key, value) {
                            errorList += '<li>' + value[0] + '</li>';
                        });
                        errorList += '</ul>';
                        errorMessage += errorList;
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }
                    Swal.fire({
                        title: 'Gagal!',
                        html: errorMessage,
                        icon: 'error'
                    });
                },
                complete: function() {
                    if (!isEditMode) {
                         submitButton.prop('disabled', false).text('Simpan Bahan Baku');
                    } else {
                         submitButton.prop('disabled', false).text('Update Bahan Baku');
                    }
                }
            });
        });

        $('#cancelEditButton').on('click', function() {
            resetFormToCreateMode();
        });

        $('#details-table').on('click', '.edit-btn', function() {
            var detailId = $(this).data('id');
            var getUrl = "/portal/rnd/formulation/details/get/" + detailId;
            getUrl = getUrl.replace(':id', detailId);

            $.ajax({
                url: getUrl,
                method: 'GET',
                dataType: 'json',
                success: function(response) {
                    if (response.status === 'success') {
                        var data = response.data;
                        
                        isEditMode = true;
                        isLoadingEditData = true;
                        editDataToLoad = {
                            bahan_baku_id: data.bahan_baku_id,
                            supplier_id: data.supplier_id
                        };

                        $('#edit_detail_id').val(data.id);
                        
                        $('select[name="phase"]').val(data.phase).trigger('change');
                        $('input[name="weighing_qty"]').val(data.weighing_qty);
                        $('input[name="raw_material_percentage"]').val(data.raw_material_percentage);
                        $('input[name="jumlah_timbang"]').val(data.jumlah_timbang);
                        $('input[name="trial"]').val(data.trial);
                        $('input[name="code"]').val(data.code_formulation);

                        $('#headerDataSection input, #headerDataSection select').prop('disabled', true);
                        $('#staffDataSection select').prop('disabled', true).trigger('change');
                        $('#trial_select').prop('disabled', true).trigger('change');

                        selectFungsi.val(data.function_id).trigger('change');

                        $('#submitDetailButton').text('Update Bahan Baku').removeClass('btn-success').addClass('btn-primary');
                        $('#cancelEditButton').show();

                        $('html, body').animate({
                            scrollTop: $('#formPanelBody').offset().top - 20
                        }, 500);
                        
                        if (!$('#formPanelBody').is(':visible')) {
                            $('#toggleFormButton').click();
                        }

                    } else {
                        Swal.fire('Error', 'Gagal mengambil data detail.', 'error');
                    }
                },
                error: function() {
                    Swal.fire('Error', 'Gagal mengambil data detail.', 'error');
                }
            });
        });

        $('#details-table').on('click', '.delete-btn', function() {
            var detailId = $(this).data('id');
            var deleteUrl = "{{ url('portal/rnd/formulation/details/destroy') }}/" + detailId;

            Swal.fire({
                title: 'Anda yakin?',
                text: "Data detail ini akan dihapus secara permanen!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: deleteUrl,
                        method: 'DELETE',
                        data: {
                            _token: "{{ csrf_token() }}"
                        },
                        dataType: 'json',
                        success: function(response) {
                            if (response.status === 'success') {
                                Swal.fire('Dihapus!', response.message, 'success');
                                detailTable.ajax.reload();
                            } else {
                                Swal.fire('Gagal!', response.message, 'error');
                            }
                        },
                        error: function() {
                            Swal.fire('Error!', 'Gagal menghapus data.', 'error');
                        }
                    });
                }
            });
        });

        $('input[name="weighing_qty"], input[name="raw_material_percentage"], input[name="jumlah_timbang"]').on('keydown', function(event) {
            if (event.key === 'Enter' || event.keyCode === 13) {
                event.preventDefault();
                $('#submitDetailButton').click();
            }
        });

        $(document).on('keydown', function(event) {
            if (event.ctrlKey) {
                if (event.key === 's' || event.keyCode === 83 || event.key === 'Enter' || event.keyCode === 13) {
                    event.preventDefault();
                    if ($('#formPanelBody').is(':visible') && !$('#submitDetailButton').is(':disabled')) {
                        $('#submitDetailButton').click();
                    }
                }
            }
        });

    });
</script>
@endpush