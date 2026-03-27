<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\PaymentLog;
use App\Services\InvoiceService;

$log = PaymentLog::find(1);
if ($log) {
    $log->update(['verified_at' => now()]);
    (new InvoiceService)->recalculatePayments($log->invoice);
    echo "Log #1 Verified and Invoice #" . $log->invoice_id . " recalculated.\n";
} else {
    echo "Log #1 not found.\n";
}
