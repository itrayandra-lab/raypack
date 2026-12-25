@extends('layouts.app')
@section('title', 'Konversi Quotation')
@section('header', "Konversi {$quotation->quote_number} ke PO Customer")
@section('content')
<form method="POST" action="{{ route('quotations.convert', $quotation) }}" enctype="multipart/form-data" class="space-y-4 max-w-2xl">
    @csrf
    <p class="text-sm">Customer: <span class="font-medium">{{ $quotation->customer->name }}</span></p>
    <label class="text-sm block">No. PO Customer (dari customer)<input name="customer_po_ref" value="{{ old('customer_po_ref') }}" required class="mt-1 w-full border rounded px-3 py-2"></label>
    <div class="grid md:grid-cols-2 gap-4">
        <label class="text-sm">Tanggal PO<input type="date" name="po_date" value="{{ old('po_date', now()->toDateString()) }}" required class="mt-1 w-full border rounded px-3 py-2"></label>
        <label class="text-sm">Estimasi Tanggal Kirim (ETD)<input type="date" name="expected_delivery_date" value="{{ old('expected_delivery_date') }}" class="mt-1 w-full border rounded px-3 py-2"></label>
    </div>
    <label class="text-sm block">File PO asli dari customer (PDF/JPG/PNG, maks 5 MB)<input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png" class="mt-1 w-full"></label>
    <div class="flex gap-2"><button class="bg-slate-900 text-white px-4 py-2 rounded">Buat PO Customer</button>
        <a href="{{ route('quotations.show', $quotation) }}" class="px-4 py-2 rounded border">Batal</a></div>
</form>
@endsection
