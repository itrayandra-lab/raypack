@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-plus"></i> {{ $page }}</h3>
            </div>
            <div class="panel-body">
                <form action="{{ route('custom-ai.store') }}" method="POST">
                    @csrf
                    @include('pages.admin.ai.custom_ai._form')
                    <div class="form-group">
                        <a href="{{ route('custom-ai.index') }}" class="btn btn-default">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection
