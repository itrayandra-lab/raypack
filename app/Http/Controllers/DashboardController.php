<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\PoCustomer;
use App\Models\PoSupplier;
use App\Models\Quotation;

class DashboardController extends Controller
{
    public function __invoke()
    {
        return view('dashboard', [
            'quotationsPending' => Quotation::where('status', 'SENT')->count(),
            'poOpen' => PoCustomer::whereIn('status', ['OPEN', 'PARTIAL_DELIVERED'])->count(),
            'poSupplierOrdered' => PoSupplier::where('status', 'ORDERED')->count(),
            'invoicesUnpaid' => Invoice::whereIn('payment_status', ['UNPAID', 'PARTIAL', 'OVERDUE'])->count(),
            'invoicesOverdue' => Invoice::where('payment_status', 'OVERDUE')->count(),
        ]);
    }
}
