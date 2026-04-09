@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view customer contacts')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-exclamation-triangle"></i> Akses Ditolak</h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-warning">
                    <h4><i class="fa fa-lock"></i> Anda tidak memiliki izin untuk mengakses halaman ini</h4>
                    <p>Silakan hubungi administrator untuk mendapatkan akses ke modul <strong>{{ $page }}</strong>.</p>
                    <hr>
                    <p class="mb-0">
                        <a href="{{ route('admin.dashboard') }}" class="btn btn-primary">
                            <i class="fa fa-home"></i> Kembali ke Dashboard
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
@else
<div class="row">
    <div class="col-md-12">
        <!-- Info Alert -->
        <div class="alert alert-info alert-dismissible" role="alert">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            <h4><i class="fa fa-info-circle"></i> {{ __('page.contact_page_header') }}</h4>
            <p>{{ __('page.contact_page_description') }}</p>
            <ul class="mb-0">
                <li><strong>Owner/Direktur</strong> - {{ __('page.contact_info_owner') }}</li>
                <li><strong>Marketing Manager</strong> - {{ __('page.contact_info_marketing') }}</li>
                <li><strong>Purchasing</strong> - {{ __('page.contact_info_purchasing') }}</li>
                <li><strong>Finance</strong> - {{ __('page.contact_info_finance') }}</li>
            </ul>
        </div>
        
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div class="panel-action">
                    @can('create customer contacts')
                    <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#createContactModal">
                        <i class="fa fa-plus"></i> <span>{{ __('page.btn_add') }}</span>
                    </button>
                    @endcan
                    @can('create customer contacts')
                    <div class="btn-group">
                        <button type="button" class="btn btn-info btn-sm dropdown-toggle" data-toggle="dropdown">
                            <i class="fa fa-download"></i> {{ __('page.btn_import') }} <span class="caret"></span>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a href="javascript:void(0)" id="download-template-btn"><i class="fa fa-file-excel-o"></i> {{ __('page.btn_download_template') }}</a></li>
                            <li><a href="javascript:void(0)" data-toggle="modal" data-target="#importModal"><i class="fa fa-upload"></i> {{ __('page.btn_import_excel') }}</a></li>
                        </ul>
                    </div>
                    @endcan
                </div>

                <table id="contacts-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>{{ __('page.th_no') }}</th>
                            <th>{{ __('page.contact_th_customer') }}</th>
                            <th>{{ __('page.contact_th_pic_name') }}</th>
                            <th>{{ __('page.contact_th_position') }}</th>
                            <th>{{ __('page.contact_th_phone') }}</th>
                            <th>Brand</th>
                            @canany(['edit customer contacts', 'delete customer contacts'])
                            <th>{{ __('page.th_action') }}</th>
                            @endcanany
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>
@endcannot

@can('create customer contacts')
<div class="modal fade" id="createContactModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="createContactModalLabel">{{ __('page.contact_title_add') }}</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="create-contact-form" action="{{ route('customer-contacts.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label>{{ __('page.contact_label_customer') }} <span class="text-danger">*</span></label>
                        <select name="customer_id" class="form-control select2-customer-create" required>
                            <option value="">{{ __('page.contact_placeholder_customer') }}</option>
                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}">{{ $customer->nama_customer }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('page.contact_label_salutation') }}</label>
                                <select name="salutation" class="form-control">
                                    <option value="">{{ __('page.contact_placeholder_salutation') }}</option>
                                    <option value="Bpk.">Bpk.</option>
                                    <option value="Ibu">Ibu</option>
                                    <option value="Kak">Kak</option>
                                    <option value="Mas">Mas</option>
                                    <option value="Mbak">Mbak</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('page.contact_label_pic_name') }} <span class="text-danger">*</span></label>
                                <input type="text" name="pic_name" class="form-control" placeholder="{{ __('page.contact_placeholder_pic_name') }}" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('page.contact_label_position') }} <span class="text-danger">*</span></label>
                                <input type="text" name="position" class="form-control" placeholder="{{ __('page.contact_placeholder_position') }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('page.contact_label_phone') }} <span class="text-danger">*</span></label>
                                <input type="text" name="phone" class="form-control" placeholder="{{ __('page.contact_placeholder_phone') }}" required>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Brand <small class="text-muted">(opsional)</small></label>
                        <select name="brand_ids[]" id="create_brand_ids" class="form-control select2-brands" multiple>
                            @foreach($brands as $brand)
                                <option value="{{ $brand->id }}">{{ $brand->brand_name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">{{ __('page.btn_cancel') }}</button>
                    <button type="submit" class="btn btn-primary" id="create-submit-btn">
                        <i class="fa fa-save"></i> {{ __('page.btn_save') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

@can('edit customer contacts')
<div class="modal fade" id="editContactModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="editContactModalLabel">{{ __('page.contact_title_edit') }}</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="edit-contact-form" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="form-group">
                        <label>{{ __('page.contact_label_customer') }} <span class="text-danger">*</span></label>
                        <select name="customer_id" id="edit_customer_id" class="form-control select2-customer-edit" required>
                            <option value="">{{ __('page.contact_placeholder_customer') }}</option>
                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}">{{ $customer->nama_customer }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('page.contact_label_salutation') }}</label>
                                <select name="salutation" id="edit_salutation" class="form-control">
                                    <option value="">{{ __('page.contact_placeholder_salutation') }}</option>
                                    <option value="Bpk.">Bpk.</option>
                                    <option value="Ibu">Ibu</option>
                                    <option value="Kak">Kak</option>
                                    <option value="Mas">Mas</option>
                                    <option value="Mbak">Mbak</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('page.contact_label_pic_name') }} <span class="text-danger">*</span></label>
                                <input type="text" name="pic_name" id="edit_pic_name" class="form-control" placeholder="{{ __('page.contact_placeholder_pic_name') }}" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('page.contact_label_position') }} <span class="text-danger">*</span></label>
                                <input type="text" name="position" id="edit_position" class="form-control" placeholder="{{ __('page.contact_placeholder_position') }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('page.contact_label_phone') }} <span class="text-danger">*</span></label>
                                <input type="text" name="phone" id="edit_phone" class="form-control" placeholder="{{ __('page.contact_placeholder_phone') }}" required>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Brand <small class="text-muted">(opsional)</small></label>
                        <select name="brand_ids[]" id="edit_brand_ids" class="form-control select2-brands-edit" multiple>
                            @foreach($brands as $brand)
                                <option value="{{ $brand->id }}">{{ $brand->brand_name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">{{ __('page.btn_cancel') }}</button>
                    <button type="submit" class="btn btn-primary" id="edit-submit-btn">
                        <i class="fa fa-save"></i> {{ __('page.btn_save') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

@can('create customer contacts')
<div class="modal fade" id="importModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Import Data PIC</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="import-form" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-info">
                        <h5><i class="fa fa-info-circle"></i> Petunjuk Import:</h5>
                        <ul id="import-instructions" class="mb-0">
                        </ul>
                    </div>
                    
                    <div class="form-group">
                        <label>Pilih File Excel <span class="text-danger">*</span></label>
                        <input type="file" name="import_file" id="import_file" class="form-control" accept=".xlsx,.xls" required>
                        <small class="text-muted">Format yang didukung: .xlsx, .xls (Maksimal 5MB)</small>
                    </div>
                    
                    <div class="form-group">
                        <button type="button" class="btn btn-warning btn-sm" id="download-template-modal-btn">
                            <i class="fa fa-download"></i> Download Template Excel
                        </button>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="import-submit-btn">
                        <i class="fa fa-upload"></i> Import Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan
@endsection

@push('styles')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css">
@endpush

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
<script>
$(document).ready(function() {

    // Init select2 untuk brand multi-select
    function initBrandSelect2(selector, placeholder) {
        $(selector).select2({ placeholder: placeholder, allowClear: true, width: '100%' });
    }
    initBrandSelect2('#create_brand_ids', 'Pilih Brand...');
    initBrandSelect2('#edit_brand_ids', 'Pilih Brand...');

    // Init select2 customer saat modal dibuka
    $('#createContactModal').on('shown.bs.modal', function() {
        $('.select2-customer-create').select2({
            placeholder: 'Cari Customer...',
            allowClear: true,
            width: '100%',
            dropdownParent: $('#createContactModal')
        });
        initBrandSelect2('#create_brand_ids', 'Pilih Brand...');
    });

    $('#editContactModal').on('shown.bs.modal', function() {
        $('.select2-customer-edit').select2({
            placeholder: 'Cari Customer...',
            allowClear: true,
            width: '100%',
            dropdownParent: $('#editContactModal')
        });
        initBrandSelect2('#edit_brand_ids', 'Pilih Brand...');
    });
    @can('view customer contacts')
    const table = $('#contacts-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('customer-contacts.index') }}",
            error: function(xhr, error, code) {
                console.log('Ajax error:', xhr.responseText);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Terjadi kesalahan saat memuat data: ' + xhr.status + ' ' + xhr.statusText
                });
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'customer_id', name: 'customer_id' },
            { data: 'full_name', name: 'full_name' },
            { data: 'position', name: 'position' },
            { data: 'phone', name: 'phone' },
            { data: 'brands_list', name: 'brands_list', orderable: false, searchable: false }
            @canany(['edit customer contacts', 'delete customer contacts'])
            ,{ data: 'action', name: 'action', orderable: false, searchable: false }
            @endcanany
        ],
        language: {
            search: "{{ __('page.dt_search') }}",
            lengthMenu: "{{ __('page.dt_show') }} _MENU_ {{ __('page.dt_entries') }}",
            info: "{{ __('page.dt_showing') }} _START_-_END_ {{ __('page.dt_of') }} _TOTAL_ {{ __('page.dt_entries_total') }}",
            infoEmpty: "{{ __('page.dt_showing') }} 0-0 {{ __('page.dt_of') }} 0 {{ __('page.dt_entries_total') }}",
            infoFiltered: "(filtered from _MAX_ total entries)",
            zeroRecords: "{{ __('page.dt_no_data') }}",
            emptyTable: "{{ __('page.dt_no_data') }}",
            paginate: {
                previous: "{{ __('page.dt_previous') }}",
                next: "{{ __('page.dt_next') }}"
            },
            processing: "{{ __('page.dt_processing') }}",
            loadingRecords: "{{ __('page.dt_loading') }}"
        }
    });
    @endcan

    @can('create customer contacts')
    $('#create-contact-form').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: this.action,
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                $('#createContactModal').modal('hide');
                $('#create-contact-form')[0].reset();
                table.ajax.reload();
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: response.message,
                    timer: 2000
                });
            },
            error: function(xhr) {
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    let errorMsg = '';
                    $.each(xhr.responseJSON.errors, function(key, error) {
                        errorMsg += error[0] + '<br>';
                    });
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        html: errorMsg
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Terjadi kesalahan sistem'
                    });
                }
            }
        });
    });
    @endcan

    @can('edit customer contacts')
    $('#edit-contact-form').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: this.action,
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                $('#editContactModal').modal('hide');
                table.ajax.reload();
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: response.message,
                    timer: 2000
                });
            },
            error: function(xhr) {
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    let errorMsg = '';
                    $.each(xhr.responseJSON.errors, function(key, error) {
                        errorMsg += error[0] + '<br>';
                    });
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        html: errorMsg
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Terjadi kesalahan sistem'
                    });
                }
            }
        });
    });

    $(document).on('click', '.edit-contact', function() {
        const id = $(this).data('id');
        const customer_id = $(this).data('customer_id');
        const salutation = $(this).data('salutation');
        const pic_name = $(this).data('pic_name');
        const position = $(this).data('position');
        const phone = $(this).data('phone');

        $('#edit_customer_id').val(customer_id);
        $('#edit_salutation').val(salutation);
        $('#edit_pic_name').val(pic_name);
        $('#edit_position').val(position);
        $('#edit_phone').val(phone);
        $('#edit-contact-form').attr('action', "{{ route('customer-contacts.index') }}/" + id);

        // Load selected brands
        $('#edit_brand_ids').val([]).trigger('change');
        $.get("{{ url('portal/customer-contacts') }}/" + id + "/brands", function(res) {
            if (res.success) {
                $('#edit_brand_ids').val(res.brand_ids.map(String)).trigger('change');
            }
        });

        $('#editContactModal').modal('show');
    });
    @endcan

    @can('delete customer contacts')
    $(document).on('click', '.delete-contact', function(e) {
        e.preventDefault();
        const form = $(this).closest('form');
        
        Swal.fire({
            title: 'Yakin ingin menghapus?',
            text: 'Data yang dihapus tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: form.attr('action'),
                    method: 'POST',
                    data: form.serialize(),
                    success: function(response) {
                        table.ajax.reload();
                        Swal.fire({
                            icon: 'success',
                            title: 'Terhapus!',
                            text: response.message,
                            timer: 2000
                        });
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Gagal menghapus data'
                        });
                    }
                });
            }
        });
    });
    @endcan

    @can('create customer contacts')
    function loadImportInstructions() {
        $.get('{{ route('customer-contacts.import.instructions') }}')
            .done(function(response) {
                const instructionsList = $('#import-instructions');
                instructionsList.empty();
                response.instructions.forEach(function(instruction) {
                    instructionsList.append('<li>' + instruction + '</li>');
                });
            });
    }

    $('#importModal').on('show.bs.modal', function() {
        loadImportInstructions();
    });

    $('#download-template-btn, #download-template-modal-btn').on('click', function() {
        window.location.href = '{{ route('customer-contacts.template.download') }}';
    });

    $('#import-form').on('submit', function(e) {
        e.preventDefault();
        const btn = $('#import-submit-btn').prop('disabled', true);
        const originalText = btn.html();
        btn.html('<i class="fa fa-spinner fa-spin"></i> Memproses...');
        
        const formData = new FormData(this);
        
        $.ajax({
            url: '{{ route('customer-contacts.import') }}',
            method: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            success: function(response) {
                $('#importModal').modal('hide');
                $('#import-form')[0].reset();
                table.ajax.reload();
                
                let message = response.message;
                if (response.data && response.data.errors && response.data.errors.length > 0) {
                    message += '<br><br><strong>Detail Error:</strong><ul>';
                    response.data.errors.forEach(function(error) {
                        message += '<li>Baris ' + error.row + ': ' + error.errors.join(', ') + '</li>';
                    });
                    message += '</ul>';
                }
                
                Swal.fire({
                    icon: response.data && response.data.error_count > 0 ? 'warning' : 'success',
                    title: 'Import Selesai',
                    html: message,
                    confirmButtonText: 'OK'
                });
            },
            error: function(xhr) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error Import',
                    text: xhr.responseJSON?.message || 'Terjadi kesalahan saat import'
                });
            },
            complete: function() {
                btn.prop('disabled', false).html(originalText);
            }
        });
    });
    @endcan
});
</script>
@endpush