@extends('layouts.app')
@section('title', 'Form Quotation')
@section('header', $quotation->exists ? "Ubah Quotation {$quotation->quote_number}" : 'Quotation Baru')
@section('content')
@php
    $rows = old('items', $items->map(fn ($i) => ['product_id' => (string) $i->product_id, 'qty' => $i->qty, 'margin' => (float) $i->margin,
        'specification' => (string) $i->specification, 'note' => (string) $i->note, 'is_option' => $i->is_option])->values()->all());
    $rows = array_values($rows ?: [['product_id' => '', 'qty' => 1, 'margin' => $minMargin]]);
    $rows = array_map(fn ($r) => $r + ['specification' => '', 'note' => '', 'is_option' => false], $rows);
    $rows = array_map(fn ($r) => array_merge($r, ['specification' => (string) $r['specification'], 'note' => (string) $r['note'], 'is_option' => (bool) $r['is_option']]), $rows);
    // Setelah validasi gagal, pakai isian terakhir, termasuk jika semua termin sengaja dihapus.
    $schedule = array_values(old('quote_date') !== null ? old('schedule', []) : ($quotation->exists ? ($quotation->payment_schedule ?? []) : $defaultSchedule));
    $config = [
        'rows' => $rows,
        'products' => $products,
        'customerId' => old('customer_id', $quotation->customer_id),
        'minMargin' => $minMargin,
        'previousUrl' => route('quotations.previous-price'),
        'excludeId' => $quotation->id,
        'schedule' => $schedule,
    ];
@endphp
<form method="POST" action="{{ $quotation->exists ? route('quotations.update', $quotation) : route('quotations.store') }}" class="space-y-4"
      x-data="quotationForm({{ \Illuminate\Support\Js::from($config) }})">
    @csrf @if ($quotation->exists) @method('PUT') @endif
    <div class="grid gap-4 md:grid-cols-4">
        <label class="field md:col-span-2">Customer
            <select name="customer_id" x-model="customerId" required class="input">
                <option value="">— pilih —</option>
                @foreach ($customers as $c)<option value="{{ $c->id }}" @selected(old('customer_id', $quotation->customer_id) == $c->id)>{{ $c->name }}</option>@endforeach
            </select></label>
        <label class="field">Tanggal<input type="date" name="quote_date" value="{{ old('quote_date', $quotation->quote_date?->format('Y-m-d')) }}" required class="input"></label>
        <label class="field">Berlaku sampai<input type="date" name="valid_until" value="{{ old('valid_until', $quotation->valid_until?->format('Y-m-d')) }}" class="input"></label>
        <label class="field md:col-span-4">Perihal / instruksi khusus<input name="subject" value="{{ old('subject', $quotation->subject) }}" maxlength="200" class="input" placeholder="mis. MASS PRODUCTION Skinmology Moisture Gel"></label>
    </div>

    <div class="space-y-3">
        <div>
            <p class="text-sm font-medium">Item Penawaran</p>
            <p class="hint">Harga jual = HPP + JIS (Lokal {{ rp($jisLokal) }}, Impor {{ rp($jisImport) }}) + margin per unit.</p>
        </div>
        <template x-for="(row, i) in rows" :key="row.key">
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                <div class="grid gap-3 md:grid-cols-12">
                    <label class="field md:col-span-5">Produk
                        <select :name="`items[${i}][product_id]`" x-model="row.product_id" @change="pickProduct(row)" required class="input">
                            <option value="">— pilih produk —</option>
                            @foreach ($products as $p)<option value="{{ $p['id'] }}" x-bind:selected="row.product_id == '{{ $p['id'] }}'">{{ $p['sku'] }} — {{ $p['name'] }} ({{ $p['origin'] === 'IMPORT' ? 'Impor' : 'Lokal' }})</option>@endforeach
                        </select></label>
                    <label class="field md:col-span-2">Qty<input type="number" min="1" :name="`items[${i}][qty]`" x-model="row.qty" required class="input"></label>
                    <label class="field md:col-span-2">Margin / unit<input type="number" min="0" step="0.01" :name="`items[${i}][margin]`" x-model="row.margin" required class="input"></label>
                    <div class="md:col-span-3 text-sm md:text-right">
                        <p class="text-slate-500">Harga jual / unit</p>
                        <p class="font-semibold tabular-nums" x-text="$rp(price(row))"></p>
                        <p class="text-xs text-slate-500 tabular-nums">Subtotal <span x-text="$rp(subtotal(row))"></span></p>
                    </div>
                </div>
                <div class="mt-3 grid gap-3 md:grid-cols-12">
                    <label class="field md:col-span-7">Spesifikasi (tampil di PDF)<textarea :name="`items[${i}][specification]`" x-model="row.specification" rows="3" maxlength="1500" class="input" placeholder="Material, pump, bottle, cap, printing"></textarea></label>
                    <div class="space-y-2 md:col-span-5">
                        <label class="field">Catatan item<input :name="`items[${i}][note]`" x-model="row.note" maxlength="200" class="input" placeholder="mis. hanya untuk batch berikutnya"></label>
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" :name="`items[${i}][is_option]`" value="1" x-model="row.is_option"> Opsi alternatif (tidak dijumlahkan, tidak masuk PO)</label>
                    </div>
                </div>
                <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs">
                    <span x-show="previousFor(row)" x-cloak class="text-slate-600">Penawaran sebelumnya: <strong x-text="previousFor(row) && $rp(previousFor(row).price)"></strong> (<span x-text="previousFor(row)?.date"></span>)</span>
                    <span x-show="belowMoq(row)" x-cloak class="text-amber-700">Qty di bawah MOQ (<span x-text="product(row)?.moq"></span> <span x-text="product(row)?.unit"></span>).</span>
                    <span x-show="belowMargin(row)" x-cloak class="text-amber-700">Margin di bawah standar, perlu persetujuan Owner.</span>
                    <button type="button" class="ml-auto font-medium text-rose-700 hover:underline" @click="rows.splice(i, 1)" x-show="rows.length > 1">Hapus item</button>
                </div>
            </div>
        </template>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <button type="button" class="link text-sm" @click="add()">+ Tambah item</button>
            <p class="text-sm">Total penawaran: <span class="text-lg font-bold tabular-nums" x-text="$rp(total())"></span></p>
        </div>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        <div class="space-y-2">
            <p class="text-sm font-medium">Termin Pembayaran</p>
            <template x-for="(term, t) in schedule" :key="term.key">
                <div class="flex items-center gap-2">
                    <input type="number" min="1" max="100" step="0.01" :name="`schedule[${t}][percent]`" x-model="term.percent" required aria-label="Persentase termin" class="input !mt-0 !w-24">
                    <span class="text-sm text-slate-500">%</span>
                    <input :name="`schedule[${t}][label]`" x-model="term.label" required maxlength="100" aria-label="Keterangan termin" class="input !mt-0">
                    <button type="button" class="font-medium text-rose-700 hover:underline text-xs" @click="schedule.splice(t, 1)">Hapus</button>
                </div>
            </template>
            <div class="flex items-center justify-between text-xs">
                <button type="button" class="link" @click="addTerm()" x-show="schedule.length < 6">+ Tambah termin</button>
                <span x-show="schedule.length" :class="percentTotal() === 100 ? 'text-emerald-700' : 'text-rose-700 font-semibold'">Total <span x-text="percentTotal()"></span>%</span>
            </div>
        </div>
        <label class="field">Syarat &amp; Ketentuan (satu baris per poin)<textarea name="terms" rows="5" maxlength="2000" class="input">{{ old('terms', $quotation->exists ? $quotation->terms : $defaultTerms) }}</textarea></label>
    </div>

    <label class="field">Catatan<textarea name="notes" rows="2" class="input">{{ old('notes', $quotation->notes) }}</textarea></label>
    <div class="flex gap-2"><button class="btn btn-primary">Simpan Draft</button>
        <a href="{{ $quotation->exists ? route('quotations.show', $quotation) : route('quotations.index') }}" class="btn btn-ghost">Batal</a></div>
</form>
@endsection
