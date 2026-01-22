@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }} - {{ $ingredient->name }}</h3>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr>
                                <th width="30%">Nama Bahan</th>
                                <td>{{ $ingredient->name }}</td>
                            </tr>
                            <tr>
                                <th>CAS Number</th>
                                <td>{{ $ingredient->cas_number ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th>Usage Percentage</th>
                                <td>
                                    @if($ingredient->usage_percentage)
                                        <span class="badge badge-info">{{ $ingredient->usage_percentage }}</span>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Dosage Form</th>
                                <td>{{ $ingredient->dosage_form ?: '-' }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr>
                                <th width="30%">Fungsi</th>
                                <td>
                                    @if($ingredient->functions->count() > 0)
                                        @foreach($ingredient->functions as $function)
                                            <span class="badge badge-success">{{ $function->function_name }}</span>
                                        @endforeach
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>CIR File</th>
                                <td>
                                    @if($ingredient->cir_file_path)
                                        <a href="{{ Storage::url($ingredient->cir_file_path) }}" target="_blank" class="btn btn-info btn-sm">
                                            <i class="fa fa-download"></i> Download
                                        </a>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Dibuat</th>
                                <td>{{ $ingredient->created_at->format('d/m/Y H:i') }}</td>
                            </tr>
                            <tr>
                                <th>Diperbarui</th>
                                <td>{{ $ingredient->updated_at->format('d/m/Y H:i') }}</td>
                            </tr>
                        </table>
                    </div>
                </div>

                @if($ingredient->security_statement)
                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label>Security Statement:</label>
                            <div class="well">{{ $ingredient->security_statement }}</div>
                        </div>
                    </div>
                </div>
                @endif

                <div class="row">
                    <div class="col-md-12">
                        <div class="panel panel-default" id="inci-names">
                            <div class="panel-heading">
                                <h4 class="panel-title">INCI Names</h4>
                            </div>
                            <div class="panel-body">
                                <div class="row">
                                    <div class="col-md-8">
                                        <select id="inci-select" class="form-control">
                                            <option value="">Pilih INCI name...</option>
                                            @foreach($availableInciMaps as $inciMap)
                                                <option value="{{ $inciMap->id }}">
                                                    {{ $inciMap->inci_name }} 
                                                    @if($inciMap->percentage_breakdown) - {{ $inciMap->percentage_breakdown }}% @endif
                                                    @if($inciMap->ingredientFunction) - {{ $inciMap->ingredientFunction->function_name }} @endif
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <button type="button" id="link-inci-btn" class="btn btn-success">
                                            <i class="fa fa-link"></i> Hubungkan INCI
                                        </button>
                                    </div>
                                </div>
                                <br>
                                
                                @if($ingredient->inciMaps->count() > 0)
                                    <div class="table-responsive mt-3">
                                        <table class="table table-bordered table-striped">
                                            <thead>
                                                <tr>
                                                    <th>INCI Name</th>
                                                    <th>Breakdown</th>
                                                    <th>Fungsi</th>
                                                    <th>Supplier</th>
                                                    <th width="80">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody id="inci-tbody">
                                                @foreach($ingredient->inciMaps as $inciMap)
                                                <tr id="inci-row-{{ $inciMap->id }}">
                                                    <td>
                                                        <a href="{{ route('ingredient-inci-map.show', $inciMap->id) }}#inci-details" class="text-primary" title="Lihat detail INCI">
                                                            {{ $inciMap->inci_name }} <i class="fa fa-external-link"></i>
                                                        </a>
                                                    </td>
                                                    <td>{{ $inciMap->percentage_breakdown ? $inciMap->percentage_breakdown.'%' : '-' }}</td>
                                                    <td>{{ $inciMap->ingredientFunction ? $inciMap->ingredientFunction->function_name : '-' }}</td>
                                                    <td>{{ $inciMap->supplier ? $inciMap->supplier->getFullNameAttribute() : '-' }}</td>
                                                    <td>
                                                        <button type="button" class="btn btn-danger btn-xs unlink-inci" data-id="{{ $inciMap->id }}" data-inci-name="{{ $inciMap->inci_name }}">
                                                            <i class="fa fa-unlink"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <div class="alert alert-info mt-3" id="no-inci-message">
                                        <i class="fa fa-info-circle"></i> Belum ada INCI name yang dihubungkan
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <a href="{{ route('ingredient-master.edit', $ingredient->id) }}" class="btn btn-warning">
                                <i class="fa fa-edit"></i> Edit
                            </a>
                            <a href="{{ route('ingredient-master.index') }}" class="btn btn-default">
                                <i class="fa fa-arrow-left"></i> Kembali
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<style>
.select2-container--default .select2-selection--single {
    border: 1px solid #ddd !important;
    border-radius: 4px !important;
    height: 34px !important;
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 32px !important;
    padding-left: 12px !important;
}
.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 32px !important;
}
.select2-container--default.select2-container--focus .select2-selection--single {
    border-color: #66afe9 !important;
    box-shadow: inset 0 1px 1px rgba(0,0,0,.075), 0 0 8px rgba(102, 175, 233, .6) !important;
}
</style>

<script>
$(document).ready(function() {
    let ingredientId = {{ $ingredient->id }};
    
    // Initialize Select2
    $('#inci-select').select2({
        placeholder: 'Pilih INCI name...',
        allowClear: true,
        width: '100%'
    });
    
    // Auto scroll to INCI Names section if hash is present
    if (window.location.hash === '#inci-names') {
        setTimeout(function() {
            $('html, body').animate({
                scrollTop: $('#inci-names').offset().top - 100
            }, 800);
        }, 100);
    }
    
    $('#link-inci-btn').on('click', function() {
        const selectedOption = $('#inci-select option:selected');
        
        if (!selectedOption.val()) {
            Swal.fire({
                icon: 'warning',
                title: 'Peringatan',
                text: 'Pilih INCI name terlebih dahulu'
            });
            return;
        }
        
        const inciMapId = selectedOption.val();
        const inciText = selectedOption.text();
        
        linkInciMap(inciMapId, inciText);
        
        selectedOption.remove();
        $('#inci-select').val('').trigger('change');
    });
    
    function linkInciMap(inciMapId, inciText) {
        $.ajax({
            url: "{{ route('ingredient-master.link-inci') }}",
            method: 'POST',
            data: {
                ingredient_master_id: ingredientId,
                inci_map_id: inciMapId,
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                const inciMap = response.inci_map;
                const row = '<tr id="inci-row-' + inciMap.id + '">' +
                    '<td>' +
                        '<a href="{{ route('ingredient-inci-map.show', '') }}/' + inciMap.id + '#inci-details" class="text-primary" title="Lihat detail INCI">' +
                            inciMap.inci_name + ' <i class="fa fa-external-link"></i>' +
                        '</a>' +
                    '</td>' +
                    '<td>' + (inciMap.percentage_breakdown ? inciMap.percentage_breakdown + '%' : '-') + '</td>' +
                    '<td>' + inciMap.function_name + '</td>' +
                    '<td>' + inciMap.supplier_name + '</td>' +
                    '<td>' +
                        '<button type="button" class="btn btn-danger btn-xs unlink-inci" data-id="' + inciMap.id + '" data-inci-text="' + inciText + '">' +
                            '<i class="fa fa-unlink"></i>' +
                        '</button>' +
                    '</td>' +
                '</tr>';
                
                if ($('#inci-tbody').length === 0) {
                    const tableHtml = '<div class="table-responsive mt-3">' +
                        '<table class="table table-bordered table-striped">' +
                            '<thead>' +
                                '<tr>' +
                                    '<th>INCI Name</th>' +
                                    '<th>Breakdown</th>' +
                                    '<th>Fungsi</th>' +
                                    '<th>Supplier</th>' +
                                    '<th width="80">Aksi</th>' +
                                '</tr>' +
                            '</thead>' +
                            '<tbody id="inci-tbody">' +
                            '</tbody>' +
                        '</table>' +
                    '</div>';
                    $('#no-inci-message').replaceWith(tableHtml);
                }
                
                $('#inci-tbody').append(row);
                
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: response.message,
                    timer: 1500,
                    showConfirmButton: false
                });
            },
            error: function(xhr) {
                var message = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Terjadi kesalahan';
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: message
                });
            }
        });
    }
    
    $(document).on('click', '.unlink-inci', function() {
        const inciMapId = $(this).data('id');
        const inciText = $(this).data('inci-text');
        
        Swal.fire({
            title: 'Konfirmasi',
            text: 'Putus hubungan INCI name ini?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Putus',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                unlinkInciMap(inciMapId, inciText);
            }
        });
    });
    
    function unlinkInciMap(inciMapId, inciText) {
        $.ajax({
            url: "{{ route('ingredient-master.unlink-inci', ['ingredientId' => $ingredient->id, 'inciMapId' => '__INCI_MAP_ID__']) }}".replace('__INCI_MAP_ID__', inciMapId),
            method: 'DELETE',
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                $('#inci-row-' + inciMapId).remove();
                
                const option = '<option value="' + inciMapId + '">' + inciText + '</option>';
                $('#inci-select').append(option).trigger('change');
                
                if ($('#inci-tbody tr').length === 0) {
                    $('.table-responsive').replaceWith('<div class="alert alert-info mt-3" id="no-inci-message"><i class="fa fa-info-circle"></i> Belum ada INCI name yang dihubungkan</div>');
                }
                
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: response.message,
                    timer: 1500,
                    showConfirmButton: false
                });
            },
            error: function(xhr) {
                var message = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Terjadi kesalahan';
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: message
                });
            }
        });
    }
});
</script>
@endpush