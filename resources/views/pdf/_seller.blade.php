@php $set = fn (string $key) => \App\Models\Setting::get($key); @endphp
<table class="plain block" style="margin-top:10px"><tr class="label">
    <td style="width:22%; padding:8px; color:#fff">Seller Information</td>
    <td style="width:33%; padding:8px; color:#fff">@isset($seller){{ $seller->name }}<br>{{ $seller->email }}@if ($seller->phone)<br>{{ $seller->phone }}@endif @else{{ $set('company_email') }}<br>{{ $set('company_phone') }}@endisset</td>
    <td style="padding:8px; color:#fff"><strong>{{ $set('company_name') }}</strong><br>{{ $set('company_address') }}</td>
</tr></table>
