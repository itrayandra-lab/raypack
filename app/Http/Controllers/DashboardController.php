<?php

namespace App\Http\Controllers;

use App\Models\DeliveryOrder;
use App\Models\Invoice;
use App\Models\PoCustomer;
use App\Models\PoSupplier;
use App\Models\Product;
use App\Models\Quotation;
use App\Services\ReportingService;
use App\Services\StockService;
use App\Services\WorkflowService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, WorkflowService $workflow, ReportingService $reports, StockService $stockService)
    {
        Invoice::syncOverdue();
        $user = $request->user();
        $sees = fn (?string $permission) => $permission === null || $user->can($permission);
        $count = fn (string $model, array $statuses) => $model::whereIn('status', $statuses)->count();

        // Angka utama mengikuti peran; yang tidak berhak tidak dihitung sama sekali.
        $kpis = [];
        $trend = collect();
        if ($sees('invoices.view')) {
            $from = now()->startOfMonth()->subMonths(5);
            $byMonth = Invoice::where('invoice_date', '>=', $from)->get(['invoice_date', 'subtotal'])
                ->groupBy(fn ($i) => $i->invoice_date->format('Y-m'))->map(fn ($g) => (float) $g->sum('subtotal'));
            $trend = collect(range(0, 5))->map(function ($i) use ($from, $byMonth) {
                $month = $from->copy()->addMonths($i);

                return ['label' => $month->translatedFormat('M'), 'name' => $month->translatedFormat('F Y'), 'value' => $byMonth[$month->format('Y-m')] ?? 0.0];
            });
            $open = Invoice::where('payment_status', '!=', 'PAID')->get(['total_amount', 'paid_amount', 'due_date']);
            $late = $open->filter(fn ($i) => $i->due_date->lt(today()));
            $kpis[] = ['Omzet bulan ini', rp($trend->last()['value']), 'Sebelum PPN', route('invoices.index'), false];
            $kpis[] = ['Piutang belum dibayar', rp($open->sum(fn ($i) => $i->remainingAmount())),
                $late->isEmpty() ? $open->count().' invoice, belum ada yang telat' : $late->count().' telat · '.rp($late->sum(fn ($i) => $i->remainingAmount())),
                route('invoices.index'), $late->isNotEmpty()];
        }
        if ($sees('reports.view')) {
            $profit = $reports->profit(now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString())->sum('laba');
            $debts = $reports->payables();
            $kpis[] = ['Laba bersih bulan ini', rp($profit), 'Omzet − HPP − JIS', route('reports.profit'), $profit < 0];
            $kpis[] = ['Hutang ke supplier', rp($debts->sum('remaining_idr')), $debts->count().' PO belum lunas', route('reports.payables'), false];
        }

        $stock = $stockService->summary();
        $short = $stock->filter(fn ($s) => $s['available'] < 0)->sortBy('available')->take(5);
        $names = Product::whereIn('id', $short->keys())->pluck('name', 'id');

        $pipeline = collect([
            ['quotations.manage', 'Quotation menunggu', fn () => Quotation::where('status', 'SENT')->notSuperseded()->count(), ['quotations.index', ['status' => 'SENT']]],
            [null, 'PO Customer aktif', fn () => $count(PoCustomer::class, ['OPEN', 'PARTIAL_DELIVERED']), ['po-customers.index', []]],
            ['po-suppliers.view', 'PO Supplier dipesan', fn () => $count(PoSupplier::class, ['ORDERED']), ['po-suppliers.index', ['status' => 'ORDERED']]],
            ['delivery.view', 'Surat Jalan berjalan', fn () => $count(DeliveryOrder::class, ['DRAFT', 'SHIPPED']), ['delivery-orders.index', []]],
            ['invoices.view', 'Invoice belum lunas', fn () => Invoice::where('payment_status', '!=', 'PAID')->count(), ['invoices.index', []]],
        ])->filter(fn ($p) => $sees($p[0]))->map(fn ($p) => [$p[1], $p[2](), route(...$p[3])])->values();

        if ($kpis === []) {
            // Tanpa izin angka uang (mis. Purchasing): jumlah dokumen, hanya yang boleh dibuka.
            $kpis = [['PO Customer aktif', $count(PoCustomer::class, ['OPEN', 'PARTIAL_DELIVERED']), 'Pesanan yang perlu dipenuhi', route('po-customers.index'), false]];
            if ($sees('po-suppliers.view')) {
                $kpis[] = ['PO Supplier dipesan', $count(PoSupplier::class, ['ORDERED']), 'Menunggu barang', route('po-suppliers.index', ['status' => 'ORDERED']), false];
                $kpis[] = ['PO Supplier draft', $count(PoSupplier::class, ['DRAFT']), 'Belum dikirim ke supplier', route('po-suppliers.index', ['status' => 'DRAFT']), false];
            }
            $kpis[] = ['Produk kurang stok', $stock->where('available', '<', 0)->count(), 'Perlu dipesan', route('stock.index', ['kurang' => 1]), $short->isNotEmpty()];
        }

        return view('dashboard', [
            'kpis' => $kpis,
            'trend' => $trend,
            'pipeline' => $pipeline,
            'short' => $short->map(fn ($s, $id) => ['id' => $id, 'name' => $names[$id] ?? '—', 'available' => $s['available']])->values(),
            'tasks' => $workflow->tasks($user),
        ]);
    }
}
