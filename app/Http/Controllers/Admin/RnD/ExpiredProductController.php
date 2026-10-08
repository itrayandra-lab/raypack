<?php

namespace App\Http\Controllers\Admin\RnD;

use App\Http\Controllers\Controller;
use App\Models\ProductionItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Yajra\DataTables\Facades\DataTables;

class ExpiredProductController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(Auth::user()->can('view rnd expired products'), 403);

        if ($request->ajax()) {
            $query = ProductionItem::query()
                ->select([
                    't_production_items.*',
                    'p.production_no',
                    'p.product_id',
                    'p.formula_id',
                    'f.formula_no',
                    'prod.name as product_name',
                    'b.brand_name',
                    'p.netto',
                    'u.symbol as uom_symbol',
                ])
                ->from('t_production_items')
                ->join('t_production as p', 'p.id', '=', 't_production_items.production_id')
                ->leftJoin('t_formula as f', 'f.id', '=', 'p.formula_id')
                ->leftJoin('m_products as prod', 'prod.id', '=', 'p.product_id')
                ->leftJoin('m_brand as b', 'b.id', '=', 'prod.brand_id')
                ->leftJoin('m_uom as u', 'u.id', '=', 'p.uom_id')
                ->orderByDesc('t_production_items.created_at');

            $filter = $request->get('filter', 'all');
            if ($filter === 'belum') {
                $query->whereNull('t_production_items.expired_date');
            } elseif ($filter === 'sudah') {
                $query->whereNotNull('t_production_items.expired_date');
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('produk', function ($pi) {
                    $name = ($pi->brand_name ? $pi->brand_name . ' ' : '') . ($pi->product_name ?? '-');
                    $netto = (float) ($pi->netto ?? 0);
                    $fmt = $netto == (int) $netto
                        ? number_format($netto, 0, ',', '.')
                        : rtrim(rtrim(number_format($netto, 3, ',', '.'), '0'), ',');
                    $uom = $pi->uom_symbol ?? 'gr';
                    return '<strong>' . e($name) . ' ' . $fmt . ' ' . $uom . '</strong>';
                })
                ->addColumn('no_formulasi', function ($pi) {
                    return $pi->formula_no ?: '-';
                })
                ->addColumn('production_date', function ($pi) {
                    return $pi->production_date ? date('d/m/Y', strtotime($pi->production_date)) : '-';
                })
                ->addColumn('expired_date_display', function ($pi) {
                    if ($pi->expired_date) {
                        $d = \Carbon\Carbon::parse($pi->expired_date);
                        return '<span class="label label-success">' . $d->format('m/y') . '</span>';
                    }
                    return '<span class="label label-danger">Belum Diisi</span>';
                })
                ->addColumn('action', function ($pi) {
                    $canEdit = Auth::user()->can('edit rnd expired products');
                    if (!$canEdit) {
                        return '';
                    }
                    $expired = $pi->expired_date ? \Carbon\Carbon::parse($pi->expired_date)->format('Y-m') : '';
                    $label = $pi->expired_date ? 'Edit' : 'Input';
                    return '<button type="button" class="btn btn-xs btn-primary btn-input-expired" '
                        . 'data-item-id="' . $pi->id . '" '
                        . 'data-batch="' . e($pi->batch_no) . '" '
                        . 'data-produk="' . e(($pi->brand_name ? $pi->brand_name . ' ' : '') . ($pi->product_name ?? '-')) . '" '
                        . 'data-expired="' . $expired . '">'
                        . '<i class="fa fa-calendar"></i> ' . $label . '</button>';
                })
                ->rawColumns(['produk', 'expired_date_display', 'action'])
                ->filterColumn('no_formulasi', function ($query, $keyword) {
                    $query->where('f.formula_no', 'like', "%{$keyword}%");
                })
                ->filterColumn('produk', function ($query, $keyword) {
                    $query->where(function ($q) use ($keyword) {
                        $q->where('prod.name', 'like', "%{$keyword}%")
                            ->orWhere('b.brand_name', 'like', "%{$keyword}%");
                    });
                })
                ->make(true);
        }

        $totalCount = ProductionItem::count();
        $belumCount = ProductionItem::whereNull('expired_date')->count();
        $sudahCount = ProductionItem::whereNotNull('expired_date')->count();

        $page = 'Expired Product';
        return view('pages.admin.rnd.expired_product.index', compact('page', 'totalCount', 'belumCount', 'sudahCount'));
    }

    public function update(Request $request, ProductionItem $item)
    {
        abort_unless(Auth::user()->can('edit rnd expired products'), 403);

        $request->validate([
            'expired_date' => 'required|date_format:Y-m',
        ]);

        // Simpan sebagai tanggal 1 bulan tersebut
        $date = \Carbon\Carbon::createFromFormat('Y-m', $request->expired_date)->startOfMonth();

        $item->update([
            'expired_date' => $date,
        ]);

        // Sync expired_date ke t_stock yang sudah terkirim ke Gudang Ruahan
        \App\Models\Stock::where('batch_number', $item->batch_no)
            ->where('warehouses_category', 'Gudang Ruahan')
            ->update(['expiry_date' => $date]);

        return redirect()->route('expired-products.index')
            ->with('success', 'Expired Date batch ' . $item->batch_no . ' berhasil diperbarui: ' . $date->format('m/y'));
    }

    private function baseQuery(?string $filter = null)
    {
        $query = ProductionItem::query()
            ->select([
                't_production_items.*',
                'p.production_no',
                'p.product_id',
                'p.formula_id',
                'f.formula_no',
                'prod.name as product_name',
                'b.brand_name',
                'p.netto',
                'u.symbol as uom_symbol',
            ])
            ->from('t_production_items')
            ->join('t_production as p', 'p.id', '=', 't_production_items.production_id')
            ->leftJoin('t_formula as f', 'f.id', '=', 'p.formula_id')
            ->leftJoin('m_products as prod', 'prod.id', '=', 'p.product_id')
            ->leftJoin('m_brand as b', 'b.id', '=', 'prod.brand_id')
            ->leftJoin('m_uom as u', 'u.id', '=', 'p.uom_id')
            ->orderByDesc('t_production_items.created_at');

        if ($filter === 'belum') {
            $query->whereNull('t_production_items.expired_date');
        } elseif ($filter === 'sudah') {
            $query->whereNotNull('t_production_items.expired_date');
        }

        return $query;
    }

    public function export(Request $request)
    {
        abort_unless(Auth::user()->can('view rnd expired products'), 403);

        $filter = $request->get('filter', 'all');
        $items = $this->baseQuery($filter)->get();

        if ($items->isEmpty()) {
            return redirect()->route('expired-products.index')->with('error', 'Tidak ada data untuk diexport.');
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Expired Products');

        $headers = ['No', 'Nama Produk', 'No Batch', 'Expired Date'];
        $cols = ['A', 'B', 'C', 'D'];

        foreach ($headers as $i => $h) {
            $cell = $cols[$i] . '1';
            $sheet->setCellValue($cell, $h);
            $sheet->getStyle($cell)->getFont()->setBold(true);
            $sheet->getStyle($cell)->getFont()->getColor()->setARGB('FFFFFFFF');
            $sheet->getStyle($cell)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF337AB7');
            $sheet->getStyle($cell)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle($cell)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        }

        $row = 2;
        foreach ($items as $index => $pi) {
            $name = ($pi->brand_name ? $pi->brand_name . ' ' : '') . ($pi->product_name ?? '-');
            $netto = (float) ($pi->netto ?? 0);
            $fmt = $netto == (int) $netto
                ? number_format($netto, 0, ',', '.')
                : rtrim(rtrim(number_format($netto, 3, ',', '.'), '0'), ',');
            $uom = $pi->uom_symbol ?? 'gr';
            $productLabel = trim($name . ' ' . $fmt . ' ' . $uom);

            $expired = $pi->expired_date ? Carbon::parse($pi->expired_date)->format('m/Y') : '';

            $sheet->setCellValue('A' . $row, $index + 1);
            $sheet->setCellValue('B' . $row, $productLabel);
            $sheet->setCellValueExplicit('C' . $row, (string) $pi->batch_no, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('D' . $row, (string) $expired, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $row++;
        }

        foreach ($cols as $c) {
            $sheet->getColumnDimension($c)->setAutoSize(true);
        }
        $sheet->setAutoFilter('A1:D' . ($row - 1));
        $sheet->getStyle('A1:D' . ($row - 1))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->freezePane('A2');

        // Baris petunjuk pengisian untuk import kembali (opsional, diabaikan saat import)
        // Tidak ditambahkan agar file bersih, cukup 3 kolom data sesuai permintaan.

        $writer = new Xlsx($spreadsheet);
        $filename = 'Expired_Products_' . date('Ymd_His') . '.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function import(Request $request)
    {
        abort_unless(Auth::user()->can('edit rnd expired products'), 403);

        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ]);

        $spreadsheet = IOFactory::load($request->file('file')->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray();

        if (count($rows) < 2) {
            return back()->with('error', 'File kosong atau tidak ada data.');
        }

        $updated = 0;
        $skipped = 0;
        $errors = [];

        foreach ($rows as $idx => $row) {
            if ($idx === 0) {
                continue; // header: No | Nama Produk | No Batch | Expired Date
            }

            $rowNo = $idx + 1;
            // Kolom: A=No, B=Nama Produk, C=No Batch, D=Expired Date
            $batchNo = trim((string) ($row[2] ?? ''));
            $expiredRaw = trim((string) ($row[3] ?? ''));

            if ($batchNo === '' && $expiredRaw === '') {
                continue; // baris kosong
            }

            if ($batchNo === '') {
                $skipped++;
                $errors[] = "Baris {$rowNo}: No Batch kosong.";
                continue;
            }

            if ($expiredRaw === '') {
                $skipped++;
                $errors[] = "Baris {$rowNo} (batch {$batchNo}): Expired Date kosong, dilewati.";
                continue;
            }

            $date = $this->parseExpiredDate($expiredRaw);
            if (!$date) {
                $skipped++;
                $errors[] = "Baris {$rowNo} (batch {$batchNo}): format Expired Date '{$expiredRaw}' tidak valid. Gunakan MM/YYYY (contoh: 07/2026) atau YYYY-MM.";
                continue;
            }

            $item = ProductionItem::where('batch_no', $batchNo)->first();
            if (!$item) {
                $skipped++;
                $errors[] = "Baris {$rowNo}: batch '{$batchNo}' tidak ditemukan.";
                continue;
            }

            $item->update(['expired_date' => $date]);

            // Sync expired_date ke t_stock yang sudah terkirim ke Gudang Ruahan (sama seperti update manual)
            \App\Models\Stock::where('batch_number', $item->batch_no)
                ->where('warehouses_category', 'Gudang Ruahan')
                ->update(['expiry_date' => $date]);

            $updated++;
        }

        $message = "Import selesai: {$updated} data diperbarui" . ($skipped > 0 ? ", {$skipped} dilewati." : ".");
        if (!empty($errors)) {
            // Batasi agar session tidak terlalu besar
            $message .= ' ' . implode(' ', array_slice($errors, 0, 10));
            if (count($errors) > 10) {
                $message .= ' ... dan ' . (count($errors) - 10) . ' baris lainnya.';
            }
        }

        return redirect()->route('expired-products.index')
            ->with($updated > 0 ? 'success' : 'error', $message);
    }

    /**
     * Parse input expired date fleksibel:
     * - MM/YYYY, MM-YYYY, MM YYYY (07/2026)
     * - YYYY-MM, YYYY/MM (2026-07)
     * - m/y display (7/26)
     * - Excel date serial / DateTime object
     * Return Carbon startOfMonth atau null.
     */
    private function parseExpiredDate($value): ?Carbon
    {
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->startOfMonth();
        }

        if (is_numeric($value)) {
            try {
                // Kemungkinan Excel serial date
                $dt = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $value);
                return Carbon::instance($dt)->startOfMonth();
            } catch (\Throwable $e) {
                return null;
            }
        }

        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        // Normalisasi separator
        $normalized = str_replace(['.', ' ', '-'], '/', $value);
        $normalized = preg_replace('#/+#', '/', $normalized);

        $formats = ['m/Y', 'n/Y', 'm/y', 'n/y', 'Y/m'];
        foreach ($formats as $fmt) {
            try {
                $dt = Carbon::createFromFormat($fmt, $normalized);
                if ($dt) {
                    // Koreksi tahun 2 digit (Carbon sudah handle, pastikan 2000-an)
                    return $dt->startOfMonth();
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        // Coba format YYYY-MM asli
        foreach (['Y-m', 'Y/m'] as $fmt) {
            try {
                $dt = Carbon::createFromFormat($fmt, trim((string) $value));
                if ($dt) {
                    return $dt->startOfMonth();
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        // Terakhir: strtotime fallback, ambil bulan-nya saja
        try {
            $dt = Carbon::parse($value);
            return $dt->startOfMonth();
        } catch (\Throwable $e) {
            return null;
        }
    }
}
