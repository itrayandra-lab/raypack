@extends('layouts.admin.app')

@section('title', $page)

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading clearfix">
                <h3 class="panel-title pull-left">Preview PDF Quotation {{ $quotation->label() }}</h3>
                <div class="pull-right">
                    <a class="btn btn-default btn-sm" href="{{ route('costing.quotations.show', $quotation) }}"><i class="fa fa-arrow-left"></i> Kembali</a>
                    <a class="btn btn-success btn-sm" href="{{ route('costing.quotations.pdf', [$quotation, 'download' => 1]) }}"><i class="fa fa-download"></i> Download PDF</a>
                </div>
            </div>
            <div class="panel-body" style="padding:0;">
                <iframe src="{{ route('costing.quotations.pdf', $quotation) }}" title="Preview PDF Quotation" style="width:100%;height:calc(100vh - 220px);min-height:560px;border:0;"></iframe>
            </div>
        </div>
    </div>
</div>
@endsection
