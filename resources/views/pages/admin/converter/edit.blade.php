@extends('layouts.admin.app')
@section('title', 'Edit Kurs')
@section('content')

<div class="row">
    <div class="col-md-6 col-md-offset-3">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Edit Kurs</h3>
            </div>
            <form action="{{ route('converters.update', $converter->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="panel-body">
                    <div class="form-group">
                        <label>From Currency <span class="text-danger">*</span></label>
                        <select name="from_currency_id" class="form-control" required>
                            <option value="">Select Currency</option>
                            @foreach($currencies as $currency)
                                <option value="{{ $currency->id }}" {{ $converter->from_currency_id == $currency->id ? 'selected' : '' }}>{{ $currency->name }} ({{ $currency->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>To Currency <span class="text-danger">*</span></label>
                        <select name="to_currency_id" class="form-control" required>
                            <option value="">Select Currency</option>
                            @foreach($currencies as $currency)
                                <option value="{{ $currency->id }}" {{ $converter->to_currency_id == $currency->id ? 'selected' : '' }}>{{ $currency->name }} ({{ $currency->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Rate <span class="text-danger">*</span></label>
                        <input type="number" step="0.0001" name="rate" class="form-control" value="{{ $converter->rate }}" placeholder="15000.0000" required>
                    </div>
                    <div class="form-group">
                        <label>Start Date <span class="text-danger">*</span></label>
                        <input type="date" name="start_date" class="form-control" value="{{ $converter->start_date ? $converter->start_date->format('Y-m-d') : '' }}" required>
                    </div>
                    <div class="form-group">
                        <label>End Date</label>
                        <input type="date" name="end_date" class="form-control" value="{{ $converter->end_date ? $converter->end_date->format('Y-m-d') : '' }}">
                    </div>
                </div>
                <div class="panel-footer text-right">
                    <a href="{{ route('converters.index') }}" class="btn btn-default">Cancel</a>
                    <button type="submit" class="btn btn-primary">Update Kurs</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
