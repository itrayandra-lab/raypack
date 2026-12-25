@extends('layouts.app')
@section('title', 'Riwayat Aktivitas')
@section('header', 'Riwayat Aktivitas')
@section('lead')<p class="mt-2 text-sm text-white/65">Siapa membuat, mengubah, atau menghapus data, dan kapan.</p>@endsection
@section('content')
<form method="GET" class="mb-4 flex flex-wrap items-center gap-2">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nomor, nama, atau user" aria-label="Cari" class="input !mt-0 sm:!w-72">
    <select name="type" aria-label="Jenis data" class="input !mt-0 sm:!w-56" onchange="this.form.submit()">
        <option value="">Semua jenis</option>
        @foreach (\App\Models\ActivityLog::SUBJECTS as $value => $label)<option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>@endforeach
    </select>
    <button class="btn btn-ghost">Cari</button>
    @if (request()->hasAny(['q', 'type']))<a href="{{ url()->current() }}" class="link text-sm">Reset</a>@endif
</form>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Waktu</th><th>User</th><th>Aksi</th><th>Data</th><th>Perubahan</th></tr></thead>
    <tbody>
    @forelse ($logs as $log)
        <tr>
            <td class="whitespace-nowrap">{{ $log->created_at->format('d/m/Y H:i') }}</td><td class="whitespace-nowrap">{{ $log->user_name }}</td><td>{{ ucfirst($log->action) }}</td>
            <td class="min-w-40"><p class="text-xs text-slate-500">{{ \App\Models\ActivityLog::SUBJECTS[$log->subject_type] ?? $log->subject_type }}</p><p class="font-medium">{{ $log->label }}</p></td>
            <td class="min-w-64 text-xs text-slate-600">
                @foreach ($log->changes ?? [] as $field => [$old, $new])
                    <p><span class="font-semibold">{{ str_replace('_', ' ', $field) }}</span>: {{ \Illuminate\Support\Str::limit($old, 40) ?: '—' }} → {{ \Illuminate\Support\Str::limit($new, 40) ?: '—' }}</p>
                @endforeach
            </td>
        </tr>
    @empty
        <tr><td colspan="5" class="empty">Belum ada aktivitas.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="mt-4">{{ $logs->links() }}</div>
@endsection
