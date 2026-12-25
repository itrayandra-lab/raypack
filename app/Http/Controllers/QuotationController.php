<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\PoCustomer;
use App\Models\PoCustomerItem;
use App\Models\Product;
use App\Models\Quotation;
use App\Services\DocumentNumberService;
use App\Services\QuotationPricingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QuotationController extends Controller
{
    public function __construct(private QuotationPricingService $pricing) {}

    public function index(Request $request)
    {
        $quotations = Quotation::with('customer')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('quote_date')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        return view('quotations.index', compact('quotations'));
    }

    public function create()
    {
        return view('quotations.form', $this->formData(new Quotation(['quote_date' => now(), 'revision_number' => 1]), collect()));
    }

    public function store(Request $request)
    {
        $header = $this->validateRequest($request);

        DB::transaction(function () use ($request, $header) {
            $quotation = Quotation::create($header + [
                'quote_number' => DocumentNumberService::next('QT', Quotation::class, 'quote_number'),
                'status' => 'DRAFT',
                'revision_number' => 1,
                'created_by' => $request->user()->id,
            ]);
            $this->saveItems($quotation, $request);
        });

        return redirect()->route('quotations.index')->with('ok', 'Quotation dibuat (DRAFT).');
    }

    public function show(Quotation $quotation)
    {
        $quotation->load(['customer', 'items.product', 'parent']);

        return view('quotations.show', compact('quotation'));
    }

    public function edit(Quotation $quotation)
    {
        abort_unless($quotation->status === 'DRAFT', 403, 'Hanya quotation DRAFT yang bisa diubah.');
        $quotation->load('items.product');

        return view('quotations.form', $this->formData($quotation, $quotation->items));
    }

    public function update(Request $request, Quotation $quotation)
    {
        abort_unless($quotation->status === 'DRAFT', 403, 'Hanya quotation DRAFT yang bisa diubah.');
        $header = $this->validateRequest($request);

        DB::transaction(function () use ($request, $quotation, $header) {
            $quotation->update($header);
            $quotation->items()->delete();
            $this->saveItems($quotation, $request);
        });

        return redirect()->route('quotations.show', $quotation)->with('ok', 'Quotation diperbarui.');
    }

    public function destroy(Quotation $quotation)
    {
        abort_unless($quotation->status === 'DRAFT', 403, 'Hanya quotation DRAFT yang bisa dihapus.');
        $quotation->delete();

        return redirect()->route('quotations.index')->with('ok', 'Quotation dihapus.');
    }

    // DRAFT -> SENT: dikirim ke customer.
    public function send(Quotation $quotation)
    {
        if ($quotation->status !== 'DRAFT') {
            return back()->with('error', 'Hanya quotation DRAFT yang bisa dikirim.');
        }
        $quotation->update(['status' => 'SENT']);

        return back()->with('ok', 'Quotation ditandai terkirim.');
    }

    // SENT -> APPROVED. Margin di bawah standar hanya bisa disetujui Owner.
    public function approve(Request $request, Quotation $quotation)
    {
        if ($quotation->status !== 'SENT') {
            return back()->with('error', 'Quotation harus berstatus SENT.');
        }
        $below = $quotation->items->contains(fn ($i) => $this->pricing->belowMinMargin((float) $i->margin));
        if ($below && ! $request->user()->hasRole('owner')) {
            return back()->with('error', 'Ada margin di bawah standar, perlu persetujuan Owner.');
        }
        $quotation->update(['status' => 'APPROVED']);

        return back()->with('ok', 'Quotation disetujui.');
    }

    public function reject(Quotation $quotation)
    {
        if ($quotation->status !== 'SENT') {
            return back()->with('error', 'Quotation harus berstatus SENT.');
        }
        $quotation->update(['status' => 'REJECTED']);

        return back()->with('ok', 'Quotation ditolak.');
    }

    // Revisi: salin quotation ke DRAFT baru dengan revision_number + 1. Harga lama otomatis jadi pembanding.
    public function revise(Quotation $quotation)
    {
        abort_unless(in_array($quotation->status, ['SENT', 'REJECTED']), 403, 'Revisi hanya dari quotation SENT atau REJECTED.');
        $quotation->load('items');

        $new = DB::transaction(function () use ($quotation) {
            $new = Quotation::create([
                'quote_number' => DocumentNumberService::next('QT', Quotation::class, 'quote_number'),
                'customer_id' => $quotation->customer_id,
                'quote_date' => now()->toDateString(),
                'valid_until' => $quotation->valid_until,
                'revision_number' => $quotation->revision_number + 1,
                'parent_quote_id' => $quotation->id,
                'status' => 'DRAFT',
                'notes' => $quotation->notes,
                'created_by' => $quotation->created_by,
            ]);
            foreach ($quotation->items as $item) {
                $row = $this->pricing->buildItem($item->product, $item->qty, (float) $item->margin, $new->customer_id, $new->id);
                $new->items()->create($row);
            }

            return $new;
        });

        return redirect()->route('quotations.edit', $new)->with('ok', 'Revisi dibuat sebagai DRAFT baru.');
    }

    public function convertForm(Quotation $quotation)
    {
        $this->ensureConvertible($quotation);

        return view('quotations.convert', compact('quotation'));
    }

    // APPROVED -> PO Customer (1 quotation = 1 PO).
    public function convert(Request $request, Quotation $quotation)
    {
        $this->ensureConvertible($quotation);
        $data = $request->validate([
            'customer_po_ref' => 'required|string|max:100',
            'po_date' => 'required|date',
            'expected_delivery_date' => 'nullable|date|after_or_equal:po_date',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        DB::transaction(function () use ($request, $quotation, $data) {
            $po = PoCustomer::create([
                'po_number' => DocumentNumberService::next('POC', PoCustomer::class, 'po_number'),
                'customer_po_ref' => $data['customer_po_ref'],
                'quotation_id' => $quotation->id,
                'customer_id' => $quotation->customer_id,
                'po_date' => $data['po_date'],
                'expected_delivery_date' => $data['expected_delivery_date'] ?? null,
                'attachment_path' => $request->file('attachment')?->store('po_customers', 'public'),
                'status' => 'OPEN',
            ]);
            foreach ($quotation->items as $item) {
                PoCustomerItem::create([
                    'po_customer_id' => $po->id,
                    'product_id' => $item->product_id,
                    'qty' => $item->qty,
                    'delivered_qty' => 0,
                    'hpp' => $item->hpp,
                    'jis_amount' => $item->jis_amount,
                    'margin' => $item->margin,
                    'selling_price' => $item->selling_price,
                ]);
            }
        });

        return redirect()->route('po-customers.index')->with('ok', 'PO Customer dibuat dari quotation.');
    }

    public function pdf(Quotation $quotation)
    {
        // PDF ini untuk customer: tanpa HPP, JIS, atau margin.
        $quotation->load(['customer', 'items.product']);

        return Pdf::loadView('quotations.pdf', compact('quotation'))
            ->setPaper('a4')->stream(str_replace('/', '-', $quotation->quote_number).'.pdf');
    }

    private function ensureConvertible(Quotation $quotation): void
    {
        abort_unless($quotation->status === 'APPROVED', 403, 'Hanya quotation APPROVED yang bisa dikonversi.');
        abort_if(PoCustomer::where('quotation_id', $quotation->id)->exists(), 403, 'Quotation ini sudah dikonversi ke PO.');
    }

    private function validateRequest(Request $request): array
    {
        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.margin' => 'required|numeric|min:0',
        ]);

        return $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'quote_date' => 'required|date',
            'valid_until' => 'nullable|date|after_or_equal:quote_date',
            'notes' => 'nullable|string',
        ]);
    }

    // Harga dihitung ulang di server: HPP dari master, JIS otomatis, harga sebelumnya dilampirkan.
    private function saveItems(Quotation $quotation, Request $request): void
    {
        $products = Product::whereIn('id', collect($request->items)->pluck('product_id'))->get()->keyBy('id');

        foreach ($request->items as $row) {
            $quotation->items()->create($this->pricing->buildItem(
                $products[$row['product_id']],
                (int) $row['qty'],
                (float) $row['margin'],
                (int) $quotation->customer_id,
                $quotation->id,
            ));
        }
    }

    private function formData(Quotation $quotation, $items): array
    {
        return [
            'quotation' => $quotation,
            'items' => $items,
            'customers' => Customer::orderBy('name')->get(),
            'products' => Product::orderBy('name')->get(),
            'showHpp' => auth()->user()->hasAnyRole(['owner', 'purchasing']),
        ];
    }
}
