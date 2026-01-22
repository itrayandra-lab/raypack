@extends('layouts.admin.app')
@section('title', $page)
@push('styles')
    <style>
        .permission-group {
            margin-bottom: 20px;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }

        .permission-group h5 {
            margin-top: 0;
            font-weight: bold;
        }

        .checkbox.checkbox-success {
            margin-bottom: 10px;
        }

        .search-box {
            margin-bottom: 15px;
        }

        .global-controls {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border: 2px solid #28a745;
        }

        .global-controls h4 {
            margin-top: 0;
            color: #28a745;
        }

        .permission-search {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }

        .permission-search:focus {
            border-color: #28a745;
            outline: none;
            box-shadow: 0 0 5px rgba(40, 167, 69, 0.3);
        }

        .hidden-permission {
            display: none !important;
        }

        .no-results {
            text-align: center;
            color: #666;
            font-style: italic;
            padding: 20px;
            display: none;
        }
    </style>
@endpush
@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h3 class="panel-title">Edit {{ $page }}</h3>
                </div>
                <div class="panel-body">
                    <form action="{{ route('roles.update', $role->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="form-group">
                            <label for="name">Nama Role</label>
                            <input type="text" name="name" class="form-control" placeholder="Masukkan nama role" value="{{ $role->name }}" required>
                            @error('name')
                                <span class="text-danger">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label>Pilih Permission</label>
                            
                            <!-- Global Controls -->
                            <div class="global-controls">
                                <h4><i class="fa fa-cogs"></i> Kontrol Global</h4>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="checkbox checkbox-primary">
                                            <input id="select-all-permissions" type="checkbox">
                                            <label for="select-all-permissions">
                                                <strong>Pilih Semua Permissions</strong>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <input type="text" id="global-search" class="permission-search" placeholder="Cari permissions...">
                                    </div>
                                </div>
                            </div>

                            @php
                                $groupedPermissions = $permissions->groupBy('tabel');
                            @endphp

                            <div class="row" id="permissions-container">
                                @foreach ($groupedPermissions as $tabel => $perms)
                                    <div class="col-md-6 permission-group-container">
                                        <div class="permission-group">
                                            <div class="row">
                                                <div class="col-md-8">
                                                    <h5>{{ $tabel ?? 'Tanpa Tabel' }}</h5>
                                                </div>
                                                <div class="col-md-4">
                                                    <input type="text" class="permission-search group-search" 
                                                           placeholder="Cari..." 
                                                           data-group="{{ md5($tabel) }}">
                                                </div>
                                            </div>
                                            
                                            <div class="checkbox checkbox-success">
                                                <input id="select-all-{{ md5($tabel) }}" type="checkbox" class="select-all-group" data-group="{{ md5($tabel) }}">
                                                <label for="select-all-{{ md5($tabel) }}">
                                                    Pilih Semua ({{ $tabel ?? 'Tanpa Tabel' }})
                                                </label>
                                            </div>
                                            
                                            <div class="permissions-list" data-group="{{ md5($tabel) }}">
                                                <div class="row">
                                                    @php
                                                        $halfCount = ceil($perms->count() / 2);
                                                        $firstColumn = $perms->take($halfCount);
                                                        $secondColumn = $perms->skip($halfCount);
                                                    @endphp

                                                    <div class="col-md-6">
                                                        @foreach ($firstColumn as $permission)
                                                            <div class="checkbox checkbox-success permission-item" data-permission="{{ strtolower($permission->name) }}" data-group="{{ md5($tabel) }}">
                                                                <input id="id-{{ $permission->id }}" type="checkbox"
                                                                    name="permissions[]" value="{{ $permission->name }}"
                                                                    class="permission-checkbox"
                                                                    data-group="{{ md5($tabel) }}"
                                                                    {{ $role->hasPermissionTo($permission->name) ? 'checked' : '' }}>
                                                                <label for="id-{{ $permission->id }}">
                                                                    {{ $permission->name }}
                                                                </label>
                                                            </div>
                                                        @endforeach
                                                    </div>

                                                    <div class="col-md-6">
                                                        @foreach ($secondColumn as $permission)
                                                            <div class="checkbox checkbox-success permission-item" data-permission="{{ strtolower($permission->name) }}" data-group="{{ md5($tabel) }}">
                                                                <input id="id-{{ $permission->id }}" type="checkbox"
                                                                    name="permissions[]" value="{{ $permission->name }}"
                                                                    class="permission-checkbox"
                                                                    data-group="{{ md5($tabel) }}"
                                                                    {{ $role->hasPermissionTo($permission->name) ? 'checked' : '' }}>
                                                                <label for="id-{{ $permission->id }}">
                                                                    {{ $permission->name }}
                                                                </label>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                                <div class="no-results" data-group="{{ md5($tabel) }}">
                                                    Tidak ada permissions yang cocok dengan pencarian
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                                @error('permissions')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success">Update</button>
                        <a href="{{ route('roles.index') }}" class="btn btn-default">Batal</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const globalSearch = document.getElementById('global-search');
            const selectAllPermissions = document.getElementById('select-all-permissions');
            const permissionGroups = document.querySelectorAll('.permission-group-container');
            
            globalSearch.addEventListener('input', function() {
                const searchTerm = this.value.toLowerCase();
                
                permissionGroups.forEach(groupContainer => {
                    const permissionItems = groupContainer.querySelectorAll('.permission-item');
                    let hasVisibleItems = false;
                    
                    permissionItems.forEach(item => {
                        const permissionName = item.getAttribute('data-permission');
                        if (permissionName.includes(searchTerm)) {
                            item.style.display = 'block';
                            hasVisibleItems = true;
                        } else {
                            item.style.display = 'none';
                        }
                    });
                    
                    groupContainer.style.display = hasVisibleItems ? 'block' : 'none';
                });
            });
            
            selectAllPermissions.addEventListener('change', function() {
                const allCheckboxes = document.querySelectorAll('.permission-checkbox');
                const allGroupSelects = document.querySelectorAll('.select-all-group');
                
                allCheckboxes.forEach(checkbox => {
                    checkbox.checked = this.checked;
                });
                
                allGroupSelects.forEach(groupSelect => {
                    groupSelect.checked = this.checked;
                });
            });
            
            document.querySelectorAll('.group-search').forEach(groupSearch => {
                groupSearch.addEventListener('input', function() {
                    const searchTerm = this.value.toLowerCase();
                    const group = this.getAttribute('data-group');
                    const permissionItems = document.querySelectorAll(`.permission-item[data-group="${group}"]`);
                    const noResults = document.querySelector(`.no-results[data-group="${group}"]`);
                    let hasVisibleItems = false;
                    
                    permissionItems.forEach(item => {
                        const permissionName = item.getAttribute('data-permission');
                        if (permissionName.includes(searchTerm)) {
                            item.style.display = 'block';
                            hasVisibleItems = true;
                        } else {
                            item.style.display = 'none';
                        }
                    });
                    
                    noResults.style.display = hasVisibleItems ? 'none' : 'block';
                });
            });
            
            document.querySelectorAll('.select-all-group').forEach(selectAll => {
                selectAll.addEventListener('change', function() {
                    const group = this.getAttribute('data-group');
                    const checkboxes = document.querySelectorAll(`.permission-checkbox[data-group="${group}"]`);
                    
                    checkboxes.forEach(checkbox => {
                        checkbox.checked = this.checked;
                    });
                    
                    updateGlobalSelectAll();
                });
            });
            
            document.querySelectorAll('.permission-checkbox').forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    const group = this.getAttribute('data-group');
                    updateGroupSelectAll(group);
                    updateGlobalSelectAll();
                });
            });
            
            function updateGroupSelectAll(group) {
                const groupCheckboxes = document.querySelectorAll(`.permission-checkbox[data-group="${group}"]`);
                const groupSelectAll = document.querySelector(`.select-all-group[data-group="${group}"]`);
                const checkedCount = Array.from(groupCheckboxes).filter(cb => cb.checked).length;
                
                if (checkedCount === 0) {
                    groupSelectAll.indeterminate = false;
                    groupSelectAll.checked = false;
                } else if (checkedCount === groupCheckboxes.length) {
                    groupSelectAll.indeterminate = false;
                    groupSelectAll.checked = true;
                } else {
                    groupSelectAll.indeterminate = true;
                    groupSelectAll.checked = false;
                }
            }
            
            function updateGlobalSelectAll() {
                const allCheckboxes = document.querySelectorAll('.permission-checkbox');
                const checkedCount = Array.from(allCheckboxes).filter(cb => cb.checked).length;
                
                if (checkedCount === 0) {
                    selectAllPermissions.indeterminate = false;
                    selectAllPermissions.checked = false;
                } else if (checkedCount === allCheckboxes.length) {
                    selectAllPermissions.indeterminate = false;
                    selectAllPermissions.checked = true;
                } else {
                    selectAllPermissions.indeterminate = true;
                    selectAllPermissions.checked = false;
                }
            }
            
            document.querySelectorAll('.select-all-group').forEach(selectAll => {
                const group = selectAll.getAttribute('data-group');
                updateGroupSelectAll(group);
            });
            updateGlobalSelectAll();
        });
    </script>
@endpush