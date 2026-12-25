@props(['po' => null, 'quotation' => null])
@php
    $service = app(\App\Services\WorkflowService::class);
    $user = auth()->user();
    $steps = $service->flow($user, $po, $quotation);
    $next = $po ? $service->tasks($user, $po) : $service->tasks($user, quote: $quotation);
    $here = url()->current();
@endphp
<section class="flow mb-6" aria-label="Alur dokumen">
    <ol class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-6">
        @foreach ($steps as $i => $s)
            <li class="flow-step flow-{{ $s['state'] }}" @if ($s['href'] === $here) aria-current="step" @endif>
                <span class="flow-dot">{{ $s['state'] === 'done' ? '✓' : $i + 1 }}</span>
                <span class="min-w-0">
                    <span class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ $s['label'] }}</span>
                    @if ($s['href'] && $s['href'] !== $here)<a href="{{ $s['href'] }}" class="link block truncate text-[13px]">{{ $s['note'] }}</a>
                    @else<span class="block truncate text-[13px] font-medium text-slate-800">{{ $s['note'] }}</span>@endif
                </span>
            </li>
        @endforeach
    </ol>
    @if ($next->isNotEmpty())
        <div class="note mt-2 flex flex-wrap items-center gap-x-3 gap-y-2">
            <span class="font-semibold">Langkah berikutnya:</span>
            @foreach ($next as $t)
                @if ($t['href'] === $here)<span>{{ $t['action'] }} <span class="text-xs opacity-70">(di halaman ini)</span></span>
                @else<a href="{{ $t['href'] }}" class="link">{{ $t['action'] }} →</a>@endif
            @endforeach
        </div>
    @endif
</section>
