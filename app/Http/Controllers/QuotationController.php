<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\PoCustomer;
use App\Models\PoCustomerItem;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\Setting;
use App\Services\DocumentNumberService;
use App\Services\QuotationPricingService;
use App\Support\PaymentSchedule;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuotationController extends Controller
{
    public function __construct(private QuotationPricingService $pricing) {}

    public function index(Request $request)
    {
        $quotations = Quotation::with('customer')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            // "Terkirim" hanya yang masih menunggu jawaban, bukan yang sudah direvisi.
            ->when($request->status === 'SENT', fn ($q) => $q->notSuperseded())
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('quote_number', 'like', "%$s%")
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%$s%"))))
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

        $quotation = DB::transaction(function () use ($request, $header) {
            $quotation = Quotation::create($header + [
                'quote_number' => DocumentNumberService::next('QT', Quotation::class, 'quote_number'),
                'status' => 'DRAFT',
                'revision_number' => 1,
                'created_by' => $request->user()->id,
            ]);
            $this->saveItems($quotation, $request);

            return $quotation;
        }, 3);

        return redirect()->route('quotations.show', $quotation)->with('ok', 'Quotation dibuat sebagai Draft.');
    }

    public function show(Quotation $quotation)
    {
        $quotation->load(['customer', 'items.product', 'parent', 'poCustomers', 'creator']);
        $newer = $this->newerRevision($quotation);

        return view('quotations.show', compact('quotation', 'newer'));
    }

    public function edit(Quotation $quotation)
    {
        abort_unless($quotation->status === 'DRAFT', 403, 'Hanya quotation Draft yang bisa diubah.');
        $quotation->load('items.product');

        return view('quotations.form', $this->formData($quotation, $quotation->items));
    }

    public function update(Request $request, Quotation $quotation)
    {
        abort_unless($quotation->status === 'DRAFT', 403, 'Hanya quotation Draft yang bisa diubah.');
        $header = $this->validateRequest($request);

        DB::transaction(function () use ($request, $quotation, $header) {
            $summary = fn () => $quotation->items()->with('product')->orderBy('id')->get()
                ->map(fn ($i) => "{$i->product->sku} {$i->qty} @ {$i->selling_price}".($i->is_option ? ' (opsi)' : ''))->implode('; ');
            $before = $summary();
            $quotation->update($header);
            $quotation->items()->delete();
            $this->saveItems($quotation, $request);
            $quotation->logChange('item', $before, $summary());
        });

        return redirect()->route('quotations.show', $quotation)->with('ok', 'Quotation diperbarui.');
    }

    public function destroy(Quotation $quotation)
    {
        abort_unless($quotation->status === 'DRAFT', 403, 'Hanya quotation Draft yang bisa dihapus.');
        $quotation->delete();

        return redirect()->route('quotations.index')->with('ok', 'Quotation dihapus.');
    }

    // DRAFT -> SENT: dikirim ke customer.
    public function send(Quotation $quotation)
    {
        if ($quotation->status !== 'DRAFT') {
            return back()->with('error', 'Hanya quotation Draft yang bisa dikirim.');
        }
        $quotation->update(['status' => 'SENT']);

        return back()->with('ok', 'Quotation ditandai terkirim.');
    }

    // SENT -> APPROVED. Margin di bawah standar hanya bisa disetujui Owner.
    public function approve(Request $request, Quotation $quotation)
    {
        if ($quotation->status !== 'SENT') {
            return back()->with('error', 'Quotation harus berstatus Terkirim.');
        }
        if ($newer = $this->newerRevision($quotation)) {
            return back()->with('error', "Sudah ada revisi yang lebih baru ({$newer->quote_number}). Setujui revisi tersebut.");
        }
        if ($quotation->valid_until?->isBefore(today())) {
            return back()->with('error', 'Masa berlaku quotation sudah lewat. Buat revisi dengan harga terbaru.');
        }
        $below = $quotation->items->contains(fn ($i) => $this->pricing->belowMinMargin((float) $i->margin));
        if ($below && ! $request->user()->can('quotations.approve-low')) {
            return back()->with('error', 'Ada margin di bawah standar, perlu persetujuan Owner.');
        }
        $quotation->update(['status' => 'APPROVED']);

        return back()->with('ok', 'Quotation disetujui.');
    }

    public function reject(Quotation $quotation)
    {
        if ($quotation->status !== 'SENT') {
            return back()->with('error', 'Quotation harus berstatus Terkirim.');
        }
        $quotation->update(['status' => 'REJECTED']);

        return back()->with('ok', 'Quotation ditolak.');
    }

    // Revisi: salin quotation ke DRAFT baru dengan revision_number + 1. Harga lama otomatis jadi pembanding.
    public function revise(Quotation $quotation)
    {
        abort_unless(in_array($quotation->status, ['SENT', 'REJECTED']), 403, 'Revisi hanya dari quotation Terkirim atau Ditolak.');
        if ($newer = $this->newerRevision($quotation)) {
            return redirect()->route('quotations.show', $newer)->with('error', 'Quotation ini sudah punya revisi yang lebih baru.');
        }
        $quotation->load('items.product');

        $new = DB::transaction(function () use ($quotation) {
            $new = Quotation::create([
                'quote_number' => DocumentNumberService::next('QT', Quotation::class, 'quote_number'),
                'customer_id' => $quotation->customer_id,
                'quote_date' => now()->toDateString(),
                // Masa berlaku yang sudah lewat tidak ikut disalin.
                'valid_until' => $quotation->valid_until?->isBefore(today()) ? null : $quotation->valid_until,
                'revision_number' => $quotation->revision_number + 1,
                'parent_quote_id' => $quotation->id,
                'status' => 'DRAFT',
                'notes' => $quotation->notes,
                'subject' => $quotation->subject,
                'terms' => $quotation->terms,
                'payment_schedule' => $quotation->payment_schedule,
                'created_by' => $quotation->created_by,
            ]);
            foreach ($quotation->items as $item) {
                $row = $this->pricing->buildItem($item->product, $item->qty, (float) $item->margin, $new->customer_id, $new->id);
                $new->items()->create($row + $item->only(['specification', 'note', 'is_option']));
            }

            return $new;
        }, 3);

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

        $po = DB::transaction(function () use ($request, $quotation, $data) {
            // Kunci quotation supaya klik ganda tidak membuat dua PO.
            Quotation::whereKey($quotation->id)->lockForUpdate()->first();
            $this->ensureConvertible($quotation);

            $po = PoCustomer::create([
                'po_number' => DocumentNumberService::next('POC', PoCustomer::class, 'po_number'),
                'customer_po_ref' => $data['customer_po_ref'],
                'quotation_id' => $quotation->id,
                'customer_id' => $quotation->customer_id,
                'po_date' => $data['po_date'],
                'expected_delivery_date' => $data['expected_delivery_date'] ?? null,
                'attachment_path' => $request->file('attachment')?->store('po_customers', 'local'),
                'status' => 'OPEN',
                'payment_schedule' => $quotation->payment_schedule,
            ]);
            foreach ($quotation->items->where('is_option', false) as $item) {
                PoCustomerItem::create([
                    'po_customer_id' => $po->id,
                    'product_id' => $item->product_id,
                    'qty' => $item->qty,
                    'delivered_qty' => 0,
                    'hpp' => $item->hpp,
                    'jis_amount' => $item->jis_amount,
                    'margin' => $item->margin,
                    'selling_price' => $item->selling_price,
                    'specification' => $item->specification,
                ]);
            }

            return $po;
        }, 3);

        return redirect()->route('po-customers.show', $po)->with('ok', 'PO Customer dibuat dari quotation.');
    }

    public function pdf(Quotation $quotation)
    {
        // PDF ini untuk customer: tanpa HPP, JIS, atau margin.
        $quotation->load(['customer', 'items.product', 'creator']);

        return Pdf::loadView('quotations.pdf', compact('quotation'))
            ->setPaper('a4')->stream(str_replace('/', '-', $quotation->quote_number).'.pdf');
    }

    // Harga penawaran terakhir, dipakai form quotation sebagai pembanding.
    public function previousPrice(Request $request)
    {
        $data = $request->validate([
            'customer_id' => 'required|integer',
            'product_id' => 'required|integer',
            'exclude' => 'nullable|integer',
        ]);
        $previous = $this->pricing->previousOffer((int) $data['customer_id'], (int) $data['product_id'], isset($data['exclude']) ? (int) $data['exclude'] : null);

        return response()->json($previous ? [
            'price' => (float) $previous->selling_price,
            'date' => $previous->quotation->quote_date->format('d/m/Y'),
        ] : null);
    }

    private function newerRevision(Quotation $quotation): ?Quotation
    {
        return Quotation::where('parent_quote_id', $quotation->id)->latest('id')->first();
    }

    private function ensureConvertible(Quotation $quotation): void
    {
        abort_unless($quotation->status === 'APPROVED', 403, 'Hanya quotation Disetujui yang bisa dikonversi.');
        abort_if(PoCustomer::where('quotation_id', $quotation->id)->where('status', '!=', 'CANCELLED')->exists(), 403, 'Quotation ini sudah dikonversi ke PO.');
    }

    private function validateRequest(Request $request): array
    {
        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.qty' => 'required|integer|min:1|max:10000000',
            'items.*.margin' => 'required|numeric|min:0|max:100000000',
            'items.*.specification' => 'nullable|string|max:1500',
            'items.*.note' => 'nullable|string|max:200',
        ]);
        if (collect($request->items)->every(fn ($row) => ! empty($row['is_option']))) {
            throw ValidationException::withMessages(['items' => 'Minimal satu item bukan opsi.']);
        }
        // Batas kolom nilai uang di database.
        $prices = Product::whereIn('id', collect($request->items)->pluck('product_id'))->pluck('last_hpp', 'id');
        $value = collect($request->items)->sum(fn ($r) => $r['qty'] * ((float) $prices[$r['product_id']] + (float) $r['margin']));
        if ($value > 1_000_000_000_000) {
            throw ValidationException::withMessages(['items' => 'Nilai penawaran terlalu besar, periksa qty dan margin.']);
        }

        $request->validate([
            'schedule' => 'nullable|array|max:6',
            'schedule.*.percent' => 'required|numeric|min:1|max:100',
            'schedule.*.label' => 'required|string|max:100',
        ], [], ['schedule.*.percent' => 'persentase termin', 'schedule.*.label' => 'keterangan termin']);
        $schedule = collect($request->input('schedule', []))
            ->map(fn ($t) => ['percent' => (float) $t['percent'], 'label' => $t['label']])->values()->all();
        if ($schedule && abs(array_sum(array_column($schedule, 'percent')) - 100) > 0.01) {
            throw ValidationException::withMessages(['schedule' => 'Total persentase termin pembayaran harus 100%.']);
        }

        return ['payment_schedule' => $schedule ?: null] + $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'quote_date' => 'required|date',
            'valid_until' => 'nullable|date|after_or_equal:quote_date',
            'notes' => 'nullable|string',
            'subject' => 'nullable|string|max:200',
            'terms' => 'nullable|string|max:2000',
        ]);
    }

    // Harga dihitung ulang di server: HPP dari master, JIS otomatis, harga sebelumnya dilampirkan.
    private function saveItems(Quotation $quotation, Request $request): void
    {
        $products = Product::whereIn('id', collect($request->items)->pluck('product_id'))->get()->keyBy('id');

        foreach ($request->items as $row) {
            $product = $products[$row['product_id']];
            $quotation->items()->create($this->pricing->buildItem(
                $product,
                (int) $row['qty'],
                (float) $row['margin'],
                (int) $quotation->customer_id,
                $quotation->id,
            ) + [
                // Spesifikasi disimpan per penawaran supaya tidak berubah saat master produk diubah.
                'specification' => ($row['specification'] ?? null) ?: $product->specification,
                'note' => $row['note'] ?? null,
                'is_option' => ! empty($row['is_option']),
            ]);
        }
    }

    private function formData(Quotation $quotation, $items): array
    {
        // Form hanya menerima harga dasar (HPP + JIS) untuk menghitung pratinjau harga jual.
        $products = Product::orderBy('name')->get()->map(fn (Product $p) => [
            'id' => $p->id,
            'sku' => $p->sku,
            'name' => $p->name,
            'origin' => $p->origin_type,
            'unit' => $p->unit,
            'moq' => $p->moq,
            'spec' => (string) $p->specification,
            'base' => (float) $p->last_hpp + $this->pricing->jisFor($p),
        ]);

        return [
            'quotation' => $quotation,
            'items' => $items,
            'customers' => Customer::orderBy('name')->get(),
            'products' => $products,
            'minMargin' => Setting::getNumber('min_margin'),
            'jisLokal' => Setting::getNumber('jis_lokal'),
            'jisImport' => Setting::getNumber('jis_import'),
            'defaultSchedule' => PaymentSchedule::DEFAULT,
            'defaultTerms' => Setting::get('quote_terms'),
        ];
    }
}
