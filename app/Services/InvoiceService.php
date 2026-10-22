<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\PurchaseOrder;
use App\Models\PaymentLog;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class InvoiceService
{
    /**
     * Generate Invoice Number
     * PPN:     {No}-PI|INV/{Supplier}/P/{Month}/{Year}
     * Non PPN: {No}-PI|INV/{Supplier}/{Month}/{Year}
     */
    public function generateNumber($type, $supplierCode, $isPpn = false)
    {
        $prefix = $type === 'PROFORMA' ? 'PI' : 'INV';
        $month = Carbon::now()->format('m');
        $year = Carbon::now()->format('Y');
        $romanMonth = $this->getRomanNumeral((int)$month);

        $lastInvoice = Invoice::whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->where('type', $type)
            ->orderBy('id', 'desc')
            ->first();

        $nextNo = 1;
        if ($lastInvoice) {
            $parts = explode('/', $lastInvoice->invoice_no);
            if (isset($parts[0])) {
                $noParts = explode('-', $parts[0]);
                $nextNo = (int)$noParts[0] + 1;
            }
        }

        // Generate sampai nomor benar-benar unik (format tetap sama)
        $maxAttempts = 1000;
        $attempts = 0;
        do {
            $formattedNo = str_pad($nextNo, 3, '0', STR_PAD_LEFT);
            $taxSegment = $isPpn ? '/P' : '';
            $candidate = "{$formattedNo}-{$prefix}/{$supplierCode}{$taxSegment}/{$romanMonth}/{$year}";
            $exists = Invoice::where('invoice_no', $candidate)->exists();
            if (!$exists) {
                return $candidate;
            }
            $nextNo++;
            $attempts++;
        } while ($attempts < $maxAttempts);

        return $candidate;
    }

    private function getRomanNumeral($month)
    {
        $map = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
                7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
        return $map[$month] ?? 'I';
    }

    /**
     * Create Proforma Invoice (DP request) from PO
     *
     * Proforma = Faktur sementara untuk tagih DP (uang muka)
     * User pilih persentase DP (misal 50%) atau nominal tertentu
     * grand_total = dp_amount + PPN atas dp_amount (jika PPN)
     */
    public function createProformaFromPO(PurchaseOrder $po, array $data)
    {
        return DB::transaction(function () use ($po, $data) {
            $invoiceNo = $data['invoice_no'] ?? $this->generateNumber('PROFORMA', $po->supplier->supplier_code ?? 'SUPP', $data['is_ppn'] ?? false);

            // Item subtotals
            $fullSubtotal = 0;
            foreach ($data['items'] as $itemData) {
                $fullSubtotal += (float)($itemData['qty'] ?? 0) * (float)($itemData['price'] ?? 0);
            }

            // Discount
            $discountPct = (float)($data['discount_percentage'] ?? 0);
            $discountAmt = (float)($data['discount_amount'] ?? 0);
            if (($data['discount_mode'] ?? 'nominal') === 'percentage' && $discountPct > 0) {
                $discountAmt = $fullSubtotal * $discountPct / 100;
            }
            $afterDiscount = $fullSubtotal - $discountAmt;

            // DP
            $dpPercentage = (float)($data['dp_percentage'] ?? 0);
            $dpAmount     = (float)($data['dp_amount'] ?? 0);
            if ($dpPercentage > 0) {
                $dpAmount = $afterDiscount * ($dpPercentage / 100);
            }
            if ($dpAmount <= 0) {
                $dpAmount     = $afterDiscount;
                $dpPercentage = 100;
            }

            // PPN on DP base
            $taxRateValue = (float)($data['tax_rate_value'] ?? 0);
            $isPpn        = $data['is_ppn'] ?? false;
            $taxOnDp      = $isPpn ? ($dpAmount * $taxRateValue / 100) : 0;

            // PPh23 on DP base
            $isPph23    = $data['is_pph23'] ?? false;
            $pph23Rate  = (float)($data['pph23_rate'] ?? 0);
            $pph23Amount = $isPph23 ? ($dpAmount * $pph23Rate / 100) : 0;

            // Grand Total = DP + PPN - PPh23
            $grandTotal = $dpAmount + $taxOnDp - $pph23Amount;

            $invoice = Invoice::create([
                'po_id'               => $po->id,
                'bank_account_id'     => $data['bank_account_id'] ?? null,
                'company_id'          => $data['company_id'] ?? null,
                'invoice_no'          => $invoiceNo,
                'type'                => 'PROFORMA',
                'dp_percentage'       => $dpPercentage,
                'dp_amount'           => $dpAmount,
                'discount_amount'     => $discountAmt,
                'discount_percentage' => $discountPct,
                'due_date'            => $data['due_date'] ?? null,
                'notes'               => $data['notes'] ?? null,
                'is_ppn'              => $isPpn,
                'tax_rate_value'      => $taxRateValue,
                'is_pph23'            => $isPph23,
                'pph23_rate'          => $pph23Rate,
                'pph23_amount'        => $pph23Amount,
                'grand_total'         => $grandTotal,
                'total_paid'          => 0,
                'unpaid_balance'      => $grandTotal,
            ]);

            foreach ($data['items'] as $itemData) {
                $qty      = (float)($itemData['qty'] ?? 0);
                $price    = (float)($itemData['price'] ?? 0);
                InvoiceItem::create([
                    'invoice_id'  => $invoice->id,
                    'description' => $itemData['description'] ?? '',
                    'netto'       => $itemData['netto'] ?? 0,
                    'qty'         => $qty,
                    'price'       => $price,
                    'subtotal'    => $qty * $price,
                ]);
            }

            return $invoice;
        });
    }

    /**
     * Create Final Invoice from PO
     *
     * Final = Faktur resmi/pelunasan
     * Grand total = subtotal items + PPN - total DP sudah masuk (dari Proforma yang terverifikasi)
     */
    public function createFinalFromPO(PurchaseOrder $po, array $data)
    {
        return DB::transaction(function () use ($po, $data) {
            $invoiceNo = $data['invoice_no'] ?? $this->generateNumber('FINAL', $po->supplier->supplier_code ?? 'SUPP', $data['is_ppn'] ?? false);

            $subtotal = 0;
            foreach ($data['items'] as $itemData) {
                $subtotal += (float)($itemData['qty'] ?? 0) * (float)($itemData['price'] ?? 0);
            }

            // Discount
            $discountPct = (float)($data['discount_percentage'] ?? 0);
            $discountAmt = (float)($data['discount_amount'] ?? 0);
            if (($data['discount_mode'] ?? 'nominal') === 'percentage' && $discountPct > 0) {
                $discountAmt = $subtotal * $discountPct / 100;
            }
            $afterDiscount = $subtotal - $discountAmt;

            // PPN
            $taxRateValue = (float)($data['tax_rate_value'] ?? 0);
            $isPpn        = $data['is_ppn'] ?? false;
            $taxAmount    = $isPpn ? ($afterDiscount * $taxRateValue / 100) : 0;

            // PPh23
            $isPph23     = $data['is_pph23'] ?? false;
            $pph23Rate   = (float)($data['pph23_rate'] ?? 0);
            $pph23Amount = $isPph23 ? ($afterDiscount * $pph23Rate / 100) : 0;

            // Grand Total = afterDiscount + PPN - PPh23
            $grandTotal    = $afterDiscount + $taxAmount - $pph23Amount;

            // Allocate DP only to the FIRST FINAL invoice for this PO.
            // Subsequent FINAL invoices do not receive DP.
            $hasExistingFinal = Invoice::where('po_id', $po->id)->where('type', 'FINAL')->exists();
            $totalDpPaid = $hasExistingFinal ? 0 : $this->getTotalDpPaidForPO($po->id);
            $unpaidBalance = max(0, $grandTotal - $totalDpPaid);

            $invoice = Invoice::create([
                'po_id'               => $po->id,
                'bank_account_id'     => $data['bank_account_id'] ?? null,
                'company_id'          => $data['company_id'] ?? null,
                'invoice_no'          => $invoiceNo,
                'type'                => 'FINAL',
                'dp_percentage'       => 0,
                'dp_amount'           => 0,
                'discount_amount'     => $discountAmt,
                'discount_percentage' => $discountPct,
                'due_date'            => $data['due_date'] ?? null,
                'notes'               => $data['notes'] ?? null,
                'is_ppn'              => $isPpn,
                'tax_rate_value'      => $taxRateValue,
                'is_pph23'            => $isPph23,
                'pph23_rate'          => $pph23Rate,
                'pph23_amount'        => $pph23Amount,
                'grand_total'         => $grandTotal,
                'total_paid'          => $totalDpPaid,
                'unpaid_balance'      => $unpaidBalance,
            ]);

            // Tutup semua PROFORMA milik PO ini jika disertakan ke FINAL
            if ($data['include_proformas'] ?? false) {
                Invoice::where('po_id', $po->id)
                    ->where('type', 'PROFORMA')
                    ->whereNull('closed_at')
                    ->update(['closed_at' => now(), 'final_invoice_id' => $invoice->id]);
            }

            foreach ($data['items'] as $itemData) {
                $qty   = (float)($itemData['qty'] ?? 0);
                $price = (float)($itemData['price'] ?? 0);
                InvoiceItem::create([
                    'invoice_id'  => $invoice->id,
                    'description' => $itemData['description'] ?? '',
                    'netto'       => $itemData['netto'] ?? 0,
                    'qty'         => $qty,
                    'price'       => $price,
                    'subtotal'    => $qty * $price,
                ]);
            }

            return $invoice;
        });
    }

    /**
     * Convert existing Proforma to Final Invoice
     */
    public function convertProformaToFinal(Invoice $proforma, array $data)
    {
        if ($proforma->type !== 'PROFORMA') {
            throw new \Exception("Hanya Proforma Invoice yang bisa dikonversi.");
        }

        return DB::transaction(function () use ($proforma, $data) {
            $po = $proforma->po;
            $invoiceNo = $data['invoice_no'] ?? $this->generateNumber('FINAL', $po->supplier->supplier_code ?? 'SUPP', $proforma->is_ppn);

            $grandTotal = 0;
            $itemsSource = (isset($data['items']) && !empty($data['items']))
                ? $data['items']
                : $proforma->items->toArray();

            $finalInvoice = Invoice::create([
                'po_id'            => $proforma->po_id,
                'bank_account_id'  => $proforma->bank_account_id,
                'company_id'       => $proforma->company_id,
                'tax_attribute_id' => $proforma->tax_attribute_id,
                'invoice_no'       => $invoiceNo,
                'type'             => 'FINAL',
                'dp_percentage'    => 0,
                'dp_amount'        => 0,
                'due_date'         => $data['due_date'] ?? null,
                'notes'            => $data['notes'] ?? null,
                'is_ppn'           => $proforma->is_ppn,
                'tax_rate_value'   => $proforma->tax_rate_value,
            ]);

            foreach ($itemsSource as $item) {
                $qty = (float)($item['qty'] ?? 0);
                $price = (float)($item['price'] ?? 0);
                $subtotal = $qty * $price;

                InvoiceItem::create([
                    'invoice_id'  => $finalInvoice->id,
                    'description' => $item['description'],
                    'netto'       => $item['netto'] ?? 0,
                    'qty'         => $qty,
                    'price'       => $price,
                    'subtotal'    => $subtotal,
                ]);
                $grandTotal += $subtotal;
            }

            if ($finalInvoice->is_ppn) {
                $taxAmount = ($grandTotal * $finalInvoice->tax_rate_value) / 100;
                $grandTotal += $taxAmount;
            }

            // Allocate DP only to the FIRST FINAL invoice for this PO.
            // Subsequent FINAL invoices do not receive DP.
            $hasExistingFinal = Invoice::where('po_id', $proforma->po_id)->where('type', 'FINAL')->exists();
            $totalDpPaid = $hasExistingFinal ? 0 : $this->getTotalDpPaidForPO($proforma->po_id);

            $finalInvoice->update([
                'grand_total'    => $grandTotal,
                'total_paid'     => $totalDpPaid,
                'unpaid_balance' => max(0, $grandTotal - $totalDpPaid),
            ]);

            if ($data['include_proformas'] ?? true) {
                Invoice::where('po_id', $proforma->po_id)
                    ->where('type', 'PROFORMA')
                    ->whereNull('closed_at')
                    ->update(['closed_at' => now(), 'final_invoice_id' => $finalInvoice->id]);
            }

            return $finalInvoice;
        });
    }

    /**
     * Get total verified DP payments from all Proforma invoices for a given PO
     */
    public function getTotalDpPaidForPO($poId)
    {
        $proformaIds = Invoice::where('po_id', $poId)
            ->where('type', 'PROFORMA')
            ->pluck('id');

        if ($proformaIds->isEmpty()) {
            return 0;
        }

        return PaymentLog::whereIn('invoice_id', $proformaIds)
            ->whereNotNull('verified_at')
            ->sum('amount_paid');
    }

    /**
     * Recalculate payment totals for an invoice
     */
    public function recalculatePayments(Invoice $invoice)
    {
        if ($invoice->type === 'FINAL') {
            // Direct payments untuk invoice ini
            $directPaid = PaymentLog::where('invoice_id', $invoice->id)
                ->whereNotNull('verified_at')
                ->sum('amount_paid');

            // DP dari proforma dialokasikan secara kronologis ke FINAL pertama, lalu kedua, dst.
            $totalDp = $this->getTotalDpPaidForPO($invoice->po_id);
            $allocatedDp = 0;
            $remainingDp = $totalDp;

            // Urutkan semua FINAL dari PO ini berdasarkan created_at
            $finals = Invoice::where('po_id', $invoice->po_id)
                ->where('type', 'FINAL')
                ->orderBy('created_at')
                ->orderBy('id')
                ->get();

            foreach ($finals as $fin) {
                $finDirect = PaymentLog::where('invoice_id', $fin->id)
                    ->whereNotNull('verified_at')
                    ->sum('amount_paid');
                $need = max(0, $fin->grand_total - $finDirect);
                $give = min((float) $remainingDp, (float) $need);
                $remainingDp -= $give;

                if ($fin->id === $invoice->id) {
                    $allocatedDp = $give;
                    break;
                }
            }

            $totalPaid = (float) $allocatedDp + (float) $directPaid;
        } else {
            // For Proforma, only count its own payments
            $totalPaid = PaymentLog::where('invoice_id', $invoice->id)
                ->whereNotNull('verified_at')
                ->sum('amount_paid');
        }

        $invoice->update([
            'total_paid'     => $totalPaid,
            'unpaid_balance' => max(0, $invoice->grand_total - $totalPaid),
        ]);

        return $invoice;
    }
}
