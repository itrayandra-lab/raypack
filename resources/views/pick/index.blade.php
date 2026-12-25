@extends('layouts.app')
@section('title', $title)
@section('header', $title)
@section('lead')<p class="mt-2 max-w-2xl text-sm text-white/70">{{ $lead }}</p>@endsection
@section('actions')
    <a href="{{ route($back[0]) }}" class="btn btn-ghost">← Daftar {{ $back[1] }}</a>
    @if ($extra)
        @can($extra[0])<a href="{{ route($extra[1]) }}" class="btn btn-ghost">{{ $extra[2] }}</a>@endcan
    @endif
@endsection
@section('content')
<x-search placeholder="Cari nomor atau nama" />
<ul class="divide-y divide-slate-200/80">
    @forelse ($rows as $r)
        <li class="flex flex-wrap items-center gap-x-4 gap-y-1 py-3">
            <div class="min-w-0 flex-1">
                <p class="text-sm font-medium text-slate-900">{{ $r[0] }} · {{ $r[1] }}</p>
                <p class="text-xs text-slate-500">{{ $r[2] }}</p>
            </div>
            <a href="{{ $r[3] }}" class="btn btn-ghost !px-3 !py-1.5 !text-xs">{{ $r[4] }}</a>
        </li>
    @empty
        <li class="empty">{{ $empty }}</li>
    @endforelse
</ul>
@endsection
