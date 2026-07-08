<?php

namespace App\Http\Controllers\Admin\Purchasing;

use App\Fpdf\ProcurementOrderPrintFpdf;
use App\Http\Controllers\Controller;
use App\Models\ProcurementOrder;

class ProcurementOrderPdfController extends Controller
{
    public function preview(ProcurementOrder $procurementOrder)
    {
        $po = $procurementOrder->load([
            'supplier',
            'createdBy',
            'items.uom',
            'items.ingredientTechnical',
            'items.packagingType',
            'additionalCosts',
        ]);

        $pdf = new ProcurementOrderPrintFpdf($po);
        $content = $pdf->build();

        return response($content, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $pdf->getFilename() . '"',
        ]);
    }
}
