@extends('layouts.admin.app')
@section('title', $page)
@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .panel-heading {display: flex; align-items: center; justify-content: space-between;}
        .panel-heading .panel-title {margin: 0;}
        .panel-heading .close {font-size: 24px; line-height: 1; padding: 0; margin: 0;}
        #rawMaterialsTable .loading-row td {text-align: center; font-style: italic;}
    </style>
@endpush
@section('content')
    <div class="row">
        <div class="col-lg-12">
            <div class="panel panel-color panel-info">
                <div class="panel-heading">
                    <h3 class="panel-title">{{ $page }}</h3>
                    <button type="button" class="close" data-toggle="collapse" data-target="#checkBatchPanel" aria-expanded="true" aria-controls="checkBatchPanel">
                        <span class="glyphicon glyphicon-eye-close" aria-hidden="true"></span>
                    </button>
                </div>
                <div class="panel-body collapse in" id="checkBatchPanel">
                    <div class="container mt-4">
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Kode Penimbangan</label>
                                <input type="text" class="form-control" id="kodePenimbangan" value="{{ $kodePenimbangan ?? '043/P/' . date('dmy') }}" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Tanggal</label>
                                <input type="text" class="form-control" id="tanggal" value="{{ date('d/m/Y') }}" readonly>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="noPo" class="form-label">No PO</label>
                                <select class="form-control select2" id="noPo" name="noPo">
                                    <option value="">Select No PO</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="namaProduk" class="form-label">Nama Produk</label>
                                <select class="form-control select2" id="namaProduk" name="namaProduk">
                                    <option value="">Select Nama Produk</option>
                                </select>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="batch" class="form-label">Batch</label>
                                <select class="form-control select2" id="batch" name="batch">
                                    <option value="">Select Batch</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="netoProduk" class="form-label">Neto Produk</label>
                                <input type="text" class="form-control" id="netoProduk" name="netoProduk" readonly>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Penambahan %</label>
                                <input type="number" class="form-control" id="penambahan" value="0" step="0.01">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">No Formulasi</label>
                                <input type="text" class="form-control" id="noFormulasi" readonly>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="qtyProduksi" class="form-label">QTY Produksi (gr)</label>
                                <input type="text" class="form-control" id="qtyProduksi" name="qtyProduksi" readonly>
                            </div>
                            <div class="col-md-6">
                                <label for="totalProduksi" class="form-label">Total Produksi (gr)</label>
                                <input type="text" class="form-control" id="totalProduksi" name="totalProduksi" readonly>
                            </div>
                        </div>

                        <br>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <h5>List Kebutuhan Bahan Baku:</h5>
                            </div>
                            <div class="col-md-6 text-right">
                                <button type="button" class="btn btn-primary" id="check-btn">Check</button>
                                <button type="button" class="btn btn-success" id="simpan-batch-btn">Simpan Penimbangan</button>
                            </div>
                            <br>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered" id="rawMaterialsTable">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Supplyer</th>
                                        <th>Bahan Baku</th>
                                        <th>Bahan Baku 100%</th>
                                        <th>Qty Timbang (gr)</th>
                                        <th>Cek Stok (gr)</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>1</td>
                                        <td>#N/A</td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-12">
            <div class="panel panel-color panel-warning">
                <div class="panel-heading">
                    <h3 class="panel-title">List Penimbangan</h3>
                </div>
                <div class="panel-body">
                    <div class="container mt-4">
                        <div class="table-responsive">
                            <table class="table table-bordered" id="table-batch">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>No Formulasi</th>
                                        <th>Kode Penimbangan</th>
                                        <th>Nama Produk</th>
                                        <th>Neto</th>
                                        <th>Satuan</th>
                                        <th>No PO</th>
                                        <th>Batch</th>
                                        <th>Tanggal</th>
                                        <th>Total Produksi (gr)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td colspan="10">No batches found.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        $(document).ready(function() {
            $('.select2').select2();
            let poData = [];
            let formulationData = [];

            function calculateProductionQty(netto, qtyPO) {
                const nettoValue = parseFloat(netto) || 0;
                const poValue = parseFloat(qtyPO) || 0;
                return (nettoValue * poValue);
            }

            function calculateTotalProduction(qtyProduksi, penambahan) {
                const qty = parseFloat(qtyProduksi) || 0;
                const addition = parseFloat(penambahan) || 0;
                const total = qty + (qty * addition / 100);
                return total;
            }

            function calculateQtyTimbang(totalProduksi, persentase) {
                const total = parseFloat(totalProduksi) || 0;
                const persen = parseFloat(persentase) || 0;
                const qtyTimbang = total * (persen / 100);
                return qtyTimbang;
            }

            // ===== VALIDASI FORM =====
            function checkFormValidity() {
                let noPo = $('#noPo').val();
                let namaProduk = $('#namaProduk').val();
                let batch = $('#batch').val();
                let netoProduk = $('#netoProduk').val();
                let qtyProduksi = $('#qtyProduksi').val();
                let totalProduksi = $('#totalProduksi').val();
                let noFormulasi = $('#noFormulasi').val();
                let hasValidTableData = $('#rawMaterialsTable tbody tr').length > 0 && $('#rawMaterialsTable tbody tr td:nth-child(2)').text() !== '#N/A';

                return noPo && namaProduk && batch &&
                       netoProduk && !isNaN(netoProduk) && netoProduk > 0 &&
                       qtyProduksi && !isNaN(qtyProduksi) && qtyProduksi > 0 &&
                       totalProduksi && !isNaN(totalProduksi) && totalProduksi > 0 &&
                       noFormulasi && noFormulasi !== '-' && noFormulasi !== 'blm fiks formulasi' &&
                       hasValidTableData;
            }

            function showTableLoading() {
                $('#rawMaterialsTable tbody').html('<tr class="loading-row"><td colspan="7">Loading...</td></tr>');
            }

            function resetForm() {
                $('#noPo').val('').trigger('change');
                $('#namaProduk').val('').trigger('change');
                $('#batch').val('').trigger('change');
                $('#netoProduk').val('');
                $('#satuan').val('');
                $('#noFormulasi').val('');
                $('#qtyProduksi').val('');
                $('#totalProduksi').val('');
                $('#penambahan').val('0');
                $('#rawMaterialsTable tbody').html('<tr><td>1</td><td>#N/A</td><td></td><td></td><td></td><td></td><td></td></tr>');
                $('#simpan-batch-btn').prop('disabled', true);
            }

            function formatNumber(value) {
                let num = Number(value);
                if (isNaN(num)) return '0';
                
                num = Math.round(num * 100) / 100;
                return (num % 1 === 0) ? num.toString() : num.toString().replace(/\.?0+$/, '');
            }


            function updateTable(noFormulasi) {
                let filteredFormulations = formulationData.filter(item => item['No Formulasi'] === noFormulasi);
                let tbody = $('#rawMaterialsTable tbody');
                let totalProduksi = parseFloat($('#totalProduksi').val()) || 0;
                
                tbody.empty();
                if (filteredFormulations.length > 0) {
                    filteredFormulations.forEach((item, index) => {
                        let qtyTimbang = totalProduksi > 0 && item['Persentase'] ? calculateQtyTimbang(totalProduksi, item['Persentase']) : '0';
                        
                        tbody.append(`
                            <tr>
                                <td>${index + 1}</td>
                                <td>${item['Supplier'] || '#N/A'}</td>
                                <td>${item['Bahan Baku'] || ''}</td>
                                <td>${item['Persentase'] ? item['Persentase'] + '%' : ''}</td>
                                <td>${formatNumber(qtyTimbang)}</td>
                                <td>${item['Sisa Stok'] || ''}</td>
                                <td>${item['Status Stok'] || ''}</td>
                            </tr>
                        `);
                    });
                } else {
                    tbody.append('<tr><td>1</td><td>#N/A</td><td></td><td></td><td></td><td></td><td></td></tr>');
                    $('#simpan-batch-btn').prop('disabled', true);
                }
            }

            // ===== LOAD PO DATA =====
            $.ajax({
                url: "{{ route('ppic.list_po.index') }}",
                method: 'GET',
                dataType: 'json',
                success: function(data) {
                    poData = data.data || [];
                    let uniquePOs = [...new Set(poData.map(item => item['No PO']))];
                    $('#noPo').empty().append('<option value="">Select No PO</option>');
                    uniquePOs.forEach(po => {
                        $('#noPo').append(`<option value="${po}">${po}</option>`);
                    });

                    // ===== EVENT: CHANGE NO PO =====
                    $('#noPo').on('change', function() {
                        let selectedPO = $(this).val();
                        $('#batch').empty().append('<option value="">Select Batch</option>');
                        $('#namaProduk').empty().append('<option value="">Select Nama Produk</option>');
                        $('#batch').val('').trigger('change');
                        $('#netoProduk').val('');
                        $('#satuan').val('');
                        $('#noFormulasi').val('');
                        $('#qtyProduksi').val('');
                        $('#totalProduksi').val('');
                        $('#penambahan').val('0');
                        $('#rawMaterialsTable tbody').html('<tr><td>1</td><td>#N/A</td><td></td><td></td><td></td><td></td><td></td></tr>');

                        if (selectedPO) {
                            let filteredProducts = poData.filter(item => item['No PO'] === selectedPO);
                            filteredProducts.forEach(product => {
                                $('#namaProduk').append(`<option value="${product['Nama Product']}">${product['Nama Product']}</option>`);
                            });
                            $.ajax({
                                url: "{{ route('ppic.batch_search') }}",
                                method: 'POST',
                                data: {
                                    po_number: selectedPO,
                                    _token: $('meta[name="csrf-token"]').attr('content')
                                },
                                dataType: 'json',
                                success: function(response) {
                                    if (response.batch && response.batch.length > 0) {
                                        $('#simpan-batch-btn').prop('disabled', false);
                                        response.batch.forEach(function(item) {
                                            $('#batch').append(
                                                `<option value="${item.batch_code}">
                                                    ${item.batch_code} - ${item.product_name}
                                                </option>`
                                            );
                                        });
                                    } else {
                                        $('#batch').append('<option value="">No Batch Found</option>');
                                    }
                                },
                                error: function(xhr, status, error) {
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Error',
                                        text: 'Failed to load batch data. Please try again.'
                                    });
                                }
                            });
                        }
                    });

                    // ===== EVENT: CHANGE NAMA PRODUK =====
                    $('#namaProduk').on('change', function() {
                        let selectedPO = $('#noPo').val();
                        let selectedProduct = $(this).val();

                        if (selectedPO && selectedProduct) {
                            let selectedData = poData.find(item =>
                                item['No PO'] === selectedPO && item['Nama Product'] === selectedProduct
                            );

                            if (selectedData) {
                                let nettoValue = selectedData['Netto'];
                                let nettoNumeric = parseFloat(nettoValue.replace(/\D/g, '')) || 0;
                                let qtyPO = parseFloat(selectedData['QTY']) || 0;
                                
                                let qtyProduksi = calculateProductionQty(nettoNumeric, qtyPO);
                                
                                $('#satuan').val(selectedData['Satuan'] || '-');
                                $('#netoProduk').val(selectedData['Netto'] || '');
                                $('#noFormulasi').val(selectedData['No Formulasi'] || '-');
                                $('#qtyProduksi').val(qtyProduksi);
                                
                                let penambahan = parseFloat($('#penambahan').val()) || 0;
                                let totalProduksi = calculateTotalProduction(qtyProduksi, penambahan);
                                $('#totalProduksi').val(totalProduksi);
                                
                                $('#batch').val('').trigger('change');
                                $('#simpan-batch-btn').prop('disabled', true);

                                let noFormulasi = selectedData['No Formulasi'];
                                if (noFormulasi && noFormulasi !== '-' && noFormulasi !== 'blm fiks formulasi') {
                                    showTableLoading();
                                    $.ajax({
                                        url: "{{ route('ppic.formulation') }}",
                                        method: 'GET',
                                        data: { no_formulasi: noFormulasi },
                                        dataType: 'json',
                                        success: function(data) {
                                            formulationData = data.data || [];
                                            updateTable(noFormulasi);
                                        },
                                        error: function(error) {
                                            Swal.fire({
                                                icon: 'error',
                                                title: 'Error',
                                                text: 'Failed to load formulation data. Please try again.'
                                            });
                                            $('#rawMaterialsTable tbody').html('<tr><td>1</td><td>#N/A</td><td></td><td></td><td></td><td></td><td></td></tr>');
                                        }
                                    });
                                } else {
                                    $('#rawMaterialsTable tbody').html('<tr><td>1</td><td>#N/A</td><td></td><td></td><td></td><td></td><td></td></tr>');
                                }
                            }
                        }
                    });

                    // ===== EVENT: CHANGE PENAMBAHAN =====
                    $('#penambahan').on('input', function() {
                        let qtyProduksi = parseFloat($('#qtyProduksi').val()) || 0;
                        let penambahan = parseFloat($(this).val()) || 0;
                        
                        let totalProduksi = calculateTotalProduction(qtyProduksi, penambahan);
                        $('#totalProduksi').val(totalProduksi);
                        
                        let noFormulasi = $('#noFormulasi').val();
                        if (noFormulasi && formulationData.length > 0) {
                            updateTable(noFormulasi);
                        }
                        
                    });


                    // ===== EVENT: CHECK BUTTON =====
                    $('#check-btn').on('click', function() {
                        let noPo = $('#noPo').val();
                        let namaProduk = $('#namaProduk').val();
                        let noFormulasi = $('#noFormulasi').val();

                        if (!noPo || !namaProduk) {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Warning',
                                text: 'Please select No PO and Nama Produk.'
                            });
                        } else if (!noFormulasi || noFormulasi === '-' || noFormulasi === 'blm fiks formulasi') {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: 'No Formulasi is invalid or not available.'
                            });
                        } else if (formulationData.length === 0) {
                            showTableLoading();
                            $.ajax({
                                url: "{{ route('ppic.formulation') }}",
                                method: 'GET',
                                data: { no_formulasi: noFormulasi },
                                dataType: 'json',
                                success: function(data) {
                                    formulationData = data.data || [];
                                    if(formulationData.length === 0) {
                                        Swal.fire({
                                            icon: 'error',
                                            title: 'Error',
                                            text: 'No formulation data available for the selected No Formulasi.'
                                        });
                                        $('#rawMaterialsTable tbody').html('<tr><td>1</td><td>#N/A</td><td></td><td></td><td></td><td></td><td></td></tr>');
                                    } else {
                                        updateTable(noFormulasi);
                                        Swal.fire({
                                            icon: 'success',
                                            title: 'Success',
                                            text: 'Form data validated successfully.'
                                        });
                                    }
                                },
                                error: function(error) {
                                     Swal.fire({
                                        icon: 'error',
                                        title: 'Error',
                                        text: 'Failed to load formulation data. Please try again.'
                                    });
                                    $('#rawMaterialsTable tbody').html('<tr><td>1</td><td>#N/A</td><td></td><td></td><td></td><td></td><td></td></tr>');
                                }
                            });
                        } else {
                            updateTable(noFormulasi);
                            Swal.fire({
                                icon: 'success',
                                title: 'Success',
                                text: 'Form data re-checked successfully.'
                            });
                        }
                    });

                    // ===== EVENT: SIMPAN BATCH BUTTON =====
                    $('#simpan-batch-btn').on('click', function() {
                        if (!checkFormValidity()) {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Warning',
                                text: 'Please ensure all required fields are filled and valid.'
                            });
                            return;
                        }

                        let batchData = {
                            kode_penimbangan: $('#kodePenimbangan').val(),
                            tanggal: $('#tanggal').val(),
                            no_po: $('#noPo').val(),
                            nama_produk: $('#namaProduk').val(),
                            batch: $('#batch').val(),
                            neto_produk: $('#netoProduk').val(),
                            satuan: $('#satuan').val(),
                            no_formulasi: $('#noFormulasi').val(),
                            qty_produksi: $('#qtyProduksi').val(),
                            total_produksi: $('#totalProduksi').val(),
                            penambahan: $('#penambahan').val(),
                            raw_materials: []
                        };

                        $('#rawMaterialsTable tbody tr').each(function() {
                            let row = {
                                supplier: $(this).find('td:eq(1)').text(),
                                bahan_baku: $(this).find('td:eq(2)').text(),
                                persentase: $(this).find('td:eq(3)').text().replace('%', ''),
                                qty_timbang: $(this).find('td:eq(4)').text(),
                                sisa_stok: $(this).find('td:eq(5)').text(),
                                status_stok: $(this).find('td:eq(6)').text()
                            };
                            if (row.supplier !== '#N/A') {
                                batchData.raw_materials.push(row);
                            }
                        });

                        $.ajax({
                            url: "{{ route('ppic.save_batch') }}",
                            method: 'POST',
                            data: JSON.stringify(batchData),
                            contentType: 'application/json',
                            headers: {
                                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                            },
                            success: function(response) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Success',
                                    text: response.success || 'Batch saved successfully!'
                                });
                                resetForm();
                                $('#table-batch').DataTable().ajax.reload();
                            },
                            error: function(error) {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: 'Failed to save batch. Please try again.'
                                });
                            }
                        });
                    });
                },
                error: function(error) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to load PO data. Please try again.'
                    });
                    $('#simpan-batch-btn').prop('disabled', true);
                }
            });
        });
    </script>
@endpush