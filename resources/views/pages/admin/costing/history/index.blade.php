@extends('layouts.admin.app')

@section('title', 'Kalkulator HPP')

@section('content')
@php
    $formatNumber = fn ($value) => rtrim(rtrim(number_format((float) $value, 4, ',', '.'), '0'), ',');
@endphp
<div class="row">
    <div class="col-md-12">
        @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
        <div class="panel panel-primary">
            <div class="panel-heading clearfix">
                <h3 class="panel-title pull-left">Kalkulator HPP</h3>
                @can('create hpp calculations')
                    <a class="btn btn-success pull-right" href="{{ route('costing.hpp-calculations.create') }}"><i class="fa fa-calculator"></i> Hitung HPP</a>
                @endcan
            </div>
            <div class="panel-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead><tr><th>No</th><th>No Quotation</th><th>Formulasi</th><th>Produk</th><th>Customer</th><th>HPP/gram</th><th>Tanggal</th><th>Aksi</th></tr></thead>
                        <tbody>
                        @forelse($calculations as $calculation)
                            <tr>
                                <td>{{ $calculations->firstItem() + $loop->index }}</td>
                                <td>{{ $calculation->quotation_no ?? '-' }}</td>
                                <td>{{ $calculation->formula_number }}</td>
                                <td>{{ $calculation->formula?->product_name ?? '-' }}</td>
                                <td>{{ $calculation->customer?->full_name ?? '-' }}</td>
                                <td>Rp {{ $formatNumber($calculation->final_price_per_gram) }}</td>
                                <td>{{ $calculation->created_at->format('d/m/Y') }}</td>
                                <td>
                                    <div class="btn-group">
                                        <a class="btn btn-info btn-xs" href="{{ route('costing.hpp-calculations.show', $calculation) }}">Detail</a>
                                        @can('edit hpp calculations')
                                            <a class="btn btn-warning btn-xs" href="{{ route('costing.hpp-calculations.edit', $calculation) }}" title="Edit"><i class="fa fa-edit"></i></a>
                                        @endcan
                                        @can('delete hpp calculations')
                                            <form method="POST" action="{{ route('costing.hpp-calculations.destroy', $calculation) }}" style="display:inline" onsubmit="return confirm('Hapus perhitungan HPP ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-danger btn-xs" type="submit" title="Hapus"><i class="fa fa-trash"></i></button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted">Belum ada perhitungan HPP.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $calculations->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
