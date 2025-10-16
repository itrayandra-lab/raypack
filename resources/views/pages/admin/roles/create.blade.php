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
    </style>
@endpush
@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h3 class="panel-title">Tambah {{ $page }}</h3>
                </div>
                <div class="panel-body">
                    <form action="{{ route('roles.store') }}" method="POST">
                        @csrf
                        <div class="form-group">
                            <label for="name">Nama Role</label>
                            <input type="text" name="name" class="form-control" placeholder="Masukkan nama role"
                                required>
                            @error('name')
                                <span class="text-danger">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label>Pilih Permission</label>
                            @php
                                $groupedPermissions = $permissions->groupBy('tabel');
                            @endphp

                            <div class="row">
                                @foreach ($groupedPermissions as $tabel => $perms)
                                    <div class="col-md-6">
                                        <div class="permission-group">
                                            <h5>{{ $tabel ?? 'Tanpa Tabel' }}</h5>
                                            <div class="checkbox checkbox-success">
                                                <input id="select-all-{{ md5($tabel) }}" type="checkbox"
                                                    class="select-all-group">
                                                <label for="select-all-{{ md5($tabel) }}">
                                                    Pilih Semua ({{ $tabel ?? 'Tanpa Tabel' }})
                                                </label>
                                            </div>
                                            <div class="row">
                                                @php
                                                    $halfCount = ceil($perms->count() / 2);
                                                    $firstColumn = $perms->take($halfCount);
                                                    $secondColumn = $perms->skip($halfCount);
                                                @endphp

                                                <div class="col-md-6">
                                                    @foreach ($firstColumn as $permission)
                                                        <div class="checkbox checkbox-success">
                                                            <input id="id-{{ $permission->id }}" type="checkbox"
                                                                name="permissions[]" value="{{ $permission->name }}"
                                                                class="permission-checkbox"
                                                                data-group="{{ md5($tabel) }}">
                                                            <label for="id-{{ $permission->id }}">
                                                                {{ $permission->name }}
                                                            </label>
                                                        </div>
                                                    @endforeach
                                                </div>

                                                <div class="col-md-6">
                                                    @foreach ($secondColumn as $permission)
                                                        <div class="checkbox checkbox-success">
                                                            <input id="id-{{ $permission->id }}" type="checkbox"
                                                                name="permissions[]" value="{{ $permission->name }}"
                                                                class="permission-checkbox"
                                                                data-group="{{ md5($tabel) }}">
                                                            <label for="id-{{ $permission->id }}">
                                                                {{ $permission->name }}
                                                            </label>
                                                        </div>
                                                    @endforeach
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

                        <button type="submit" class="btn btn-success">Simpan</button>
                        <a href="{{ route('roles.index') }}" class="btn btn-default">Batal</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
@push('scripts')
    <script>
        document.querySelectorAll('.select-all-group').forEach(selectAll => {
            selectAll.addEventListener('change', function() {
                const group = this.getAttribute('id').replace('select-all-', '');
                const checkboxes = document.querySelectorAll(`.permission-checkbox[data-group="${group}"]`);
                checkboxes.forEach(checkbox => {
                    checkbox.checked = this.checked;
                });
            });
        });
    </script>
@endpush
