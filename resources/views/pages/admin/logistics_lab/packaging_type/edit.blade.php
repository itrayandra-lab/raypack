@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-edit"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <form action="{{ route('packaging-types.update', $packagingType->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nama Kemasan <span class="text-danger">*</span></label>
                                <select name="package_name" id="package_name" class="form-control select2-tags" required>
                                    <option value="">-- Pilih atau Ketik Nama Kemasan --</option>
                                    @foreach($packagingMasters as $master)
                                        <option value="{{ $master->name }}" {{ old('package_name', $packagingType->package_name) == $master->name ? 'selected' : '' }}>
                                            {{ $master->name }}
                                        </option>
                                    @endforeach
                                    @if(old('package_name', $packagingType->package_name) && !$packagingMasters->contains('name', old('package_name', $packagingType->package_name)))
                                        <option value="{{ old('package_name', $packagingType->package_name) }}" selected>
                                            {{ old('package_name', $packagingType->package_name) }}
                                        </option>
                                    @endif
                                </select>
                                @error('package_name')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                                <small class="text-muted">Pilih dari daftar atau ketik nama baru lalu tekan Enter</small>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Tipe Kemasan <span class="text-danger">*</span></label>
                                <select name="type" class="form-control select2" required>
                                    <option value="">-- Pilih Tipe --</option>
                                    <option value="Primary" {{ old('type', $packagingType->type) == 'Primary' ? 'selected' : '' }}>Primary</option>
                                    <option value="Primary Master" {{ old('type', $packagingType->type) == 'Primary Master' ? 'selected' : '' }}>Primary Master</option>
                                    <option value="Secondary" {{ old('type', $packagingType->type) == 'Secondary' ? 'selected' : '' }}>Secondary</option>
                                    <option value="Secondary Master" {{ old('type', $packagingType->type) == 'Secondary Master' ? 'selected' : '' }}>Secondary Master</option>
                                    <option value="Tertiary" {{ old('type', $packagingType->type) == 'Tertiary' ? 'selected' : '' }}>Tertiary</option>
                                    <option value="Packaging Features" {{ old('type', $packagingType->type) == 'Packaging Features' ? 'selected' : '' }}>Packaging Features</option>
                                </select>
                                @error('type')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Material</label>
                                <select name="material_id" class="form-control select2" id="material_id">
                                    <option value="">-- Pilih Material/Kategori --</option>
                                    @foreach($materials as $material)
                                        <option value="{{ $material->id }}" {{ old('material_id', $packagingType->material_id) == $material->id ? 'selected' : '' }}>
                                            {{ $material->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted">
                                    <a href="#" id="manage-material-link" class="text-primary">
                                        <i class="fa fa-plus-circle"></i> Tambah Material Baru
                                    </a>
                                    <span class="mx-2">|</span>
                                    <a href="#" id="delete-material-link" class="text-danger">
                                        <i class="fa fa-trash"></i> Hapus Material
                                    </a>
                                </small>
                                @error('material_id')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Produk</label>
                                <select name="product_id" class="form-control select2">
                                    <option value="">-- Pilih Produk --</option>
                                    @foreach($products as $product)
                                        <option value="{{ $product->id }}" {{ old('product_id', $packagingType->product_id) == $product->id ? 'selected' : '' }}>
                                            {{ $product->brand ? $product->brand->brand_name . ' ' : '' }}{{ $product->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted">Otomatis dapat Brand melalui produk</small>
                                @error('product_id')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Item</label>
                                <input type="text" name="item" class="form-control" value="{{ old('item', $packagingType->item) }}" placeholder="Keterangan item tambahan (opsional)">
                                @error('item')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Netto</label>
                                <input type="number" step="0.01" name="netto" class="form-control" value="{{ old('netto', $packagingType->netto ? (floor($packagingType->netto) == $packagingType->netto ? (int)$packagingType->netto : $packagingType->netto) : '') }}" placeholder="Contoh: 30">
                                @error('netto')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Satuan</label>
                                <select name="uom_id" class="form-control select2">
                                    <option value="">-- Pilih Satuan --</option>
                                    @foreach($uoms as $uom)
                                        <option value="{{ $uom->id }}" {{ old('uom_id', $packagingType->uom_id) == $uom->id ? 'selected' : '' }}>
                                            {{ $uom->name }} ({{ $uom->symbol }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('uom_id')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Supplier</label>
                                <select name="supplier_id" class="form-control select2">
                                    <option value="">-- Pilih Supplier --</option>
                                    @foreach($suppliers as $supplier)
                                        <option value="{{ $supplier->id }}" {{ old('supplier_id', $packagingType->supplier_id) == $supplier->id ? 'selected' : '' }}>
                                            {{ $supplier->supplier_name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('supplier_id')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Gambar Kemasan</label>
                                <input type="file" name="image" class="form-control" accept="image/*">
                                @error('image')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                                @if ($packagingType->image)
                                    <div style="margin-top:8px">
                                        <img src="{{ Storage::url($packagingType->image) }}" style="max-height:100px;border:1px solid #ddd;border-radius:4px;padding:2px">
                                        <br>
                                        <small class="text-muted">Kosongkan jika tidak ingin ganti gambar</small>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Update
                        </button>
                        <a href="{{ route('packaging-types.index') }}" class="btn btn-default">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Material -->
<div class="modal fade" id="createMaterialModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Tambah Material/Kategori Baru</h4>
            </div>
            <form id="create-material-form">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label>Nama Material/Kategori <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="material_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Deskripsi</label>
                        <textarea name="description" id="material_description" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Hapus Material -->
<div class="modal fade" id="deleteMaterialModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Hapus Material/Kategori</h4>
            </div>
            <form id="delete-material-form">
                @csrf
                @method('DELETE')
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="fa fa-exclamation-triangle"></i> Pilih material yang ingin dihapus
                    </div>
                    <div class="form-group">
                        <label>Material/Kategori <span class="text-danger">*</span></label>
                        <select name="material_id" id="delete_material_id" class="form-control" required>
                            <option value="">-- Pilih Material --</option>
                            @foreach($materials as $material)
                                <option value="{{ $material->id }}">{{ $material->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fa fa-trash"></i> Hapus
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection


@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
.select2-container--default .select2-selection--single {
    height: 34px !important;
    border: 1px solid #ddd !important;
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 32px !important;
}
.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 32px !important;
}
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    // Initialize regular select2
    $('.select2').select2({
        placeholder: '-- Pilih --',
        allowClear: true
    });

    // Initialize select2 with tags for package_name
    $('.select2-tags').select2({
        tags: true,
        placeholder: '-- Pilih atau Ketik Nama Kemasan --',
        allowClear: true,
        createTag: function (params) {
            var term = $.trim(params.term);
            if (term === '') {
                return null;
            }
            return {
                id: term,
                text: term,
                newTag: true
            };
        }
    });

    // Open create material modal
    $('#manage-material-link').on('click', function(e) {
        e.preventDefault();
        $('#createMaterialModal').modal('show');
    });

    // Open delete material modal
    $('#delete-material-link').on('click', function(e) {
        e.preventDefault();
        $('#deleteMaterialModal').modal('show');
    });

    // Handle create material form
    $('#create-material-form').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: '{{ route("materials.store") }}',
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                $('#createMaterialModal').modal('hide');
                $('#create-material-form')[0].reset();
                
                // Add new option to select
                var newOption = new Option(response.data.name, response.data.id, true, true);
                $('#material_id').append(newOption).trigger('change');
                
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: response.message || 'Material berhasil ditambahkan',
                    timer: 2000
                });
            },
            error: function(xhr) {
                var errorMsg = 'Terjadi kesalahan';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                    errorMsg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                }
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    html: errorMsg
                });
            }
        });
    });

    // Handle delete material form
    $('#delete-material-form').on('submit', function(e) {
        e.preventDefault();
        
        var materialId = $('#delete_material_id').val();
        if (!materialId) {
            Swal.fire({
                icon: 'warning',
                title: 'Peringatan',
                text: 'Pilih material yang ingin dihapus'
            });
            return;
        }

        Swal.fire({
            title: 'Yakin ingin menghapus?',
            text: 'Data yang dihapus tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '{{ url("portal/materials") }}/' + materialId,
                    method: 'DELETE',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(response) {
                        $('#deleteMaterialModal').modal('hide');
                        $('#delete-material-form')[0].reset();
                        
                        // Remove option from both selects
                        $('#material_id option[value="' + materialId + '"]').remove();
                        $('#delete_material_id option[value="' + materialId + '"]').remove();
                        
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: 'Material berhasil dihapus',
                            timer: 2000
                        });
                    },
                    error: function(xhr) {
                        var errorMsg = 'Terjadi kesalahan';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMsg = xhr.responseJSON.message;
                        }
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: errorMsg
                        });
                    }
                });
            }
        });
    });
});
</script>
@endpush