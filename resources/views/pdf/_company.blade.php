@php $company = fn (string $key) => \App\Models\Setting::get('company_'.$key); @endphp
<strong style="font-size:15px">{{ $company('name') }}</strong>
@if ($company('tagline'))<div class="muted">{{ $company('tagline') }}</div>@endif
@if ($company('address'))<div class="muted">{{ $company('address') }}</div>@endif
@if ($company('phone') || $company('email'))<div class="muted">{{ collect([$company('phone'), $company('email')])->filter()->implode(' · ') }}</div>@endif
