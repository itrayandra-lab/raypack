@php $signer = \App\Models\Setting::get('signer_name') ?: ($fallback ?? ''); @endphp
<table class="plain block" style="margin-top:14px; width:200px">
    <tr><td class="c" style="height:52px"></td></tr>
    <tr><td class="c" style="border-bottom:2px solid #333"><strong>{{ $signer }}</strong></td></tr>
    <tr><td class="c">Authorized Sign</td></tr>
</table>
