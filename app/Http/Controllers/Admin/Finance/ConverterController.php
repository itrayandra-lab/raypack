<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Converter;
use App\Models\MasterData\Attribute;
use Illuminate\Http\Request;
use Yajra\DataTables\DataTables;

class ConverterController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = Converter::with(['fromCurrency', 'toCurrency']);
            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('action', function ($row) {
                $btn = '<a href="' . route('converters.edit', $row->id) . '" class="btn btn-primary btn-sm">Edit</a>';
                $btn .= ' <button type="button" class="btn btn-danger btn-sm" onclick="deleteData(' . $row->id . ')">Delete</button>';
                return $btn;
            })
                ->addColumn('from_currency_name', function ($row) {
                return $row->fromCurrency ? $row->fromCurrency->name : '-';
            })
                ->addColumn('to_currency_name', function ($row) {
                return $row->toCurrency ? $row->toCurrency->name : '-';
            })
                ->editColumn('rate', function ($row) {
                return number_format($row->rate, 4, ',', '.');
            })
                ->editColumn('start_date', function ($row) {
                return $row->start_date ? \Carbon\Carbon::parse($row->start_date)->format('d/m/Y') : '-';
            })
                ->editColumn('end_date', function ($row) {
                return $row->end_date ? \Carbon\Carbon::parse($row->end_date)->format('d/m/Y') : '-';
            })
                ->rawColumns(['action'])
                ->make(true);
        }
        $page = 'Kurs';
        return view('pages.admin.converter.index', compact('page'));
    }

    public function create()
    {
        $currencies = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'CURRENCY');
        })->get();
        $page = 'Kurs';
        return view('pages.admin.converter.create', compact('currencies', 'page'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'from_currency_id' => 'required',
            'to_currency_id' => 'required',
            'rate' => 'required|numeric',
            'start_date' => 'required|date',
        ]);

        Converter::create($request->all());

        return redirect()->route('converters.index')->with('success', 'Kurs created successfully.');
    }

    public function edit(Converter $converter)
    {
        $currencies = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'CURRENCY');
        })->get();
        $page = 'Kurs';
        return view('pages.admin.converter.edit', compact('converter', 'currencies', 'page'));
    }

    public function update(Request $request, Converter $converter)
    {
        $request->validate([
            'from_currency_id' => 'required',
            'to_currency_id' => 'required',
            'rate' => 'required|numeric',
            'start_date' => 'required|date',
        ]);

        $converter->update($request->all());

        return redirect()->route('converters.index')->with('success', 'Kurs updated successfully.');
    }

    public function destroy(Converter $converter)
    {
        $converter->delete();
        return response()->json(['success' => 'Kurs deleted successfully.']);
    }
}
