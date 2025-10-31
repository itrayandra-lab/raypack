<?php

namespace App\Http\Controllers\Admin;

use App\Models\BatchPpic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use App\Models\CheckNoBatch;
use Illuminate\Bus\Batch;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Yajra\DataTables\Facades\DataTables;

class PpicController extends Controller
{
    # List PO from Google Sheet
    public function list_po(Request $request)
    {
        if ($request->ajax()) {
            if ($request->query('refresh')) {
                Cache::forget('google_sheet_list_po_' . Auth::id());
            }

            $userId = Auth::id();
            if (!$userId) {
                return response()->json(['error' => 'User not authenticated'], 401);
            }

            $cacheKey = 'google_sheet_list_po_' . $userId;
            $url = env('GOOGLE_SHEET_LIST_PO');
            if (!$url) {
                return response()->json(['error' => 'Configuration error'], 500);
            }

            $query = Cache::remember($cacheKey, 3600, function () use ($url) {
                try {
                    $response = Http::timeout(30)->retry(3, 1000)->get($url);

                    if ($response->successful()) {
                        $data = $response->json();
                        if (empty($data)) {
                            Log::warning('Google Sheet API returned empty data');
                        }
                        return $data;
                    }

                    return [];
                } catch (\Exception $e) {
                    Log::error('Google Sheet API request exception', [
                        'error' => $e->getMessage(),
                        'url' => $url,
                    ]);
                    return [];
                }
            });

            if (!empty($query)) {
                return DataTables::of($query)
                    ->addIndexColumn()
                    ->addColumn('No PO', function ($row) {
                        return $row['No PO'] ?? '-';
                    })
                    ->addColumn('Customer', function ($row) {
                        return $row['Customer'] ?? '-';
                    })
                    ->addColumn('Nama Product', function ($row) {
                        return $row['Nama Product'] ?? '-';
                    })
                    ->addColumn('Netto', function ($row) {
                        return isset($row['Netto'], $row['Satuan']) ? $row['Netto'] . ' ' . $row['Satuan'] : '-';
                    })
                    ->addColumn('QTY', function ($row) {
                        return $row['QTY'] ?? '-';
                    })
                    ->addColumn('No Formulasi', function ($row) {
                        return $row['No Formulasi'] ?? '-';
                    })
                    ->addColumn('Tanggal PO', function ($row) {
                        return isset($row['Tanggal PO']) ? date('d-m-Y H:i:s', strtotime($row['Tanggal PO'])) : '-';
                    })
                    ->addColumn('Status', function ($row) {
                        return $row['Status'] ?? '-';
                    })
                    ->rawColumns(['Netto', 'Status'])
                    ->make(true);
            }

            return response()->json(['error' => 'Failed to fetch data'], 500);
        }

        return view('pages.admin.ppic.list_po', [
            'page' => 'List PO',
        ]);
    }

    # Clear cache and refresh data
    public function sync_data(Request $request)
    {
        $userId = Auth::id();
        $cacheKey = 'google_sheet_list_po_' . $userId;
        Cache::forget($cacheKey);
        return response()->json(['success' => 'Cache cleared, data will be refreshed on next load.']);
    }

    # Batch Management view
    public function batch(Request $request)
    {
        $data = [
            'page' => 'Batch Management',
            'machineList' => DB::table('machines')->get(),
        ];

        if ($request->ajax()) {
                $data = BatchPpic::with('machine')
                    ->orderBy('created_at', 'desc')
                    ->get();

                return DataTables::of($data)
                    ->addIndexColumn()
                    ->editColumn('netto', fn($row) => "{$row->netto} ml")
                    ->addColumn('mesin_mixing', fn($row) => $row->machine->name . ' ' . $row->machine->limit . ' ' . $row->machine->unit ?? '-')
                    ->make(true);
            }

        return view('pages.admin.ppic.batch',$data);
    }

    # Fetch formulation details from Google Sheet
    public function formulation(Request $request)
    {
        $noFormulasi = $request->query('no_formulasi');
        if (!$noFormulasi) {
            return response()->json(['error' => 'No Formulasi is required'], 400);
        }

        $userId = Auth::id();
        if (!$userId) {
            return response()->json(['error' => 'User not authenticated'], 401);
        }

        $cacheKey = 'google_sheet_formulation_' . $userId . '_' . $noFormulasi;
        $url = env('GOOGLE_SHEET_LIST_FORMULASI');
        if (!$url) {
            return response()->json(['error' => 'Configuration error'], 500);
        }

        $query = Cache::remember($cacheKey, 3600, function () use ($url, $noFormulasi) {
            try {
                $response = Http::timeout(30)->retry(3, 1000)->get($url);
                if ($response->successful()) {
                    $data = $response->json();
                    if (empty($data)) {
                        return [];
                    }
                    $filteredData = array_filter($data, function ($item) use ($noFormulasi) {
                        return isset($item['No Formulasi']) && $item['No Formulasi'] === $noFormulasi;
                    });
                    return array_values($filteredData);
                }

                return [];
            } catch (\Exception $e) {
                Log::error('Google Sheet Formulation API request exception', [
                    'error' => $e->getMessage(),
                    'url' => $url,
                ]);
                return [];
            }
        });

        return response()->json(['data' => $query]);
    }

   public function generateNumber(Request $request)
    {
        $batchCode = $request->input('batch_code', null);

        if (!$batchCode || !preg_match('/^\d{4}$/', $batchCode)) {
            return response()->json([
                'success' => false,
                'message' => 'Format batch code tidak valid. Harus 4 digit (contoh: 1025).'
            ], 400);
        }

        $month = (int) substr($batchCode, 0, 2);
        $day   = (int) substr($batchCode, 2, 2);

        if ($month < 1 || $month > 12) {
            return response()->json([
                'success' => false,
                'message' => '2 digit awal batch code bukan bulan yang valid (01–12).'
            ], 400);
        }

        if ($day < 1 || $day > 31) {
            return response()->json([
                'success' => false,
                'message' => '2 digit setelah bulan bukan tanggal yang valid (01–31).'
            ], 400);
        }

        $latestBatch = CheckNoBatch::where('batch_code', 'like', $batchCode . '%')
            ->orderBy('batch_code', 'desc')
            ->first();

        $finalBatch = null;

        if ($latestBatch) {
            $parts = explode(' ', $latestBatch->batch_code);
            $prefix = $parts[0]; 
            $lastNumber = isset($parts[1]) ? (int)$parts[1] : 0;

            $nextNumber = $lastNumber + 1;
            $formattedNext = sprintf('%04d', $nextNumber);

            $finalBatch = "{$prefix} {$formattedNext}";

        } else {
            $finalBatch = "{$batchCode} 0001";
        }

        // Simpan ke database
        CheckNoBatch::create([
            'batch_code' => $finalBatch
        ]);

        return response()->json([
            'success' => true,
            'batch_number' => $finalBatch,
        ]);
    }

    public function deleteNumber(Request $request)
    {
        $batchCode = $request->input('batch_code');

        if (!$batchCode) {
            return response()->json([
                'success' => false,
                'message' => 'Batch code tidak boleh kosong.'
            ], 400);
        }

        $deleted = CheckNoBatch::where('batch_code', $batchCode)->delete();

        if ($deleted) {
            Log::info('Batch dihapus', ['batch_code' => $batchCode]);
            return response()->json([
                'success' => true,
                'message' => "Batch {$batchCode} berhasil dihapus."
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Batch tidak ditemukan di database.'
        ], 404);
    }


    #sacve batch
    public function save_batch(Request $request)
    {
        $batches = $request->input('batches', []);
        
        Log::info('Menerima request penyimpanan batch', [
            'batches_count' => count($batches),
            'sample_batch' => !empty($batches) ? $batches[0] : null
        ]);

        if (empty($batches)) {
            return response()->json([
                'success' => false,
                'message' => 'Data batch kosong'
            ], 400);
        }

        $poNumbers = array_unique(array_column($batches, 'po_number'));
        if (count($poNumbers) !== 1) {
            return response()->json([
                'success' => false,
                'message' => 'Semua batch harus dari PO yang sama.'
            ], 400);
        }

        $lotCount = count($batches); 

        try {
            DB::beginTransaction();

            foreach ($batches as $batch) {
                BatchPpic::create([
                    'batch_code'       => $batch['batch_code'] ?? null,
                    'po_number'        => $batch['po_number'] ?? null,
                    'product_name'     => $batch['product_name'] ?? null,
                    'netto'            => $batch['netto'] ?? null,
                    'formulation'      => $batch['formulation'] ?? null,
                    'po_qty'           => $batch['po_qty'] ?? 0,
                    'production_qty'   => $batch['production_qty'] ?? 0,
                    'addition'         => $batch['addition'] ?? 0,
                    'total_production' => $batch['total_production'] ?? ($batch['production_qty'] ?? 0),
                    'machine_id'       => $batch['machine_id'] ?? null,
                    'lot_count'        => $lotCount,
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Batch berhasil disimpan. Total lot: {$lotCount}"
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error saving batch:', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan batch: ' . $e->getMessage()
            ], 500);
        }
    }

    #-------------- Penimbangan --------------#

    #penimbangan 
    public function weighing(Request $request)
    {
        $batch = BatchPpic::orderBy('id', 'desc')->get();
        return view('pages.admin.ppic.weighing', [
            'page' => 'Penimbangan',
            'batches' => $batch
        ]);
    }

    public function CodeBatchFetch(Request $request) {
        $batch = BatchPpic::orderBy('id', 'desc')->where('po_number', $request->po_number)->get();
        return response()->json([
            'message' => 'Success',
            'batch' => $batch
        ]);
    }

}