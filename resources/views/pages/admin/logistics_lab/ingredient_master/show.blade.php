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
                        <div class="panel panel-success">
                            <div class="panel-heading">
                                <h4 class="panel-title">
                                    <i class="fa fa-plus-circle"></i> Tambah INCI Name Baru
                                </h4>
                            </div>
                            <div class="panel-body">
                                <form id="create-inci-form">
                                    @csrf
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>INCI Name <span class="text-danger">*</span></label>
                                                <input type="text" name="inci_name" class="form-control" placeholder="Contoh: BUTYLENE GLYCOL" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Percentage Breakdown <span class="text-danger">*</span></label>
                                                <input type="number" name="percentage_breakdown" class="form-control" placeholder="0-100" min="0" max="100" step="0.01" required>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Supplier <span class="text-danger">*</span></label>
                                                <select name="supplier_id" class="form-control select2" required>
                                                    <option value="">Pilih Supplier</option>
                                                    @foreach($suppliers as $supplier)
                                                        <option value="{{ $supplier->id }}">{{ $supplier->full_name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Function <span class="text-danger">*</span></label>
                                                <select name="function_id" class="form-control select2" required>
                                                    <option value="">Pilih Function</option>
                                                    @foreach($functions as $function)
                                                        <option value="{{ $function->id }}">{{ $function->function_name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-12">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fa fa-save"></i> Simpan INCI Name
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12">
                        <div class="panel panel-default" id="inci-names">
                            <div class="panel-heading">
                                <h4 class="panel-title">
                                    <i class="fa fa-list"></i> Daftar INCI Names
                                </h4>
                            </div>
                            <div class="panel-body">
                                @if($ingredient->inciMaps->count() > 0)
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-striped" id="inci-table">
                                            <thead>
                                                <tr>
                                                    <th width="5%">No</th>
                                                    <th width="30%">INCI Name</th>
                                                    <th width="15%">Breakdown</th>
                                                    <th width="20%">Supplier</th>
                                                    <th width="20%">Fungsi</th>
                                                    <th width="10%">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($ingredient->inciMaps as $index => $inciMap)
                                                <tr id="inci-row-{{ $inciMap->id }}">
                                                    <td class="text-center">{{ $index + 1 }}</td>
                                                    <td>
                                                        <a href="{{ route('ingredient-inci-map.show', $inciMap->id) }}" class="text-primary" title="Lihat detail">
                                                            <strong>{{ $inciMap->inci_name }}</strong> <i class="fa fa-external-link"></i>
                                                        </a>
                                                    </td>
                                                    <td>
                                                        <span class="badge badge-info">{{ $inciMap->percentage_breakdown }}%</span>
                                                    </td>
                                                    <td>{{ $inciMap->supplier ? $inciMap->supplier->full_name : '-' }}</td>
                                                    <td>{{ $inciMap->ingredientFunction ? $inciMap->ingredientFunction->function_name : '-' }}</td>
                                                    <td class="text-center">
                                                        <button type="button" class="btn btn-danger btn-xs delete-inci" data-id="{{ $inciMap->id }}" data-name="{{ $inciMap->inci_name }}">
                                                            <i class="fa fa-trash"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <div class="alert alert-info" id="no-inci-alert">
                                        <i class="fa fa-info-circle"></i> Belum ada INCI name yang terdaftar untuk ingredient ini.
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

<script>
$(document).ready(function() {
    $('.select2').select2({
        width: '100%'
    });

    $('#create-inci-form').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: "{{ route('ingredient-master.create-inci', $ingredient->id) }}",
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: response.message,
                    timer: 2000,
                    showConfirmButton: false
                });
                
                $('#create-inci-form')[0].reset();
                $('.select2').val(null).trigger('change');
                
                if ($('#no-inci-alert').length) {
                    $('#no-inci-alert').parent().html(
                        '<div class="table-responsive">' +
                            '<table class="table table-bordered table-striped" id="inci-table">' +
                                '<thead>' +
                                    '<tr>' +
                                        '<th width="5%">No</th>' +
                                        '<th width="30%">INCI Name</th>' +
                                        '<th width="15%">Breakdown</th>' +
                                        '<th width="20%">Supplier</th>' +
                                        '<th width="20%">Fungsi</th>' +
                                        '<th width="10%">Aksi</th>' +
                                    '</tr>' +
                                '</thead>' +
                                '<tbody></tbody>' +
                            '</table>' +
                        '</div>'
                    );
                }
                
                const inciMap = response.inci_map;
                const rowCount = $('#inci-table tbody tr').length + 1;
                const newRow = '<tr id="inci-row-' + inciMap.id + '">' +
                    '<td class="text-center">' + rowCount + '</td>' +
                    '<td>' +
                        '<a href="{{ route("ingredient-inci-map.show", "") }}/' + inciMap.id + '" class="text-primary" title="Lihat detail">' +
                            '<strong>' + inciMap.inci_name + '</strong> <i class="fa fa-external-link"></i>' +
                        '</a>' +
                    '</td>' +
                    '<td><span class="badge badge-info">' + inciMap.percentage_breakdown + '%</span></td>' +
                    '<td>' + inciMap.supplier_name + '</td>' +
                    '<td>' + inciMap.function_name + '</td>' +
                    '<td class="text-center">' +
                        '<button type="button" class="btn btn-danger btn-xs delete-inci" data-id="' + inciMap.id + '" data-name="' + inciMap.inci_name + '">' +
                            '<i class="fa fa-trash"></i>' +
                        '</button>' +
                    '</td>' +
                '</tr>';
                
                $('#inci-table tbody').append(newRow);
                updateRowNumbers();
            },
            error: function(xhr) {
                let errorMessage = 'Terjadi kesalahan';
                
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    const errors = xhr.responseJSON.errors;
                    errorMessage = Object.values(errors).flat().join('<br>');
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                }
                
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    html: errorMessage
                });
            }
        });
    });

    $(document).on('click', '.delete-inci', function() {
        const inciId = $(this).data('id');
        const inciName = $(this).data('name');
        
        Swal.fire({
            title: 'Konfirmasi Hapus',
            text: 'Hapus INCI "' + inciName + '"?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ route('ingredient-inci-map.destroy', '') }}/" + inciId,
                    method: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        $('#inci-row-' + inciId).remove();
                        updateRowNumbers();
                        
                        if ($('#inci-table tbody tr').length === 0) {
                            $('#inci-table').parent().html(
                                '<div class="alert alert-info" id="no-inci-alert">' +
                                    '<i class="fa fa-info-circle"></i> Belum ada INCI name yang terdaftar untuk ingredient ini.' +
                                '</div>'
                            );
                        }
                        
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: 'INCI berhasil dihapus',
                            timer: 1500,
                            showConfirmButton: false
                        });
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: xhr.responseJSON?.message || 'Terjadi kesalahan'
                        });
                    }
                });
            }
        });
    });

    function updateRowNumbers() {
        $('#inci-table tbody tr').each(function(index) {
            $(this).find('td:first').text(index + 1);
        });
    }
});
</script>
@endpush
