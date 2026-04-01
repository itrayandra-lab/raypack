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

        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-magic"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i>
                    <strong>Info:</strong> Pilih AI yang dapat diakses oleh role <strong>{{ $role->name }}</strong>.
                </div>

                <form action="{{ route('roles.ai.update', $role->id) }}" method="POST">
                    @csrf

                    <div class="form-group">
                        <label>Pilih AI <span class="text-danger">*</span></label>

                        @if($allAi->isEmpty())
                            <p class="text-muted">Belum ada Custom AI yang aktif.</p>
                        @else
                            <div class="row">
                                @foreach($allAi as $ai)
                                <div class="col-md-6">
                                    <div class="checkbox checkbox-primary">
                                        <input type="checkbox"
                                               id="ai_{{ $ai->id }}"
                                               name="ai_ids[]"
                                               value="{{ $ai->id }}"
                                               {{ in_array($ai->id, $assignedIds) ? 'checked' : '' }}>
                                        <label for="ai_{{ $ai->id }}">
                                            <strong>{{ $ai->modul }}</strong>
                                            @if($ai->brain)
                                                <span class="label label-info" style="font-size:10px; margin-left:4px;">Webhook</span>
                                            @endif
                                        </label>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Simpan
                        </button>
                        <a href="{{ route('roles.index') }}" class="btn btn-default">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
