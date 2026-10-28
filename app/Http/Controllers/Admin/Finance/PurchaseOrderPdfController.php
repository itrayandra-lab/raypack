<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Fpdf\PurchaseOrderPrint2Fpdf;
use App\Fpdf\PurchaseOrderPrintFpdf;
use App\Models\PurchaseOrder;

class PurchaseOrderPdfController extends Controller
{
    public function preview($id)
    {
        $po = PurchaseOrder::with([
            'items.product.brand',
            'items.product.formulation',
            'items.formula',
            'items.uom',
            'items.ingredient',
            'items.packaging',
            'items.brand',
            'items.purchaseOrder.category',
            'customer.salesPic',
            'supplier',
            'brand',
            'statusOrder',
            'currency',
            'category',
            'creator',
            'poSource',
            'signoffs.signedBy',
        ])->findOrFail($id);

        $pdf = new PurchaseOrderPrintFpdf($po);
        $output = $pdf->build();
        $filename = $pdf->getFilename();

        return response($output)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="' . $filename . '"');
    }

    public function preview_2($id)
    {
        $po = PurchaseOrder::with([
            'items.product.brand',
            'items.product.formulation',
            'items.formula',
            'items.uom',
            'items.ingredient',
            'items.packaging',
            'items.brand',
            'items.purchaseOrder.category',
            'customer',
            'supplier',
            'brand',
            'statusOrder',
            'currency',
            'category',
            'creator',
            'poSource',
            'signoffs.signedBy',
        ])->findOrFail($id);

        $pdf = new PurchaseOrderPrint2Fpdf($po);
        $output = $pdf->build();
        $filename = $pdf->getFilename();

        return response($output)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="' . $filename . '"');
    }
}
