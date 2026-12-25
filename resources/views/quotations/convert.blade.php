@extends('layouts.app')
@section('title', 'Konversi Quotation')
@section('header', "Konversi {$quotation->quote_number} ke PO Customer")
@section('content')
<form method="POST" action="{{ route('quotations.convert', $quotation) }}" enctype="multipart/form-data" class="max-w-2xl space-y-4">
    @csrf
    <p class="text-sm">Customer: <span class="font-medium">{{ $quotation->customer->name }}</span></p>
    <label class="field">No. PO Customer (dari customer)<input name="customer_po_ref" value="{{ old('customer_po_ref') }}" required maxlength="100" class="input"></label>
    <div class="grid gap-4 md:grid-cols-2">
        <label class="field">Tanggal PO<input type="date" name="po_date" value="{{ old('po_date', now()->toDateString()) }}" required class="input"></label>
        <label class="field">Estimasi Tanggal Kirim (ETD)<input type="date" name="expected_delivery_date" value="{{ old('expected_delivery_date') }}" class="input"></label>
    </div>
    <label class="field">File PO asli dari customer<input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png" class="input"><span class="hint">PDF/JPG/PNG, maksimal 5 MB.</span></label>
    <div class="flex gap-2"><button class="btn btn-primary">Buat PO Customer</button>
        <a href="{{ route('quotations.show', $quotation) }}" class="btn btn-ghost">Batal</a></div>
</form>
@endsection
