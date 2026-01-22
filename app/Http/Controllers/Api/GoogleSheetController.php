<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GoogleSheetController extends Controller
{
    public function listPo(Request $request)
    {
        // optional: refresh cache
        if ($request->query('refresh')) {
            Cache::forget('google_sheet_list_po_public');
        }

        $url = "https://script.google.com/macros/s/AKfycbwrIA4jxRFDCxYLZOKgtFHc04PL0cyblmvBv5YitTIEvsbHJFSWh_47hBH-yy0EfxFKgg/exec";

        if (!$url) {
            return response()->json([
                'status' => false,
                'message' => 'GOOGLE_SHEET_LIST_PO belum diset'
            ], 500);
        }

        $cacheKey = 'google_sheet_list_po_public';

        $data = Cache::remember($cacheKey, 3600, function () use ($url) {
            try {
                $response = Http::timeout(30)
                    ->retry(3, 1000)
                    ->get($url);

                if ($response->successful()) {
                    return $response->json();
                }

                Log::error('Google Sheet API failed', [
                    'status' => $response->status()
                ]);

                return [];
            } catch (\Exception $e) {
                Log::error('Google Sheet API exception', [
                    'error' => $e->getMessage()
                ]);
                return [];
            }
        });

        return response()->json([
            'status' => true,
            'total' => count($data),
            'data' => $this->mapData($data),
        ]);
    }

    private function mapData(array $rows)
    {
        return collect($rows)->map(function ($row) {
            return [
                'no_po'          => $row['No PO'] ?? null,
                'customer'       => $row['Customer'] ?? null,
                'nama_product'   => $row['Nama Product'] ?? null,
                'netto'          => isset($row['Netto'], $row['Satuan'])
                                    ? $row['Netto'].' '.$row['Satuan']
                                    : null,
                'qty'            => $row['QTY'] ?? null,
                'no_formulasi'   => $row['No Formulasi'] ?? null,
                'tanggal_po'     => isset($row['Tanggal PO'])
                                    ? date('Y-m-d H:i:s', strtotime($row['Tanggal PO']))
                                    : null,
                'status'         => $row['Status'] ?? null,
            ];
        })->values();
    }
}
