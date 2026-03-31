@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-pencil"></i> {{ $page }} — {{ $customAi->modul }}</h3>
            </div>
            <div class="panel-body">
                <form action="{{ route('custom-ai.update', $customAi->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    @include('pages.admin.ai.custom_ai._form')
                    <div class="form-group">
                        <a href="{{ route('custom-ai.index') }}" class="btn btn-default">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </a>
                        <button type="submit" class="btn btn-warning">
                            <i class="fa fa-save"></i> Update
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection
