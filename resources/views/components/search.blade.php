@props(['placeholder' => 'Cari...', 'statuses' => []])
<form method="GET" class="mb-4 flex flex-wrap items-center gap-2">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}" class="input !mt-0 sm:!w-72">
    @if ($statuses)
        <select name="status" aria-label="Status" class="input !mt-0 sm:!w-52" onchange="this.form.submit()">
            <option value="">Semua status</option>
            @foreach ($statuses as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ status_label($s) }}</option>@endforeach
        </select>
    @endif
    <button class="btn btn-ghost">Cari</button>
    @if (request()->hasAny(['q', 'status', 'overdue']))<a href="{{ url()->current() }}" class="link text-sm">Reset</a>@endif
</form>
