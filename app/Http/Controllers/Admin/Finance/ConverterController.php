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
                ->editColumn('rate_buy', function ($row) {
                return Converter::formatRate($row->rate_buy);
            })
                ->editColumn('rate_sell', function ($row) {
                return Converter::formatRate($row->rate_sell);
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
        $currencies = $this->currencies();
        $page = 'Kurs';
        return view('pages.admin.converter.create', compact('currencies', 'page'));
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);

        Converter::create($data);

        return redirect()->route('converters.index')->with('success', 'Kurs created successfully.');
    }

    public function edit(Converter $converter)
    {
        $currencies = $this->currencies();
        $page = 'Kurs';
        return view('pages.admin.converter.edit', compact('converter', 'currencies', 'page'));
    }

    public function update(Request $request, Converter $converter)
    {
        $data = $this->validatedData($request);

        $converter->update($data);

        return redirect()->route('converters.index')->with('success', 'Kurs updated successfully.');
    }

    public function destroy(Converter $converter)
    {
        $converter->delete();
        return response()->json(['success' => 'Kurs deleted successfully.']);
    }

    /**
     * Rate kurs untuk halaman PO (dipanggil via AJAX).
     * Mengambil kurs yang berlaku pada tanggal tertentu (default: hari ini).
     */
    public function getRate(Request $request)
    {
        $request->validate([
            'from_currency_id' => 'required',
            'to_currency_id' => 'required',
            'date' => 'nullable|date',
        ]);

        $date = $request->input('date', now()->toDateString());

        $converter = Converter::query()
            ->where('from_currency_id', $request->from_currency_id)
            ->where('to_currency_id', $request->to_currency_id)
            ->whereDate('start_date', '<=', $date)
            ->where(function ($q) use ($date) {
                $q->whereNull('end_date')->orWhereDate('end_date', '>=', $date);
            })
            ->orderByDesc('start_date')
            ->first();

        if (!$converter) {
            return response()->json([
                'rate' => null,
                'message' => 'Rate not found',
            ]);
        }

        return response()->json([
            'rate' => (float) $converter->rate_buy,
            'rate_buy' => (float) $converter->rate_buy,
            'rate_sell' => $converter->rate_sell !== null ? (float) $converter->rate_sell : null,
        ]);
    }

    private function currencies()
    {
        return Attribute::whereHas('group', function ($q) {
            $q->where('code', 'CURRENCY');
        })->get();
    }

    /**
     * Validasi input. Rate dikirim dalam format rupiah ("18.000" atau "18.000,5")
     * sehingga perlu di-parse dulu sebelum disimpan.
     */
    private function validatedData(Request $request): array
    {
        $request->merge([
            'rate_buy' => Converter::parseRate($request->input('rate_buy')),
            'rate_sell' => Converter::parseRate($request->input('rate_sell')),
        ]);

        $validated = $request->validate([
            'from_currency_id' => 'required',
            'to_currency_id' => 'required',
            'rate_buy' => 'required|numeric|min:0',
            'rate_sell' => 'nullable|numeric|min:0',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        return $validated;
    }
}
