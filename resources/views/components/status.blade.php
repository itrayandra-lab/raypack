@props(['value'])
@php [$label, $color] = status_meta($value); @endphp
<span {{ $attributes->class(['badge', $color]) }}>{{ $label }}</span>
