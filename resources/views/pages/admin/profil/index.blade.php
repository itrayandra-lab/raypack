@extends('layouts.admin.app')
@section('title', $page)

@push('styles')
<style>
    .user-card {
        text-align: center;
    }
    .user-card .media-main {
        margin-bottom: 20px;
        text-align: center;
    }
    .user-card .media-main img {
        width: 120px;
        height: 120px;
        margin: 0 auto 15px;
        display: block;
        border: 3px solid #f0f0f0;
    }
    .user-card .media-main .info h4 {
        margin: 10px 0 5px;
        font-size: 20px;
        font-weight: 600;
    }
    .user-card .media-main .info p {
        margin: 0;
        font-size: 14px;
    }
    .user-card .info-text {
        font-size: 13px;
        line-height: 1.6;
        margin: 15px 0;
    }
    .user-card .social-links {
        padding: 0;
        margin: 15px 0 0;
    }
    .user-card .social-links li {
        display: inline-block;
        margin: 0 5px;
    }
    .user-card .social-links li a {
        display: inline-block;
        width: 36px;
        height: 36px;
        line-height: 36px;
        text-align: center;
        border-radius: 50%;
        background: #f5f5f5;
        color: #666;
        transition: all 0.3s;
    }
    .user-card .social-links li a:hover {
        background: #667eea;
        color: white;
    }
    .info-table {
        margin-top: 20px;
        text-align: left;
    }
    .info-table tr td {
        padding: 8px 0;
        border-bottom: 1px solid #f0f0f0;
        text-align: left;
    }
    .info-table tr:last-child td {
        border-bottom: none;
    }
    .info-table tr td:first-child {
        font-weight: 600;
        color: #495057;
        width: 40%;
        text-align: left;
    }
    .info-table tr td:last-child {
        color: #6c757d;
        text-align: left;
    }
</style>
@endpush

@section('content')
<div class="row">
    <div class="col-sm-4">
        <div class="panel">
            <div class="panel-body user-card">
                <div class="media-main">
                    <a href="javascript:void(0)" id="avatar-trigger" style="cursor: pointer; position: relative; display: inline-block;">
                        @if($user->employee && $user->employee->avatar)
                            <img class="thumb-lg img-circle" src="{{ getFile($user->employee->avatar) }}" alt="{{ $user->name }}" id="current-avatar">
                        @else
                            <img class="thumb-lg img-circle" src="{{ asset('dist/images/users/avatar-1.jpg') }}" alt="{{ $user->name }}" id="current-avatar">
                        @endif
                        <div style="position: absolute; bottom: 0; right: 0; background: #667eea; width: 35px; height: 35px; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 3px solid white;">
                            <i class="fa fa-camera" style="color: white; font-size: 14px;"></i>
                        </div>
                    </a>
                    <div class="info">
                        <h4>{{ $user->name }}</h4>
                        <p class="text-muted">
                            @if($user->roles->isNotEmpty())
                                {{ $user->roles->first()->name }}
                            @else
                                User
                            @endif
                        </p>
                    </div>
                </div>
                <div class="clearfix"></div>
                <p class="text-muted info-text">
                    @if($user->employee && $user->employee->division)
                        {{ __('profile.joined_as', [
                            'division' => $user->employee->division->division_name,
                            'company' => $user->employee->company ? $user->employee->company->nama : '',
                            'date' => $user->employee->join_date ? $user->employee->join_date->translatedFormat('F Y') : ''
                        ]) }}
                    @else
                        {{ __('profile.system_user') }}
                    @endif
                </p>
                <hr>
                <ul class="social-links list-inline m-b-0">
                    @if($user->employee && $user->employee->phone)
                        <li>
                            <a title="" data-placement="top" data-toggle="tooltip" class="tooltips" href="tel:{{ $user->employee->phone }}" data-original-title="{{ $user->employee->phone }}">
                                <i class="fa fa-phone"></i>
                            </a>
                        </li>
                    @endif
                    <li>
                        <a title="" data-placement="top" data-toggle="tooltip" class="tooltips" href="mailto:{{ $user->email }}" data-original-title="{{ $user->email }}">
                            <i class="fa fa-envelope-o"></i>
                        </a>
                    </li>
                    @if($user->employee && $user->employee->email && $user->employee->email != $user->email)
                        <li>
                            <a title="" data-placement="top" data-toggle="tooltip" class="tooltips" href="mailto:{{ $user->employee->email }}" data-original-title="{{ $user->employee->email }}">
                                <i class="fa fa-envelope"></i>
                            </a>
                        </li>
                    @endif
                    <li>
                        <a title="" data-placement="top" data-toggle="tooltip" class="tooltips" href="#" data-original-title="Status: {{ $user->is_active ? 'Aktif' : 'Tidak Aktif' }}">
                            <i class="fa fa-{{ $user->is_active ? 'check-circle' : 'times-circle' }}"></i>
                        </a>
                    </li>
                    <li>
                        <a id="signature-trigger" title="" data-placement="top" data-toggle="tooltip" class="tooltips" href="javascript:void(0)" data-original-title="{{ __('profile.change_signature') }}" style="cursor: pointer;">
                            <i class="fa fa-pencil"></i>
                        </a>
                    </li>
                </ul>

                @if($user->employee)
                <table class="table info-table">
                    <tbody>
                        <tr>
                            <td>{{ __('profile.employee_id') }}</td>
                            <td>{{ $user->employee->employee_id }}</td>
                        </tr>
                        @if($user->employee->salutation)
                        <tr>
                            <td>{{ __('profile.salutation') }}</td>
                            <td>{{ $user->employee->salutation }}.</td>
                        </tr>
                        @endif
                        @if($user->employee->division)
                        <tr>
                            <td>{{ __('profile.division') }}</td>
                            <td><span class="label label-primary">{{ $user->employee->division->division_name }}</span></td>
                        </tr>
                        @endif
                        @if($user->employee->company)
                        <tr>
                            <td>{{ __('profile.company') }}</td>
                            <td>{{ $user->employee->company->nama }}</td>
                        </tr>
                        @endif
                        @if($user->employee->join_date)
                        <tr>
                            <td>{{ __('profile.join_date') }}</td>
                            <td>{{ $user->employee->join_date->translatedFormat('d F Y') }}</td>
                        </tr>
                        @endif
                        <tr>
                            <td>{{ __('profile.status') }}</td>
                            <td>
                                @if($user->is_active)
                                    <span class="label label-success">{{ __('profile.active') }}</span>
                                @else
                                    <span class="label label-danger">{{ __('profile.inactive') }}</span>
                                @endif
                            </td>
                        </tr>
                        @if($user->employee && $user->employee->signature)
                        <tr>
                            <td>{{ __('profile.signature') }}</td>
                            <td>
                                <a href="{{ getFile($user->employee->signature) }}" target="_blank">
                                    <img src="{{ getFile($user->employee->signature) }}" alt="{{ __('profile.signature') }}" style="max-height: 50px; cursor: pointer;">
                                </a>
                            </td>
                        </tr>
                        @endif
                    </tbody>
                </table>
                @endif
            </div>
        </div>
    </div>

    <div class="col-sm-8">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-edit"></i> {{ __('profile.update_info') }}</h3>
            </div>

            <div class="panel-body">
                <form action="{{ route('users.profilUpdate') }}" method="POST" id="profile-form">
                    @csrf
                    @method('PUT')

                    <div class="row">
                        <div class="col-sm-12">
                            <div class="form-group">
                                <label>{{ __('profile.full_name') }} <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" required
                                       placeholder="{{ __('profile.full_name') }}"
                                       value="{{ old('name', $user->name) }}">
                                @error('name')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-sm-12">
                            <div class="form-group">
                                <label>{{ __('profile.email') }} <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="form-control" required
                                       placeholder="{{ __('profile.email') }}"
                                       value="{{ old('email', $user->email) }}">
                                @error('email')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        @if($user->employee)
                        <div class="col-sm-12">
                            <div class="form-group">
                                <label>{{ __('profile.phone_number') }}</label>
                                <input type="text" name="phone" class="form-control"
                                       placeholder="{{ __('profile.phone_number') }}"
                                       value="{{ old('phone', $user->employee->phone) }}">
                                @error('phone')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                        @endif

                        <div class="col-sm-12">
                            <hr>
                            <h4 class="m-t-0"><i class="fa fa-lock"></i> {{ __('profile.change_password') }}</h4>
                            <p class="text-muted">{{ __('profile.password_note') }}</p>
                        </div>

                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>{{ __('profile.new_password') }}</label>
                                <input type="password" name="password" id="password" class="form-control"
                                       placeholder="{{ __('profile.new_password') }}">
                                @error('password')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>{{ __('profile.confirm_password') }}</label>
                                <input type="password" name="password_confirmation" class="form-control"
                                       data-parsley-equalto="#password"
                                       placeholder="{{ __('profile.confirm_password') }}">
                            </div>
                        </div>

                        <div class="col-sm-12">
                            <hr>
                            <div class="text-right">
                                <button type="submit" class="btn btn-primary waves-effect waves-light">
                                    <i class="fa fa-save"></i> {{ __('profile.save_changes') }}
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Upload Avatar -->
<div class="modal fade" id="avatarModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title"><i class="fa fa-camera"></i> {{ __('profile.change_photo') }}</h4>
            </div>
            <form id="avatar-form" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="text-center" style="margin-bottom: 20px;">
                        @if($user->employee && $user->employee->avatar)
                            <img id="avatar-preview" src="{{ getFile($user->employee->avatar) }}" alt="{{ __('profile.preview') }}" class="img-circle" style="width: 150px; height: 150px; border: 3px solid #f0f0f0;">
                        @else
                            <img id="avatar-preview" src="{{ asset('dist/images/users/avatar-1.jpg') }}" alt="{{ __('profile.preview') }}" class="img-circle" style="width: 150px; height: 150px; border: 3px solid #f0f0f0;">
                        @endif
                    </div>
                    <div class="form-group">
                        <label>{{ __('profile.select_photo') }} <span class="text-danger">*</span></label>
                        <input type="file" name="avatar" id="avatar-input" class="form-control" accept="image/*" required>
                        <small class="text-muted">{{ __('profile.photo_format') }}</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">{{ __('profile.cancel') }}</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-upload"></i> {{ __('profile.upload') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- Modal Upload Signature -->
<div class="modal fade" id="signatureModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title"><i class="fa fa-pencil"></i> {{ __('profile.change_signature') }}</h4>
            </div>
            <form id="signature-form" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="text-center" style="margin-bottom: 20px;">
                        @if($user->employee && $user->employee->signature)
                            <img id="signature-preview" src="{{ getFile($user->employee->signature) }}" alt="{{ __('profile.signature') }}" style="max-height: 150px; border: 1px solid #f0f0f0; padding: 10px;">
                        @else
                            <div id="signature-preview-container" style="max-height: 150px; border: 1px dashed #ddd; padding: 20px; text-align: center; color: #aaa;">
                                <i class="fa fa-pencil" style="font-size: 48px;"></i>
                                <p class="m-t-10">{{ __('profile.no_signature') }}</p>
                            </div>
                        @endif
                    </div>
                    <div class="form-group">
                        <label>{{ __('profile.select_signature') }} <span class="text-danger">*</span></label>
                        <input type="file" name="signature" id="signature-input" class="form-control" accept="image/*" required>
                        <small class="text-muted">{{ __('profile.signature_format') }}</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">{{ __('profile.cancel') }}</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-upload"></i> {{ __('profile.upload') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        // Initialize tooltips
        $('.tooltips').tooltip();

        // Open modal when click avatar
        $('#avatar-trigger').on('click', function() {
            $('#avatarModal').modal('show');
        });

        // Avatar preview on file select
        $('#avatar-input').on('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    $('#avatar-preview').attr('src', e.target.result);
                }
                reader.readAsDataURL(file);
            }
        });

        // Avatar form submit
        $('#avatar-form').on('submit', function(e) {
            e.preventDefault();
            
            const form = $(this);
            const formData = new FormData(this);
            formData.append('_method', 'PUT');
            formData.append('_token', '{{ csrf_token() }}');
            
            $.ajax({
                url: '{{ route("users.avatar.update") }}',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                beforeSend: function() {
                    form.find('button[type="submit"]').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Uploading...');
                },
                success: function(response) {
                    console.log('Upload success:', response);
                    $('#avatarModal').modal('hide');
                    Swal.fire({
                        icon: 'success',
                        title: '{{ __("profile.photo_updated") }}',
                        text: '{{ __("profile.photo_updated") }}',
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.reload();
                    });
                },
                error: function(xhr) {
                    let errorMsg = '{{ __("profile.upload_failed") }}';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMsg = xhr.responseJSON.message;
                    } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                        const errors = Object.values(xhr.responseJSON.errors).flat();
                        errorMsg = errors.join('<br>');
                    }
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        html: errorMsg
                    });
                },
                complete: function() {
                    form.find('button[type="submit"]').prop('disabled', false).html('<i class="fa fa-upload"></i> Upload');
                }
            });
        });

        // Reset modal when closed
        $('#avatarModal').on('hidden.bs.modal', function() {
            $('#avatar-form')[0].reset();
            $('#avatar-preview').attr('src', $('#current-avatar').attr('src'));
        });

        // Open signature modal
        $('#signature-trigger').on('click', function() {
            $('#signatureModal').modal('show');
        });

        // Signature preview on file select
        $('#signature-input').on('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const container = $('#signature-preview-container');
                    if (container.length) {
                        container.html('<img id="signature-preview" src="' + e.target.result + '" alt="{{ __("profile.signature") }}" style="max-height: 150px; border: 1px solid #f0f0f0; padding: 10px;">');
                    } else {
                        $('#signature-preview').attr('src', e.target.result);
                    }
                }
                reader.readAsDataURL(file);
            }
        });

        // Signature form submit
        $('#signature-form').on('submit', function(e) {
            e.preventDefault();

            const form = $(this);
            const formData = new FormData(this);
            formData.append('_method', 'PUT');
            formData.append('_token', '{{ csrf_token() }}');

            $.ajax({
                url: '{{ route("users.signature.update") }}',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                beforeSend: function() {
                    form.find('button[type="submit"]').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Uploading...');
                },
                success: function(response) {
                    $('#signatureModal').modal('hide');
                    Swal.fire({
                        icon: 'success',
                        title: '{{ __("profile.signature_updated") }}',
                        text: '{{ __("profile.signature_updated") }}',
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.reload();
                    });
                },
                error: function(xhr) {
                    let errorMsg = '{{ __("profile.signature_upload_failed") }}';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMsg = xhr.responseJSON.message;
                    } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                        const errors = Object.values(xhr.responseJSON.errors).flat();
                        errorMsg = errors.join('<br>');
                    }
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        html: errorMsg
                    });
                },
                complete: function() {
                    form.find('button[type="submit"]').prop('disabled', false).html('<i class="fa fa-upload"></i> {{ __("profile.upload") }}');
                }
            });
        });

        // Reset signature modal when closed
        $('#signatureModal').on('hidden.bs.modal', function() {
            $('#signature-form')[0].reset();
            @if($user->employee && $user->employee->signature)
                $('#signature-preview').attr('src', '{{ getFile($user->employee->signature) }}');
            @else
                const container = $('#signature-preview-container');
                if (!container.length) {
                    $('#signature-preview').replaceWith(
                        '<div id="signature-preview-container" style="max-height: 150px; border: 1px dashed #ddd; padding: 20px; text-align: center; color: #aaa;">' +
                        '<i class="fa fa-pencil" style="font-size: 48px;"></i>' +
                        '<p class="m-t-10">{{ __("profile.no_signature") }}</p>' +
                        '</div>'
                    );
                }
            @endif
        });

        // Profile form submit
        $('#profile-form').on('submit', function(e) {
            e.preventDefault();
            
            const form = $(this);
            const formData = form.serialize();
            
            $.ajax({
                url: form.attr('action'),
                type: 'POST',
                data: formData,
                success: function(response) {
                    Swal.fire({
                        icon: 'success',
                        title: '{{ __("profile.profile_updated") }}',
                        text: '{{ __("profile.profile_updated") }}',
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        location.reload();
                    });
                },
                error: function(xhr) {
                    let errorMsg = '{{ __("profile.update_failed") }}';
                    if (xhr.responseJSON && xhr.responseJSON.errors) {
                        const errors = Object.values(xhr.responseJSON.errors).flat();
                        errorMsg = errors.join('<br>');
                    }
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        html: errorMsg
                    });
                }
            });
        });
    });
</script>
@endpush
