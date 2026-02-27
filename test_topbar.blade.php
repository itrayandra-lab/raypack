<!DOCTYPE html>
<html>
<head>
    <title>Test Topbar Company</title>
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
</head>
<body>
    <div style="padding: 20px;">
        <h3>Debug Info</h3>
        @php
            $user = auth()->user();
            $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);
            
            if ($isExcludedRole) {
                $userCompanies = \App\Models\Company::all();
            } else {
                $userCompanies = $user->companies()->get();
                
                if ($userCompanies->isEmpty() && $user->employee && $user->employee->company) {
                    $userCompanies = collect([$user->employee->company]);
                }
            }
            
            $activeCompanyId = session('active_company_id');
            
            if (!$activeCompanyId && $userCompanies->isNotEmpty()) {
                if ($isExcludedRole) {
                    $activeCompanyId = 'all';
                } else {
                    $primaryCompany = $userCompanies->where('pivot.is_primary', true)->first();
                    $activeCompanyId = $primaryCompany ? $primaryCompany->id : $userCompanies->first()->id;
                }
                session(['active_company_id' => $activeCompanyId]);
            }
            
            if ($activeCompanyId === 'all') {
                $activeCompanyName = 'All Company';
            } else {
                $activeCompany = $userCompanies->firstWhere('id', $activeCompanyId);
                $activeCompanyName = $activeCompany ? $activeCompany->nama : 'Pilih Company';
            }
            
            $hasMultipleCompanies = $isExcludedRole || $userCompanies->count() > 1;
        @endphp
        
        <div class="alert alert-info">
            <strong>User:</strong> {{ $user->name }} ({{ $user->email }})<br>
            <strong>Is Excluded Role:</strong> {{ $isExcludedRole ? 'YES' : 'NO' }}<br>
            <strong>User Companies Count:</strong> {{ $userCompanies->count() }}<br>
            <strong>Has Multiple Companies:</strong> {{ $hasMultipleCompanies ? 'YES' : 'NO' }}<br>
            <strong>Active Company ID:</strong> {{ $activeCompanyId }}<br>
            <strong>Active Company Name:</strong> {{ $activeCompanyName }}<br>
            <strong>Should Show Dropdown:</strong> {{ ($userCompanies->isNotEmpty() && $hasMultipleCompanies) ? 'YES' : 'NO' }}
        </div>
        
        <h3>Company Dropdown Test</h3>
        
        @if($userCompanies->isNotEmpty())
            @if($hasMultipleCompanies)
                <div class="btn-group" style="margin-left: 10px;">
                    <button type="button" class="btn btn-white btn-sm dropdown-toggle waves-effect" data-toggle="dropdown" aria-expanded="false" style="border: 1px solid #ddd; padding: 6px 12px;">
                        <i class="fa fa-building text-primary"></i> 
                        <span id="active-company-name" style="font-weight: 500;">{{ $activeCompanyName }}</span>
                        <i class="fa fa-angle-down" style="margin-left: 5px;"></i>
                    </button>
                    <ul class="dropdown-menu" style="min-width: 250px; max-height: 400px; overflow-y: auto;">
                        <li class="dropdown-header" style="padding: 8px 15px; font-weight: 600; color: #333;">
                            <i class="fa fa-building"></i> Pilih Company
                            @if($isExcludedRole)
                                <span class="label label-danger pull-right" style="font-size: 9px;">ALL ACCESS</span>
                            @endif
                        </li>
                        <li class="divider"></li>
                        @if($isExcludedRole)
                            <li class="{{ $activeCompanyId === 'all' ? 'active' : '' }}">
                                <a href="#" class="switch-company" data-company-id="all" data-company-name="All Company" style="padding: 8px 15px; display: flex; align-items: center; justify-content: space-between;">
                                    <span>
                                        <i class="fa fa-check text-success" style="margin-right: 8px; {{ $activeCompanyId === 'all' ? '' : 'visibility: hidden;' }}"></i>
                                        <strong>All Company</strong>
                                    </span>
                                    <span class="label label-info" style="font-size: 10px;">Semua</span>
                                </a>
                            </li>
                            <li class="divider"></li>
                        @endif
                        @foreach($userCompanies as $company)
                            <li class="{{ $company->id == $activeCompanyId ? 'active' : '' }}">
                                <a href="#" class="switch-company" data-company-id="{{ $company->id }}" data-company-name="{{ $company->nama }}" style="padding: 8px 15px; display: flex; align-items: center; justify-content: space-between;">
                                    <span>
                                        <i class="fa fa-check text-success" style="margin-right: 8px; {{ $company->id == $activeCompanyId ? '' : 'visibility: hidden;' }}"></i>
                                        {{ $company->nama }}
                                    </span>
                                    @if(!$isExcludedRole && isset($company->pivot) && $company->pivot->is_primary)
                                        <span class="label label-primary" style="font-size: 10px;">Primary</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @else
                <div style="margin-left: 10px; display: inline-block;">
                    <span style="padding: 6px 12px; border: 1px solid #ddd; border-radius: 3px; background: #fff; display: inline-block;">
                        <i class="fa fa-building text-primary"></i> 
                        <span style="font-weight: 500;">{{ $activeCompanyName }}</span>
                    </span>
                </div>
            @endif
        @else
            <div class="alert alert-warning">No companies found</div>
        @endif
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
</body>
</html>
