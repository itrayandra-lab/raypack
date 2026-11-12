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
                        <label>Rate Buy <span class="text-danger">*</span></label>
                        <input type="text" inputmode="decimal" name="rate_buy" class="form-control rupiah-input" placeholder="18.000" value="{{ old('rate_buy', $converter->rate_buy !== null ? \App\Models\Converter::formatRate($converter->rate_buy) : '') }}" required>
                    </div>
                    <div class="form-group">
                        <label>Rate Sell</label>
                        <input type="text" inputmode="decimal" name="rate_sell" class="form-control rupiah-input" placeholder="18.000" value="{{ old('rate_sell', $converter->rate_sell !== null ? \App\Models\Converter::formatRate($converter->rate_sell) : '') }}">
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

@push('scripts')
<script>
// Format input rupiah: 18000 => 18.000, 18000,5 => 18.000,5
$(document).on('input', '.rupiah-input', function() {
    var raw = $(this).val().replace(/[^0-9,]/g, '');
    var parts = raw.split(',');
    var intPart = parts[0].replace(/^0+(?=\d)/, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    var value = parts.length > 1 ? intPart + ',' + parts.slice(1).join('').substring(0, 6) : intPart;
    $(this).val(value);
});
</script>
@endpush
