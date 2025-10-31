@extends('layouts.admin.app')
@section('title', $page)
@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://unpkg.com/tabulator-tables@4.9.3/dist/css/tabulator.min.css" rel="stylesheet">
    <style>
        .panel-heading {display: flex; align-items: center; justify-content: space-between;}
        .panel-heading .panel-title {margin: 0;}
        .panel-heading .close {font-size: 24px; line-height: 1; padding: 0; margin: 0;}
        .horizontal-timeline {position: relative; margin: 30px 0 50px;}
        .timeline-tabs {display: flex; justify-content: space-between; position: relative; margin-bottom: 40px;}
        .timeline-tab {flex: 1; text-align: center; position: relative; cursor: pointer; z-index: 2;}
        .timeline-tab .tab-icon {width: 50px; height: 50px; background: #e0e0e0; border: 3px solid #e0e0e0; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; margin: 0 auto; transition: all 0.3s ease; position: relative; z-index: 3;}
        .timeline-tab .tab-icon i {font-size: 20px; color: #999;}
        .timeline-tab .tab-label {margin-top: 12px; font-size: 14px; font-weight: 600; color: #999; transition: all 0.3s ease;}
        .timeline-tab .tab-step {font-size: 18px; font-weight: bold; color: #999;}
        .timeline-tab.active .tab-icon {background: #5fbeaa; border-color: #5fbeaa; box-shadow: 0 0 0 4px rgba(95, 190, 170, 0.2);}
        .timeline-tab.active .tab-icon i, .timeline-tab.active .tab-step {color: white;}
        .timeline-tab.active .tab-label {color: #5fbeaa;}
        .timeline-tab.completed .tab-icon {background: #5fbeaa; border-color: #5fbeaa;}
        .timeline-tab.completed .tab-icon i, .timeline-tab.completed .tab-step {color: white;}
        .timeline-tab.completed .tab-label {color: #5fbeaa;}
        .timeline-line {position: absolute; top: 25px; left: 10%; right: 10%; height: 3px; background: #e0e0e0; z-index: 1;}
        .timeline-line-progress {position: absolute; top: 0; left: 0; height: 100%; background: #5fbeaa; transition: width 0.4s ease; width: 0%;}
        .step-content {display: none; animation: fadeIn 0.4s;}
        .step-content.active {display: block;}
        @keyframes fadeIn {from {opacity: 0; transform: translateY(10px);} to {opacity: 1; transform: translateY(0);}}
        .timeline-tab:not(.active):hover .tab-icon {transform: scale(1.1); border-color: #5fbeaa;}
        .timeline-tab:not(.active):hover .tab-label {color: #5fbeaa;}
        @media (max-width: 768px) {.timeline-tab .tab-label {font-size: 11px;} .timeline-tab .tab-icon {width: 40px; height: 40px;} .timeline-tab .tab-icon i {font-size: 16px;} .timeline-line {top: 20px;}}
        .btn-navigation {min-width: 120px; margin: 5px;}
    </style>
@endpush

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="panel panel-color panel-info">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
                <button type="button" class="close" data-toggle="collapse" data-target="#checkBatchPanel">
                    <span class="glyphicon glyphicon-eye-close"></span>
                </button>
            </div>
            <div class="panel-body collapse in" id="checkBatchPanel">
                <div class="container-fluid">

                    <!-- Timeline -->
                    <div class="horizontal-timeline">
                        <div class="timeline-tabs">
                            <div class="timeline-tab active" data-step="1">
                                <div class="tab-icon"><i class="fa fa-file-text"></i></div>
                                <div class="tab-label">Form Batch</div>
                            </div>
                            <div class="timeline-tab" data-step="2">
                                <div class="tab-icon"><i class="fa fa-table"></i></div>
                                <div class="tab-label">Staging Batch</div>
                            </div>
                            <div class="timeline-tab" data-step="3">
                                <div class="tab-icon"><i class="fa fa-check-circle"></i></div>
                                <div class="tab-label">Konfirmasi</div>
                            </div>
                            <div class="timeline-line"><div class="timeline-line-progress"></div></div>
                        </div>
                    </div>

                    <!-- Step 1 -->
                    <div class="step-content active" id="step1">
                        <div class="row">
                            <div class="col-md-6">
                                <label>No PO</label>
                                <select class="form-control select2" id="noPo"><option value="">Select No PO</option></select>
                            </div>
                            <div class="col-md-6">
                                <label>Nama Produk</label>
                                <select class="form-control select2" id="namaProduk"><option value="">Select Nama Produk</option></select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <label>No Formulasi</label>
                                <input type="text" class="form-control" id="noFormulasi" readonly>
                            </div>
                            <div class="col-md-6">
                                <label>QTY PO (pcs)</label>
                                <input type="text" class="form-control" id="qtyPo" readonly>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <label>Netto (satuan)</label>
                                <input type="text" class="form-control" id="netto" readonly>
                            </div>
                            <div class="col-md-6">
                                <label>Satuan</label>
                                <input type="text" class="form-control" id="satuan" readonly>
                            </div>
                        </div>

                        <!-- QTY Produksi (gr) - Otomatis -->
                        <div class="row">
                            <div class="col-md-6">
                                <label>QTY Produksi (gr)</label>
                                <input type="text" class="form-control" id="qtyProduksiGr" readonly>
                            </div>
                            <div class="col-md-6">
                                <label>Penambahan %</label>
                                <input type="number" class="form-control" id="penambahan" value="0" step="0.01">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <label>Total Produksi (kg)</label>
                                <input type="text" class="form-control" id="totalProduksiKg" readonly>
                            </div>
                            <div class="col-md-6">
                                <label>Total Produksi (gr)</label>
                                <input type="text" class="form-control" id="totalProduksiGr" readonly>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <label>Mesin Mixing</label>
                                <select class="form-control select2" id="mesinMixing">
                                    <option value="">Select Mesin</option>
                                    @forelse ($machineList as $item)
                                        <option value="{{ $item->id }}" data-kapasitas="{{ $item->limit }}">{{ $item->name }} {{ $item->limit }} {{ $item->unit }} </option>
                                    @empty
                                         <option value="">-- belum ada data --</option>
                                    @endforelse
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label>Jumlah Lot</label>
                                <input type="number" class="form-control" id="jumlahLot" readonly style="background:#f5f5f5;">
                            </div>
                        </div>

                        <div class="row mt-3">
                            <div class="col-md-12 text-center">
                                <button type="button" class="btn btn-primary btn-navigation" id="nextStep1">
                                    Next
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Step 2 -->
                    <div class="step-content" id="step2">
                        <div class="row"><div class="col-md-12"><div id="stagingBatchTable"></div></div></div>
                        <div class="row mt-3">
                            <div class="col-md-12 text-center">
                                <button type="button" class="btn btn-default btn-navigation" id="prevStep2">Previous</button>
                                <button type="button" class="btn btn-primary btn-navigation" id="nextStep2">Next</button>
                            </div>
                        </div>
                    </div>

                    <!-- Step 3 -->
                    <div class="step-content" id="step3">
                        <div class="alert alert-info">
                            <h4>Konfirmasi</h4>
                            <p>Pastikan semua data sudah benar sebelum menyimpan.</p>
                        </div>
                        <div class="row mt-3">
                            <div class="col-md-12 text-center">
                                <button type="button" class="btn btn-default btn-navigation" id="prevStep3">Previous</button>
                                <button type="button" class="btn btn-danger btn-navigation" id="cancelBtn">Cancel</button>
                                <button type="button" class="btn btn-success btn-navigation" id="saveBtn">Save</button>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- List Batch -->
        <div class="col-lg-12">
            <div class="panel panel-color panel-warning">
                <div class="panel-heading"><h3 class="panel-title">List Batch Final</h3></div>
                <div class="panel-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped" id="table-batch">
                            <thead>
                                 <tr>
                                    <th>No</th>
                                    <th>No Batch</th>
                                    <th>No Formulasi</th>
                                    <th>No PO</th>
                                    <th>Nama Produk</th>
                                    <th>Netto</th>
                                    <th>Mesin Mixing</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://unpkg.com/tabulator-tables@4.9.3/dist/js/tabulator.min.js"></script>
<script>
    $(document).ready(function() {
        $('.select2').select2();
        let currentStep = 1;
        let tabulatorTable = null;
        let poData = [];

        // --- UTILS ---
        function generateBatchNumber(batchCode = null) {
            return new Promise((resolve, reject) => {
                $.ajax({
                    url: "{{ route('ppic.batch.generate-number') }}",
                    method: 'POST',
                    dataType: 'json',
                    data: { batch_code: batchCode, _token: "{{ csrf_token() }}" },
                    success: function(response) {
                        response.success ? resolve(response.batch_number) : reject(response.message);
                    },
                    error: function() { reject('Gagal generate batch'); }
                });
            });
        }

        function deleteBatchNumber(batchCode) {
            return new Promise((resolve, reject) => {
                $.ajax({
                    url: "{{ route('ppic.batch.delete-number') }}",
                    method: 'POST',
                    dataType: 'json',
                    data: { batch_code: batchCode, _token: "{{ csrf_token() }}" },
                    success: function(response) {
                        response.success ? resolve(true) : reject(response.message);
                    },
                    error: function() { reject('Gagal hapus batch'); }
                });
            });
        }

        function formatNumber(value) {
            let num = Number(value);
            return isNaN(num) ? 0 : Math.round(num);
        }

        function parseNetto(nettoText) {
            return parseFloat(nettoText.replace(/\D/g, '')) || 0;
        }

        // --- NAVIGASI ---
        function navigateToStep(step) {
            $('.step-content').removeClass('active');
            $('#step' + step).addClass('active');
            $('.timeline-tab').removeClass('active completed');
            $('.timeline-tab').each(function() {
                let s = parseInt($(this).data('step'));
                if (s < step) $(this).addClass('completed');
                else if (s === step) $(this).addClass('active');
            });
            $('.timeline-line-progress').css('width', ((step - 1) / 2) * 100 + '%');
            currentStep = step;
        }

        $('.timeline-tab').on('click', function() {
            let target = parseInt($(this).data('step'));
            if (target === 2 && currentStep === 1 && !validateStep1()) return;
            if (target <= currentStep || target === currentStep + 1) {
                navigateToStep(target);
                if (target === 2 && !tabulatorTable) initializeTabulator();
            }
        });

        // --- VALIDASI ---
        function validateStep1() {
            const required = ['#noPo', '#namaProduk', '#noFormulasi', '#qtyPo', '#netto', '#mesinMixing', '#jumlahLot'];
            for (let selector of required) {
                if (!$(selector).val()) {
                    alert('Harap lengkapi semua field!');
                    return false;
                }
            }
            return true;
        }

        $('#nextStep1').on('click', () => { 
            if (validateStep1()) { 
                navigateToStep(2); 
                if (!tabulatorTable) initializeTabulator(); 
            } 
        });
        
        $('#prevStep2').on('click', () => navigateToStep(1));
        $('#nextStep2').on('click', () => navigateToStep(3));
        $('#prevStep3').on('click', () => navigateToStep(2));

        $('#cancelBtn').on('click', function() {
            if (confirm('Batalkan semua?')) {
                navigateToStep(1);
                $('input, select').val('').trigger('change');
                $('#qtyProduksiGr, #totalProduksiKg, #totalProduksiGr, #jumlahLot').val('');
                if (tabulatorTable) tabulatorTable.setData([]);
            }
        });

        // --- TABULATOR ---
        function initializeTabulator() {
            let jumlahLot = parseInt($('#jumlahLot').val()) || 0;
            let totalKg = parseInt($('#totalProduksiKg').val()) || 0;
            let totalGr = parseInt($('#totalProduksiGr').val()) || 0;
            let mesinId = parseInt($('#mesinMixing').val()) || null; // angka
            let mesinNama = $('#mesinMixing').find('option:selected').text();

            let batchData = [];
            for (let i = 1; i <= jumlahLot; i++) {
                batchData.push({
                    noBatch: '',
                    noFormulasi: $('#noFormulasi').val(),
                    noPo: $('#noPo').val(),
                    namaProduk: $('#namaProduk').val(),
                    netto: $('#netto').val(),
                    mesinMixing: mesinNama,
                    mesinMixingId: mesinId, // angka
                    qtyPo: parseInt($('#qtyPo').val()) || 0,
                    qtyProduksiGr: formatNumber(totalGr / jumlahLot),
                    penambahan: parseFloat($('#penambahan').val()) || 0,
                    totalProduksiKg: formatNumber(totalKg / jumlahLot),
                    totalProduksiGr: formatNumber(totalGr / jumlahLot),
                    jumlahLot: jumlahLot
                });
            }

            if (tabulatorTable) tabulatorTable.destroy();

            tabulatorTable = new Tabulator("#stagingBatchTable", {
                data: batchData,
                layout: "fitColumns",
                columns: [
                    { 
                        title: "No Batch", 
                        field: "noBatch", 
                        editor: "input", 
                        headerSort: false,
                        cellEdited: async function(cell) {
                            const newValue = cell.getValue()?.trim();
                            const oldValue = cell.getOldValue()?.trim();

                            if (oldValue && !newValue) {
                                try { await deleteBatchNumber(oldValue); }
                                catch (err) { console.error(err); }
                                return;
                            }

                            if (newValue && newValue.length >= 4 && !newValue.includes(' ')) {
                                try {
                                    const batchNum = await generateBatchNumber(newValue);
                                    cell.setValue(batchNum);
                                } catch (error) {
                                    console.error('Error generate batch:', error);
                                    cell.setValue(oldValue || '');
                                }
                            }
                        }
                    },
                    { title: "No Formulasi", field: "noFormulasi" },
                    { title: "No PO", field: "noPo" },
                    { title: "Nama Produk", field: "namaProduk" },
                    { title: "Netto", field: "netto" },
                    { title: "Mesin Mixing", field: "mesinMixing" },
                    { title: "Total (kg)", field: "totalProduksiKg" },
                    { title: "Total (gr)", field: "totalProduksiGr" }
                ]
            });
        }

        // --- SAVE BATCH ---
        $('#saveBtn').on('click', function() {
            if (!tabulatorTable) { alert('Tidak ada data!'); return; }
            let data = tabulatorTable.getData();
            
            if (data.length === 0 || !data[0].noBatch) {
                alert('Lengkapi No Batch terlebih dahulu!');
                return;
            }

            const batches = data.map(item => ({
                batch_code: item.noBatch,
                po_number: item.noPo,
                product_name: item.namaProduk,
                netto: parseNetto(item.netto), // 100 ml → 100
                formulation: item.noFormulasi,
                po_qty: parseInt(item.qtyPo) || 0,
                production_qty: formatNumber(item.qtyProduksiGr),
                addition: parseFloat(item.penambahan) || 0,
                total_production: formatNumber(item.totalProduksiGr),
                machine_id: parseInt(item.mesinMixingId), // angka
                lot_count: data.length // jumlah batch
            }));

            $.ajax({
                url: "{{ route('ppic.save_batch') }}",
                method: 'POST',
                data: { batches: batches, _token: "{{ csrf_token() }}" },
                success: function(response) {
                    if (response.success) {
                        Swal.fire('Success', response.message, 'success');
                        navigateToStep(1);
                        $('input, select').val('').trigger('change');
                        $('#qtyProduksiGr, #totalProduksiKg, #totalProduksiGr, #jumlahLot').val('');
                        if ($.fn.DataTable.isDataTable('#table-batch')) {
                            $('#table-batch').DataTable().ajax.reload();
                        }
                    }
                },
                error: function(error) {
                    let msg = error.responseJSON?.message || 'Gagal simpan!';
                    Swal.fire('Error', msg, 'error');
                }
            });
        });

        // --- LOAD PO ---
        $.ajax({
            url: "{{ route('ppic.list_po.index') }}",
            method: 'GET',
            dataType: 'json',
            success: function(data) {
                poData = data.data || [];
                let uniquePOs = [...new Set(poData.map(item => item['No PO']))];
                $('#noPo').empty().append('<option value="">Select No PO</option>');
                uniquePOs.forEach(po => $('#noPo').append(`<option value="${po}">${po}</option>`));

                $('#noPo').on('change', function() {
                    let po = $(this).val();
                    $('#namaProduk').empty().append('<option value="">Select Nama Produk</option>');
                    if (po) {
                        poData.filter(item => item['No PO'] === po).forEach(p => {
                            $('#namaProduk').append(`<option value="${p['Nama Product']}">${p['Nama Product']}</option>`);
                        });
                    }
                });

                $('#namaProduk').on('change', function() {
                    let po = $('#noPo').val();
                    let prod = $(this).val();
                    let selected = poData.find(item => item['No PO'] === po && item['Nama Product'] === prod);
                    if (selected) {
                        $('#noFormulasi').val(selected['No Formulasi'] || '-');
                        $('#qtyPo').val(selected['QTY'] || '-');
                        $('#netto').val(selected['Netto'] || '-');
                        $('#satuan').val(selected['Satuan'] || '-');
                        calculateProduksi(); 
                    }
                });
            }
        });

        // --- KALKULASI ---
        function calculateProduksi() {
            let nettoText = $('#netto').val();
            let qtyPo = parseFloat($('#qtyPo').val()) || 0;
            let nettoNumeric = parseNetto(nettoText);
            let penambahan = parseFloat($('#penambahan').val()) || 0;

            if (qtyPo > 0 && nettoNumeric > 0) {
                let qtyProduksiGr = Math.round(nettoNumeric * qtyPo);
                let totalGr = Math.round(qtyProduksiGr * (1 + penambahan / 100));
                let totalKg = Math.round(totalGr / 1000);

                $('#qtyProduksiGr').val(qtyProduksiGr);
                $('#totalProduksiGr').val(totalGr);
                $('#totalProduksiKg').val(totalKg);

                if ($('#mesinMixing').val()) {
                    $('#mesinMixing').trigger('change');
                }
            }
        }

        $('#penambahan').on('input', calculateProduksi);

        $('#mesinMixing').on('change', function() {
            let kapasitas = parseFloat($(this).find('option:selected').data('kapasitas')) || 0;
            let totalKg = parseInt($('#totalProduksiKg').val()) || 0;
            if (kapasitas > 0 && totalKg > 0) {
                let jumlahLot = Math.ceil(totalKg / kapasitas);
                $('#jumlahLot').val(jumlahLot);
                if (tabulatorTable) initializeTabulator();
            } else {
                $('#jumlahLot').val('');
            }
        });

        // DataTable List Batch
        $('#table-batch').DataTable({
            processing: true,
            serverSide: true,
            ajax: '{{ route("ppic.batch_po.index") }}',
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                { data: 'batch_code', name: 'batch_code', title: 'No Batch' },
                { data: 'formulation', name: 'formulation', title: 'No Formulasi' },
                { data: 'po_number', name: 'po_number', title: 'No PO' },
                { data: 'product_name', name: 'product_name', title: 'Nama Produk' },
                { data: 'netto', name: 'netto', title: 'Netto' },
                { data: 'mesin_mixing', name: 'mesin_mixing', title: 'Mesin Mixing' },
                { data: 'total_production', name: 'total_production', title: 'Total (Gr)' }
            ]
        });
    });
</script>
@endpush