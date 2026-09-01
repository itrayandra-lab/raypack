@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-success">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-plus"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i>
                    <strong>Petunjuk:</strong> Pilih formulasi terlebih dahulu, kemudian tambahkan step-step prosedur pembuatan.
                </div>

                <form id="procedureForm" action="{{ route('procedures.store') }}" method="POST">
                    @csrf
                    
                    <!-- Formula Selection -->
                    <div class="panel panel-default">
                        <div class="panel-heading">
                            <h4 class="panel-title">1. Pilih Formulasi</h4>
                        </div>
                        <div class="panel-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="formula_id">Formulasi <span class="text-danger">*</span></label>
                                        <select class="form-control" id="formula_id" name="formula_id" required style="width:100%;">
                                            <option value="">-- Pilih Formulasi --</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Formula Info Display -->
                            <div id="formula-info" class="row" style="display: none;">
                                <div class="col-md-12">
                                    <div class="panel-group" id="accordion">
                                        <div class="panel panel-default">
                                            <div class="panel-heading">
                                                <h4 class="panel-title">
                                                    <a data-toggle="collapse" data-parent="#accordion" href="#collapseBasic">
                                                        <i class="fa fa-info-circle"></i> Informasi Dasar
                                                        <i class="fa fa-angle-down pull-right"></i>
                                                    </a>
                                                </h4>
                                            </div>
                                            <div id="collapseBasic" class="panel-collapse collapse in">
                                                <div class="panel-body">
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <table class="table table-borderless">
                                                                <tr>
                                                                    <th width="40%">No. Formulasi:</th>
                                                                    <td id="info-formula-no">-</td>
                                                                </tr>
                                                                <tr>
                                                                    <th>Nama Produk:</th>
                                                                    <td id="info-product-name">-</td>
                                                                </tr>
                                                                <tr>
                                                                    <th>Customer:</th>
                                                                    <td id="info-customer">-</td>
                                                                </tr>
                                                            </table>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <table class="table table-borderless">
                                                                <tr>
                                                                    <th width="40%">No Percobaan:</th>
                                                                    <td id="info-trial-no">-</td>
                                                                </tr>
                                                                <tr>
                                                                    <th>Netto:</th>
                                                                    <td id="info-netto">-</td>
                                                                </tr>
                                                                <tr>
                                                                    <th>Total %:</th>
                                                                    <td id="info-total-percentage">-</td>
                                                                </tr>
                                                            </table>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="panel panel-default">
                                            <div class="panel-heading">
                                                <h4 class="panel-title">
                                                    <a data-toggle="collapse" data-parent="#accordion" href="#collapseSpec" class="collapsed">
                                                        <i class="fa fa-flask"></i> Spesifikasi
                                                        <i class="fa fa-angle-down pull-right"></i>
                                                    </a>
                                                </h4>
                                            </div>
                                            <div id="collapseSpec" class="panel-collapse collapse">
                                                <div class="panel-body">
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <table class="table table-borderless">
                                                                <tr>
                                                                    <th width="40%">Bentuk:</th>
                                                                    <td id="spec-form">-</td>
                                                                </tr>
                                                                <tr>
                                                                    <th>Warna:</th>
                                                                    <td id="spec-color">-</td>
                                                                </tr>
                                                                <tr>
                                                                    <th>Aroma:</th>
                                                                    <td id="spec-odor">-</td>
                                                                </tr>
                                                                <tr>
                                                                    <th>Kemasan:</th>
                                                                    <td id="spec-packaging">-</td>
                                                                </tr>
                                                            </table>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <table class="table table-borderless">
                                                                <tr>
                                                                    <th width="40%">Viskositas:</th>
                                                                    <td id="spec-viscosity">-</td>
                                                                </tr>
                                                                <tr>
                                                                    <th>Viskositas (Time):</th>
                                                                    <td id="spec-viscosity-time">-</td>
                                                                </tr>
                                                                <tr>
                                                                    <th>pH:</th>
                                                                    <td id="spec-ph">-</td>
                                                                </tr>
                                                                <tr>
                                                                    <th>Homogenitas:</th>
                                                                    <td id="spec-homogeneity">-</td>
                                                                </tr>
                                                            </table>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="panel panel-default">
                                            <div class="panel-heading">
                                                <h4 class="panel-title">
                                                    <a data-toggle="collapse" data-parent="#accordion" href="#collapseIngredients" class="collapsed">
                                                        <i class="fa fa-list"></i> Daftar Bahan Baku
                                                        <i class="fa fa-angle-down pull-right"></i>
                                                    </a>
                                                </h4>
                                            </div>
                                            <div id="collapseIngredients" class="panel-collapse collapse">
                                                <div class="panel-body">
                                                    <div class="table-responsive">
                                                        <table class="table table-bordered table-sm">
                                                            <thead class="bg-primary" style="background-color: #337ab7; color: white;">
                                                                <tr>
                                                                    <th width="5%">No</th>
                                                                    <th width="8%">Fase</th>
                                                                    <th width="35%">Bahan Baku</th>
                                                                    <th width="10%">%</th>
                                                                    <th width="22%">Fungsi</th>
                                                                    <th width="20%">Supplier</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody id="ingredients-tbody">
                                                                <tr>
                                                                    <td colspan="6" class="text-center text-muted">Tidak ada data</td>
                                                                </tr>
                                                            </tbody>
                                                            <tfoot>
                                                                <tr style="background:#f5f5f5;font-weight:700;">
                                                                    <td colspan="3" class="text-right">Total</td>
                                                                    <td id="ingredients-total-pct" class="text-left">-</td>
                                                                    <td colspan="2"></td>
                                                                </tr>
                                                            </tfoot>
                                                        </table>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Procedure Steps UI -->
                    <div id="procedure-section" style="display: none;">
                        <button type="button" class="btn btn-info" id="btn-import-prosedur" style="margin-bottom:8px;">
                            <i class="fa fa-copy"></i> Import Prosedur
                        </button>
                        <div class="panel panel-success">
                            <div class="panel-heading">
                                <h4 class="panel-title">
                                    <i class="fa fa-plus"></i> Tambah Prosedur
                                </h4>
                            </div>
                            <div class="panel-body">
                                <div class="row">
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>Step <span class="text-danger">*</span></label>
                                            <input type="text" id="input-phase" class="form-control" placeholder="Contoh: Step 1 atau Pencampuran">
                                        </div>
                                    </div>
                                    <div class="col-md-9">
                                        <div class="form-group">
                                            <label>Deskripsi Prosedur <span class="text-danger">*</span></label>
                                            <textarea id="input-description" class="form-control" rows="2" placeholder="Deskripsi langkah prosedur..."></textarea>
                                        </div>
                                    </div>
                                    <div class="col-md-1">
                                        <div class="form-group">
                                            <label>&nbsp;</label>
                                            <button type="button" id="btn-add-step" class="btn btn-success btn-block">
                                                <i class="fa fa-plus"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-striped table-bordered" id="procedures-table">
                                <thead>
                                    <tr>
                                        <th width="50">No</th>
                                        <th width="100">Step</th>
                                        <th>Prosedur</th>
                                        <th width="100">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="procedures-tbody">
                                    <tr id="no-data-row">
                                        <td colspan="4" class="text-center text-muted">Belum ada step prosedur</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Hidden Inputs Container -->
                        <div id="hidden-inputs-container"></div>

                        <div class="form-group mt-3">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-save"></i> Simpan Prosedur
                            </button>
                            <a href="{{ route('procedures.index') }}" class="btn btn-default">
                                <i class="fa fa-arrow-left"></i> Kembali
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
{{-- Modal Import Prosedur --}}
<div class="modal fade" id="modal-import-prosedur" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-copy"></i> Import Prosedur</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Cari Formulasi (No. Formulasi / Nama Produk)</label>
                    <select id="select-formula-import" class="form-control" style="width:100%;"></select>
                </div>
                <div id="import-preview" style="display:none;margin-top:12px;">
                    <div class="panel panel-default">
                        <div class="panel-heading">
                            <h5 class="panel-title">
                                Prosedur dari <strong id="import-formula-no-label">-</strong>
                                <span class="badge pull-right" id="import-step-count">0 step</span>
                            </h5>
                        </div>
                        <div class="panel-body" style="padding:0;">
                            <table class="table table-bordered" style="margin-bottom:0;">
                                <thead>
                                    <tr>
                                        <th style="width:10%;">Step</th>
                                        <th>Prosedur</th>
                                    </tr>
                                </thead>
                                <tbody id="import-prosedur-tbody">
                                    <tr><td colspan="2" class="text-center text-muted">Memuat...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="btn-confirm-import" disabled>
                    <i class="fa fa-import"></i> Import Prosedur
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .select2-container { width: 100% !important; }
    .phase-badge {
        display: inline-block;
        min-width: 24px;
        height: 24px;
        line-height: 24px;
        padding: 0 8px;
        text-align: center;
        border-radius: 12px;
        background-color: #00bcd4;
        color: white;
        font-weight: bold;
    }
    .table-borderless td, .table-borderless th {
        border: none !important;
        padding: 5px 8px !important;
    }
    .panel-title a {
        display: block;
        text-decoration: none;
        color: #333;
    }
    .panel-title a:hover {
        text-decoration: none;
        color: #337ab7;
    }
    .panel-title a .fa-angle-down {
        transition: transform 0.3s;
    }
    .panel-title a.collapsed .fa-angle-down {
        transform: rotate(-90deg);
    }
    .sortable-ghost {
        background-color: #e0e8ff !important;
        opacity: 0.7;
    }
    #procedures-tbody tr {
        cursor: default;
    }
    #procedures-tbody .cell-phase {
        min-width: 80px;
    }
    #procedures-tbody .cell-desc {
        resize: vertical;
        min-width: 200px;
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script>
$(document).ready(function() {
    let procedures = [];
    
    $('#formula_id').select2({
        ajax: {
            url: '{{ route("formulation-verification.search-formulas") }}',
            dataType: 'json',
            delay: 250,
            data: function(params) {
                return { q: params.term, page: params.page || 1 };
            },
            processResults: function(data) {
                return {
                    results: data.results,
                    pagination: { more: data.pagination.more },
                };
            },
            cache: true
        },
        placeholder: '-- Pilih Formulasi --',
        minimumInputLength: 1,
        allowClear: true,
        width: '100%',
    });

    // === Modal Import Prosedur ===
    $('#select-formula-import').select2({
        dropdownParent: $('#modal-import-prosedur'),
        ajax: {
            url: '{{ route("formulation-verification.search-formulas") }}',
            dataType: 'json',
            delay: 250,
            data: function(params) {
                return { q: params.term, page: params.page || 1 };
            },
            processResults: function(data) {
                return {
                    results: data.results,
                    pagination: { more: data.pagination.more },
                };
            },
            cache: true
        },
        placeholder: 'Ketik no. formulasi atau nama produk...',
        minimumInputLength: 1,
        allowClear: true,
        width: '100%',
    });

    var importProcedures = [];

    $('#select-formula-import').on('change', function() {
        var data = $(this).select2('data');
        if (!data || !data[0] || !data[0].id) {
            $('#import-preview').hide();
            $('#btn-confirm-import').prop('disabled', true);
            return;
        }
        var id = data[0].id;
        $('#import-prosedur-tbody').html('<tr><td colspan="2" class="text-center"><i class="fa fa-spinner fa-spin"></i> Memuat...</td></tr>');
        $('#import-preview').show();
        $('#btn-confirm-import').prop('disabled', true);

        $.get("{{ route('procedures.get-by-formula', ':id') }}".replace(':id', id))
            .done(function(res) {
                importProcedures = res.procedures || [];
                $('#import-formula-no-label').text(res.formula_no);
                $('#import-step-count').text(importProcedures.length + ' step');

                var tbody = $('#import-prosedur-tbody');
                tbody.empty();
                if (importProcedures.length === 0) {
                    tbody.append('<tr><td colspan="2" class="text-center text-muted">Formulasi ini belum memiliki prosedur</td></tr>');
                } else {
                    importProcedures.forEach(function(p, i) {
                        tbody.append('<tr><td class="text-center"><span class="phase-badge">' + $('<span>').text(p.phase).html() + '</span></td><td>' + $('<span>').text(p.description).html() + '</td></tr>');
                    });
                    $('#btn-confirm-import').prop('disabled', false);
                }
            })
            .fail(function() {
                $('#import-prosedur-tbody').html('<tr><td colspan="2" class="text-center text-danger">Gagal memuat prosedur</td></tr>');
            });
    });

    $('#btn-import-prosedur').on('click', function() {
        importProcedures = [];
        $('#select-formula-import').val(null).trigger('change');
        $('#import-preview').hide();
        $('#btn-confirm-import').prop('disabled', true);
        $('#modal-import-prosedur').modal('show');
    });

    $('#btn-confirm-import').on('click', function() {
        if (importProcedures.length === 0) return;

        importProcedures.forEach(function(p) {
            procedures.push({ phase: p.phase, description: p.description });
        });
        renderTable();
        $('#modal-import-prosedur').modal('hide');
        Swal.fire('Sukses', importProcedures.length + ' step prosedur berhasil diimport.', 'success');
    });

    $('#modal-import-prosedur').on('hidden.bs.modal', function() {
        $('#select-formula-import').val(null).trigger('change');
        $('#import-preview').hide();
        $('#btn-confirm-import').prop('disabled', true);
    });

    $('#formula_id').on('change', function() {
        const val = $(this).val();
        if (val) {
            // Tampilkan loading
            $('#formula-info').show();
            $('#procedure-section').hide();
            $('#ingredients-tbody').html('<tr><td colspan="6" class="text-center"><i class="fa fa-spinner fa-spin"></i> Memuat data...</td></tr>');
            $('#info-formula-no, #info-product-name, #info-customer, #info-trial-no, #info-netto, #info-total-percentage').text('...');
            $('#ingredients-total-pct').text('...');

            $.get("{{ route('procedures.formula-info', ':id') }}".replace(':id', val))
                .done(function(data) {
                    
                    $('#info-formula-no').text(data.formula_no);
                    $('#info-product-name').text(data.product_name);
                    $('#info-customer').text(data.customer_name);
                    $('#info-trial-no').text(data.trial_no);
                    $('#info-netto').text(data.netto);
                    $('#info-total-percentage').text(data.total_percentage + '%');
                    
                    $('#spec-form').text(data.specification.form);
                    $('#spec-color').text(data.specification.color);
                    $('#spec-odor').text(data.specification.odor);
                    $('#spec-viscosity').text(data.specification.viscosity);
                    $('#spec-viscosity-time').text(data.specification.viscosity_time);
                    $('#spec-ph').text(data.specification.ph);
                    $('#spec-homogeneity').text(data.specification.homogeneity);
                    $('#spec-packaging').text(data.specification.packaging);
                    
                    const tbody = $('#ingredients-tbody');
                    tbody.empty();
                    if (data.ingredients && data.ingredients.length > 0) {
                        let totalPct = 0;
                        data.ingredients.forEach(function(ing) {
                            tbody.append(`
                                <tr>
                                    <td class="text-center">${ing.no}</td>
                                    <td class="text-center"><span class="badge badge-info">${ing.phase}</span></td>
                                    <td><small>${ing.name}</small></td>
                                    <td class="text-left">${ing.percentage}%</td>
                                    <td><small>${ing.function}</small></td>
                                    <td><small>${ing.supplier}</small></td>
                                </tr>
                            `);
                            totalPct += parseFloat(ing.percentage) || 0;
                        });
                        $('#ingredients-total-pct').text(totalPct % 1 === 0 ? totalPct.toFixed(0) + '%' : totalPct.toFixed(2) + '%');
                    } else {
                        tbody.append('<tr><td colspan="6" class="text-center text-muted">Tidak ada data</td></tr>');
                        $('#ingredients-total-pct').text('-');
                    }
                    
                    $('#formula-info').show();
                    $('#procedure-section').show();
                })
                .fail(function() {
                    Swal.fire('Error', 'Gagal mengambil data formulasi', 'error');
                });
        } else {
            $('#formula-info').hide();
            $('#procedure-section').hide();
        }
    });

    $('#btn-add-step').on('click', function() {
        const phase = $('#input-phase').val().trim();
        const description = $('#input-description').val().trim();

        if (!phase || !description) {
            Swal.fire('Error', 'Step dan Deskripsi harus diisi!', 'error');
            return;
        }

        if (description.length < 10) {
            Swal.fire('Error', 'Deskripsi minimal 10 karakter!', 'error');
            return;
        }

        procedures.push({ phase, description });
        renderTable();
        
        // Reset inputs
        $('#input-description').val('');
        $('#input-phase').val('');
    });

    function renderTable() {
        const tbody = $('#procedures-tbody');
        const container = $('#hidden-inputs-container');
        
        tbody.empty();
        container.empty();

        if (procedures.length === 0) {
            tbody.append('<tr id="no-data-row"><td colspan="4" class="text-center text-muted">Belum ada step prosedur</td></tr>');
            return;
        }

        procedures.forEach((proc, index) => {
            const row = `
                <tr data-index="${index}">
                    <td><i class="fa fa-arrows drag-handle" style="cursor:move;color:#999;"></i> ${index + 1}</td>
                    <td><input type="text" class="form-control input-sm cell-phase" data-index="${index}" value="${escapeHtml(proc.phase)}"></td>
                    <td><textarea class="form-control input-sm cell-desc" data-index="${index}" rows="2">${escapeHtml(proc.description)}</textarea></td>
                    <td>
                        <button type="button" class="btn btn-danger btn-xs btn-remove" data-index="${index}">
                            <i class="fa fa-trash"></i>
                        </button>
                    </td>
                </tr>
            `;
            tbody.append(row);

            // Add hidden inputs for form submission (kept updated on input)
            container.append(`
                <input type="hidden" name="procedures[${index}][phase]" value="${escapeHtml(proc.phase)}">
                <input type="hidden" name="procedures[${index}][description]" value="${escapeHtml(proc.description)}">
            `);
        });
    }

    // Sync typed values directly back to the procedures array + hidden inputs
    $(document).on('input', '#procedures-tbody .cell-phase, #procedures-tbody .cell-desc', function() {
        const $row = $(this).closest('tr');
        const index = getRowIndex($row);
        if (procedures[index] === undefined) return;

        if ($(this).hasClass('cell-phase')) {
            procedures[index].phase = $(this).val();
        } else {
            procedures[index].description = $(this).val();
        }
        rebuildHiddenInputs();
    });

    function getRowIndex($row) {
        return $('#procedures-tbody tr[data-index]').index($row[0]);
    }

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    // Regenerate hidden inputs from the updated array
    function rebuildHiddenInputs() {
        const container = $('#hidden-inputs-container');
        container.empty();
        procedures.forEach(function(proc, index) {
            container.append(`
                <input type="hidden" name="procedures[${index}][phase]" value="${escapeHtml(proc.phase)}">
                <input type="hidden" name="procedures[${index}][description]" value="${escapeHtml(proc.description)}">
            `);
        });
    }

    // Initialize drag & drop reordering
    if (typeof Sortable !== 'undefined') {
        new Sortable(document.getElementById('procedures-tbody'), {
            handle: '.drag-handle',
            animation: 150,
            ghostClass: 'sortable-ghost',
            onEnd: function() {
                const tbody = document.getElementById('procedures-tbody');
                const newOrder = [];
                tbody.querySelectorAll('tr[data-index]').forEach(function(row) {
                    const idx = parseInt(row.getAttribute('data-index'), 10);
                    newOrder.push(procedures[idx]);
                });
                procedures = newOrder;
                renderTable();
            }
        });
    }

    $(document).on('click', '.btn-remove', function() {
        const index = $('.btn-remove').index(this);
        procedures.splice(index, 1);
        renderTable();
    });

    $('#procedureForm').on('submit', function(e) {
        if (procedures.length === 0) {
            e.preventDefault();
            Swal.fire('Error', 'Minimal harus ada 1 step prosedur!', 'error');
        }
    });
});
</script>
@endpush