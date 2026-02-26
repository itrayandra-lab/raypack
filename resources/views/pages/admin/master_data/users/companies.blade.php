@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                {{ session('error') }}
            </div>
        @endif

        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-building"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i>
                    <strong>Info:</strong> Pilih company yang dapat diakses oleh user <strong>{{ $user->name }}</strong>. Tandai salah satu sebagai company utama.
                    @if($employeeCompanyId)
                    <br><small class="text-muted">Company dari data employee sudah otomatis ditambahkan sebagai primary.</small>
                    @endif
                </div>

                <form action="{{ route('users.companies.update', $user->id) }}" method="POST">
                    @csrf
                    
                    <div class="form-group">
                        <label>Pilih Company <span class="text-danger">*</span></label>
                        <div class="row">
                            @foreach($companies as $company)
                            <div class="col-md-6">
                                <div class="checkbox checkbox-primary">
                                    <input type="checkbox" 
                                           id="company_{{ $company->id }}"
                                           name="companies[]" 
                                           value="{{ $company->id }}"
                                           class="company-checkbox"
                                           {{ $userCompanies->contains($company->id) ? 'checked' : '' }}>
                                    <label for="company_{{ $company->id }}">
                                        <strong>{{ $company->nama }}</strong> ({{ $company->code }})
                                    </label>
                                </div>
                            </div>
                            @endforeach
                        </div>
                        @error('companies')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label>Company Utama <span class="text-danger">*</span></label>
                        <select name="primary_company" id="primary_company" class="form-control" required>
                            <option value="">-- Pilih Company Utama --</option>
                            @foreach($companies as $company)
                            <option value="{{ $company->id }}" 
                                    data-company-id="{{ $company->id }}"
                                    {{ $primaryCompany && $primaryCompany->id == $company->id ? 'selected' : '' }}
                                    {{ !$userCompanies->contains($company->id) ? 'disabled' : '' }}>
                                {{ $company->nama }} ({{ $company->code }})
                            </option>
                            @endforeach
                        </select>
                        @error('primary_company')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Simpan
                        </button>
                        <a href="{{ route('users.index') }}" class="btn btn-default">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    function updatePrimaryOptions() {
        const checkedCompanies = $('.company-checkbox:checked').map(function() {
            return $(this).val();
        }).get();

        $('#primary_company option').each(function() {
            const companyId = $(this).data('company-id');
            if (companyId && !checkedCompanies.includes(companyId.toString())) {
                $(this).prop('disabled', true);
            } else if (companyId) {
                $(this).prop('disabled', false);
            }
        });

        if (!checkedCompanies.includes($('#primary_company').val())) {
            $('#primary_company').val('');
        }
    }

    $('.company-checkbox').on('change', function() {
        updatePrimaryOptions();
    });

    updatePrimaryOptions();
});
</script>
@endpush
