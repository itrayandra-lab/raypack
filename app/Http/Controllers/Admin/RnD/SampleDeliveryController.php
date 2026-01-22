<?php

namespace App\Http\Controllers\Admin\RnD;

use App\Http\Controllers\Controller;
use App\Models\SampleDelivery;
use App\Models\SampleDeliveryItem;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Uom;
use App\Models\Formula;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;
use Codedge\Fpdf\Facades\Fpdf;

class SampleDeliveryController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $deliveries = SampleDelivery::with(['customer', 'sender', 'items'])
                ->select('t_sample_delivery.*')
                ->orderBy('created_at', 'desc'); // Latest first
            
            return DataTables::of($deliveries)
                ->addIndexColumn()
                ->addColumn('sj_info', function($row) {
                    return '
                        <div>
                            <a href="' . route('sample-deliveries.show', $row->id) . '" class="text-primary font-weight-bold">' . $row->sj_no . '</a><br>
                            <span class="text-muted">' . $row->formatted_delivery_date . '</span>
                        </div>
                    ';
                })
                ->addColumn('customer_info', function($row) {
                    return $row->customer ? $row->customer->nama_customer : '-';
                })
                ->addColumn('sender_info', function($row) {
                    return $row->sender ? $row->sender->name : '-';
                })
                ->addColumn('receiver_info', function($row) {
                    return $row->receiver_name;
                })
                ->addColumn('items_count', function($row) {
                    $count = $row->items->count();
                    return '<span class="badge badge-info">' . $count . ' Item</span>';
                })
                ->addColumn('status_info', function($row) {
                    $statusOptions = [
                        'draft' => 'Draft',
                        'sent' => 'Terkirim',
                        'received' => 'Diterima',
                        'cancelled' => 'Dibatalkan'
                    ];
                    
                    $dropdown = '<select class="form-control form-control-sm status-dropdown" data-id="' . $row->id . '">';
                    foreach ($statusOptions as $value => $label) {
                        $selected = $row->status_delivery === $value ? 'selected' : '';
                        $dropdown .= '<option value="' . $value . '" ' . $selected . '>' . $label . '</option>';
                    }
                    $dropdown .= '</select>';
                    
                    return $dropdown;
                })
                ->addColumn('action', function($row) {
                    $actions = '<div class="btn-group">';
                    
                    if ($row->status_delivery === 'draft') {
                        $actions .= '
                            <a href="' . route('sample-deliveries.edit', $row->id) . '" class="btn btn-warning btn-xs" title="Edit">
                                <i class="fa fa-edit"></i>
                            </a>
                            <button type="button" class="btn btn-danger btn-xs delete-delivery" data-id="'.$row->id.'" title="Hapus">
                                <i class="fa fa-trash"></i>
                            </button>';
                    }
                    
                    if (in_array($row->status_delivery, ['draft', 'sent'])) {
                        $actions .= '
                            <a href="' . route('sample-deliveries.print', $row->id) . '" class="btn btn-success btn-xs" title="Cetak SJS" target="_blank">
                                <i class="fa fa-print"></i>
                            </a>';
                    }
                    
                    $actions .= '</div>';
                    return $actions;
                })
                ->rawColumns(['sj_info', 'items_count', 'status_info', 'action'])
                ->make(true);
        }
        
        $page = 'Surat Jalan Sampel';
        return view('pages.admin.rnd.sample_delivery.index', compact('page'));
    }

    public function create()
    {
        $customers = Customer::all();
        $employees = Employee::with('division')->where('status', 'Active')->get();
        $uoms = Uom::all();
        
        // Get current user's employee data for auto-fill
        $currentUser = auth()->user();
        $currentEmployee = $currentUser->employee;
        
        // Generate SJ number preview
        $sjNo = SampleDelivery::generateSjNo();
        
        $page = 'Buat Surat Jalan Sampel';
        return view('pages.admin.rnd.sample_delivery.create', compact('page', 'customers', 'employees', 'uoms', 'sjNo', 'currentEmployee'));
    }

    public function store(Request $request)
    {
        // First, filter out empty items (items without formula_id)
        $filteredItems = [];
        if ($request->has('items')) {
            foreach ($request->items as $item) {
                if (!empty($item['formula_id'])) {
                    $filteredItems[] = $item;
                }
            }
        }

        // Update request with filtered items
        $request->merge(['items' => $filteredItems]);

        $request->validate([
            'delivery_date' => 'required|date',
            'customer_id' => 'required|exists:m_customer,id',
            'sender_id' => 'required|exists:m_employee,id',
            'receiver_name' => 'nullable|string|max:255',
            'delivery_address' => 'required|string',
            'items' => 'required|array|min:1',
            'items.*.formula_id' => 'required|exists:t_formula,id',
            'items.*.unit_id' => 'required|exists:m_uom,id',
            'items.*.netto_custom' => 'required|numeric|min:0.01',
            'items.*.qty_send' => 'required|integer|min:1',
            'items.*.remark_item' => 'nullable|string'
        ]);

        DB::beginTransaction();
        try {
            $delivery = SampleDelivery::create([
                'sj_no' => SampleDelivery::generateSjNo($request->delivery_date),
                'delivery_date' => $request->delivery_date,
                'customer_id' => $request->customer_id,
                'sender_id' => $request->sender_id,
                'receiver_name' => $request->receiver_name,
                'delivery_address' => $request->delivery_address,
                'status_delivery' => 'draft'
            ]);

            foreach ($request->items as $item) {
                SampleDeliveryItem::create([
                    'delivery_id' => $delivery->id,
                    'formula_id' => $item['formula_id'],
                    'unit_id' => $item['unit_id'],
                    'netto_custom' => $item['netto_custom'],
                    'qty_send' => $item['qty_send'],
                    'remark_item' => $item['remark_item']
                ]);
            }

            DB::commit();
            
            return redirect()->route('sample-deliveries.index')
                ->with('success', 'Surat Jalan Sampel berhasil dibuat dengan nomor: ' . $delivery->sj_no);
            
        } catch (\Exception $e) {
            DB::rollback();
            return back()->withInput()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $delivery = SampleDelivery::with(['customer', 'sender', 'items.formula.sampleRequest'])->findOrFail($id);
        
        $page = 'Detail Surat Jalan - ' . $delivery->sj_no;
        return view('pages.admin.rnd.sample_delivery.show', compact('page', 'delivery'));
    }

    public function edit($id)
    {
        $delivery = SampleDelivery::with(['items.formula'])->findOrFail($id);
        
        if ($delivery->status_delivery !== 'draft') {
            return redirect()->route('sample-deliveries.index')
                ->with('error', 'Hanya surat jalan dengan status draft yang dapat diedit.');
        }
        
        $customers = Customer::all();
        $employees = Employee::with('division')->where('status', 'Active')->get();
        $uoms = Uom::all();
        
        // Get current user's employee data for auto-fill
        $currentUser = auth()->user();
        $currentEmployee = $currentUser->employee;
        
        $page = 'Edit Surat Jalan - ' . $delivery->sj_no;
        return view('pages.admin.rnd.sample_delivery.edit', compact('page', 'delivery', 'customers', 'employees', 'uoms', 'currentEmployee'));
    }

    public function update(Request $request, $id)
    {
        $delivery = SampleDelivery::findOrFail($id);
        
        if ($delivery->status_delivery !== 'draft') {
            return redirect()->route('sample-deliveries.index')
                ->with('error', 'Hanya surat jalan dengan status draft yang dapat diedit.');
        }

        $request->validate([
            'delivery_date' => 'required|date',
            'customer_id' => 'required|exists:m_customer,id',
            'sender_id' => 'required|exists:m_employee,id',
            'receiver_name' => 'nullable|string|max:255',
            'delivery_address' => 'required|string',
            'items' => 'required|array|min:1',
            'items.*.formula_id' => 'required|exists:t_formula,id',
            'items.*.unit_id' => 'required|exists:m_uom,id',
            'items.*.netto_custom' => 'required|numeric|min:0.01',
            'items.*.qty_send' => 'required|integer|min:1',
            'items.*.remark_item' => 'nullable|string'
        ]);

        DB::beginTransaction();
        try {
            $delivery->update([
                'delivery_date' => $request->delivery_date,
                'customer_id' => $request->customer_id,
                'sender_id' => $request->sender_id,
                'receiver_name' => $request->receiver_name,
                'delivery_address' => $request->delivery_address
            ]);

            $delivery->items()->delete();

            foreach ($request->items as $item) {
                SampleDeliveryItem::create([
                    'delivery_id' => $delivery->id,
                    'formula_id' => $item['formula_id'],
                    'unit_id' => $item['unit_id'],
                    'netto_custom' => $item['netto_custom'],
                    'qty_send' => $item['qty_send'],
                    'remark_item' => $item['remark_item']
                ]);
            }

            DB::commit();
            
            return redirect()->route('sample-deliveries.index')
                ->with('success', 'Surat Jalan Sampel berhasil diperbarui.');
            
        } catch (\Exception $e) {
            DB::rollback();
            return back()->withInput()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            $delivery = SampleDelivery::findOrFail($id);
            
            if ($delivery->status_delivery !== 'draft') {
                return response()->json([
                    'message' => 'Hanya surat jalan dengan status draft yang dapat dihapus.'
                ], 400);
            }
            
            $sjNo = $delivery->sj_no;
            $delivery->delete();
            
            return response()->json([
                'message' => 'Surat Jalan ' . $sjNo . ' berhasil dihapus'
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    public function searchFormula(Request $request)
    {
        $search = $request->get('q');
        
        $formulas = Formula::with(['sampleRequest.customer'])
            ->where(function($query) use ($search) {
                $query->where('formula_no', 'like', "%{$search}%")
                      ->orWhere('product_name', 'like', "%{$search}%");
            })
            ->where('status', '!=', 'draft')
            ->limit(10)
            ->get();
        
        $results = $formulas->map(function($formula) {
            $uom = Uom::where('name', $formula->unit)
                      ->orWhere('symbol', $formula->unit)
                      ->first();
            
            return [
                'id' => $formula->id,
                'text' => $formula->formula_no . ' - ' . $formula->product_name,
                'formula_no' => $formula->formula_no,
                'product_name' => $formula->product_name,
                'formula_date' => $formula->created_at->format('d/m/Y'), 
                'unit' => $uom ? ($uom->symbol ? $uom->symbol . ' - ' . $uom->name : $uom->name) : $formula->unit,
                'unit_id' => $uom ? $uom->id : null,
                'unit_name' => $uom ? $uom->name : $formula->unit,
                'unit_symbol' => $uom ? $uom->symbol : null
            ];
        });
        
        return response()->json(['results' => $results]);
    }

    public function print($id)
    {
        $delivery = SampleDelivery::with(['customer', 'sender.division', 'items.formula.sampleRequest', 'items.unit'])->findOrFail($id);
        
        // Initialize FPDF
        Fpdf::AddPage('L', 'A4');
        Fpdf::SetMargins(10, 10, 10);
        Fpdf::SetAutoPageBreak(true, 10);
        Fpdf::AliasNbPages();
        
        $printableWidth = 297 - 10 - 10; // A4 Landscape width minus margins
        $pageHeight = 210;
        
        // Add watermark
        $logoPath = public_path('assets/watermak.png');
        if (file_exists($logoPath)) {
            $logoWidth = 80;
            $logoHeight = 70;
            $watermarkX = (297 - $logoWidth) / 2;
            $watermarkY = (210 - $logoHeight) / 2;
            Fpdf::Image($logoPath, $watermarkX, $watermarkY, $logoWidth, $logoHeight);
        }
        
        // Header section
        $startY = Fpdf::GetY();
        
        // Company logo
        $logoCompanyPath = public_path('assets/logo.png');
        if (file_exists($logoCompanyPath)) {
            Fpdf::Image($logoCompanyPath, 10, $startY, 30);
        }
        
        // Company info
        Fpdf::SetFont('Arial', 'B', 12);
        Fpdf::SetXY(45, $startY);
        Fpdf::Cell(150, 6, 'Lunaray Beauty Factory', 0, 1, 'L');
        
        Fpdf::SetFont('Arial', '', 9);
        Fpdf::SetX(45);
        $alamat = 'Nanjung Industrial Park, Jl. Terusan Nanjung Kav.9, Sukabirus, Kec. Margaasih, Kabupaten Bandung, Jawa Barat 40217';
        Fpdf::MultiCell(150, 5, $alamat, 0, 'L');
        
        Fpdf::SetX(45);
        Fpdf::Cell(150, 5, 'Telp. 0822-8959-4567 / (022) 86691991', 0, 1, 'L');
        
        Fpdf::SetX(45);
        $appUrl = env('URL_PRINT', env('APP_URL', 'https://lunaray.com'));
        Fpdf::Cell(150, 5, $appUrl, 0, 1, 'L');
        
        $endYKiri = Fpdf::GetY();
        
        // Document title and number (right side)
        Fpdf::SetY($startY);
        Fpdf::SetX(205);
        Fpdf::SetFont('Arial', 'B', 16);
        Fpdf::Cell(82, 10, 'SURAT JALAN SAMPEL', 0, 1, 'R');
        
        Fpdf::SetX(205);
        Fpdf::SetFont('Arial', '', 10);
        Fpdf::Cell(82, 5, $delivery->sj_no, 0, 1, 'R');
        
        $endYKanan = Fpdf::GetY();
        Fpdf::SetY(max($endYKiri, $endYKanan));
        Fpdf::Ln(3);
        
        // Horizontal line
        Fpdf::SetLineWidth(0.5);
        Fpdf::Line(10, Fpdf::GetY(), 287, Fpdf::GetY());
        Fpdf::Ln(2);
        
        // Customer and delivery info section
        $startY = Fpdf::GetY();
        $colWidthInfo = $printableWidth / 2;
        
        // Left side - Customer info
        Fpdf::SetFont('Arial', 'B', 10);
        Fpdf::Cell($colWidthInfo, 6, 'Kepada Yth:', 0, 1, 'L');
        
        Fpdf::SetFont('Arial', '', 10);
        $customerName = $delivery->customer->nama_customer ?? 'N/A';
        Fpdf::Cell($colWidthInfo, 6, $customerName, 0, 1, 'L');
        
        // Customer address
        if ($delivery->delivery_address) {
            Fpdf::MultiCell($colWidthInfo, 5, $delivery->delivery_address, 0, 'L');
        }
        
        Fpdf::SetFont('Arial', '', 10);
        Fpdf::SetX(10);
        Fpdf::Cell($colWidthInfo, 6, 'Telp: -', 0, 1, 'L');
        
        $endYKiri = Fpdf::GetY();
        
        // Right side - Delivery info
        Fpdf::SetY($startY);
        Fpdf::SetX(10 + $colWidthInfo + 5);
        
        Fpdf::SetFont('Arial', 'B', 10);
        Fpdf::Cell(35, 6, 'No. Surat Jalan', 0, 0, 'L');
        Fpdf::SetFont('Arial', '', 10);
        Fpdf::Cell(0, 6, ': ' . $delivery->sj_no, 0, 1, 'L');
        
        Fpdf::SetX(10 + $colWidthInfo + 5);
        Fpdf::SetFont('Arial', 'B', 10);
        Fpdf::Cell(35, 6, 'Tanggal', 0, 0, 'L');
        Fpdf::SetFont('Arial', '', 10);
        Fpdf::Cell(0, 6, ': ' . $delivery->delivery_date->format('d F Y'), 0, 1, 'L');
        
        Fpdf::SetX(10 + $colWidthInfo + 5);
        Fpdf::SetFont('Arial', 'B', 10);
        Fpdf::Cell(35, 6, 'Pengirim', 0, 0, 'L');
        Fpdf::SetFont('Arial', '', 10);
        $senderName = $delivery->sender->name ?? 'N/A';
        Fpdf::Cell(0, 6, ': ' . $senderName, 0, 1, 'L');
        
        Fpdf::SetX(10 + $colWidthInfo + 5);
        Fpdf::SetFont('Arial', 'B', 10);
        Fpdf::Cell(35, 6, 'Penerima (di Lokasi)', 0, 0, 'L');
        Fpdf::SetFont('Arial', '', 10);
        $receiverName = $delivery->receiver_name ?: '-';
        Fpdf::Cell(0, 6, ': ' . $receiverName, 0, 1, 'L');
        
        $endYKanan = Fpdf::GetY();
        Fpdf::SetY(max($endYKiri, $endYKanan));
        Fpdf::Ln(5);
        
        // Table header
        $wFormulasi = 40;
        $wTanggal = 25;
        $wProduk = 80;
        $wNetto = 30;
        $wQty = 15;
        $wKeterangan = $printableWidth - $wFormulasi - $wTanggal - $wProduk - $wNetto - $wQty;
        
        Fpdf::SetLineWidth(0.3);
        Fpdf::Line(10, Fpdf::GetY(), 287, Fpdf::GetY());
        
        Fpdf::SetFont('Arial', 'B', 10);
        Fpdf::SetFillColor(230, 230, 230);
        
        Fpdf::Cell($wFormulasi, 8, 'Formulasi', 0, 0, 'L', true);
        Fpdf::Cell($wTanggal, 8, 'Tanggal', 0, 0, 'L', true);
        Fpdf::Cell($wProduk, 8, 'Produk', 0, 0, 'L', true);
        Fpdf::Cell($wNetto, 8, 'Netto / Satuan', 0, 0, 'L', true);
        Fpdf::Cell($wQty, 8, 'QTY', 0, 0, 'L', true);
        Fpdf::Cell($wKeterangan, 8, 'Keterangan', 0, 1, 'L', true);
        
        Fpdf::Line(10, Fpdf::GetY(), 287, Fpdf::GetY());
        Fpdf::Ln(1);
        
        // Table content
        Fpdf::SetFont('Arial', '', 10);
        
        foreach ($delivery->items as $item) {
            $formulaNo = $item->formula->formula_no ?? 'N/A';
            $formulaDate = $item->formula->created_at ? $item->formula->created_at->format('d-m-Y') : '-';
            $productName = $item->formula->product_name ?? 'N/A';
            $nettoSatuan = number_format($item->netto_custom, 2) . ' ' . ($item->unit->symbol ?? $item->unit->name ?? '');
            $qty = $item->qty_send;
            $keterangan = $item->remark_item ?: '-';
            
            // Check if we need a new page
            if (Fpdf::GetY() > $pageHeight - 55) {
                Fpdf::AddPage('L', 'A4');
            }
            
            Fpdf::Cell($wFormulasi, 7, $formulaNo, 0, 0, 'L');
            Fpdf::Cell($wTanggal, 7, $formulaDate, 0, 0, 'L');
            Fpdf::Cell($wProduk, 7, $productName, 0, 0, 'L');
            Fpdf::Cell($wNetto, 7, $nettoSatuan, 0, 0, 'L');
            Fpdf::Cell($wQty, 7, $qty, 0, 0, 'L');
            Fpdf::Cell($wKeterangan, 7, $keterangan, 0, 1, 'L');
        }
        
        Fpdf::Line(10, Fpdf::GetY(), 287, Fpdf::GetY());
        Fpdf::Ln(10);
        
        // Signature section
        Fpdf::SetFont('Arial', '', 10);
        $colWidth = $printableWidth / 3;
        
        Fpdf::Cell($colWidth, 6, 'Dibuat Oleh,', 0, 0, 'C');
        Fpdf::Cell($colWidth, 6, 'Mengetahui,', 0, 0, 'C');
        Fpdf::Cell($colWidth, 6, 'Diterima Oleh,', 0, 1, 'C');
        
        Fpdf::Ln(20);
        
        Fpdf::SetFont('Arial', 'B', 10);
        Fpdf::Cell($colWidth, 6, '( ' . $senderName . ' )', 0, 0, 'C');
        Fpdf::Cell($colWidth, 6, '(_________________)', 0, 0, 'C');
        Fpdf::Cell($colWidth, 6, '( ' . $receiverName . ' )', 0, 1, 'C');
        
        Fpdf::SetFont('Arial', '', 10);
        Fpdf::Cell($colWidth, 6, 'Pengirim', 0, 0, 'C');
        Fpdf::Cell($colWidth, 6, 'Atasan', 0, 0, 'C');
        Fpdf::Cell($colWidth, 6, 'Penerima', 0, 1, 'C');
        
        // Footer
        Fpdf::SetY(195);
        Fpdf::SetFont('Arial', 'I', 8);
        Fpdf::SetX(10);
        Fpdf::Cell(100, 5, 'Dicetak pada: ' . now()->format('d F Y, H:i:s'), 0, 1, 'L');
        
        // Output PDF
        $namaFile = 'SuratJalan_' . str_replace('/', '_', $delivery->sj_no) . '.pdf';
        Fpdf::Output('I', $namaFile);
        exit;
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:sent,received,cancelled'
        ]);

        $delivery = SampleDelivery::findOrFail($id);
        $delivery->update(['status_delivery' => $request->status]);

        return response()->json([
            'message' => 'Status surat jalan berhasil diperbarui menjadi ' . $delivery->status_label
        ]);
    }

    public function searchUom(Request $request)
    {
        $search = $request->get('q');
        
        $uoms = Uom::where(function($query) use ($search) {
            $query->where('name', 'like', "%{$search}%")
                  ->orWhere('symbol', 'like', "%{$search}%");
        })
        ->limit(10)
        ->get();
        
        $results = $uoms->map(function($uom) {
            return [
                'id' => $uom->id,
                'text' => ($uom->symbol ? $uom->symbol . ' - ' : '') . $uom->name
            ];
        });
        
        return response()->json(['results' => $results]);
    }

    public function storeUom(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:m_uom,name',
            'symbol' => 'nullable|string|max:10|unique:m_uom,symbol'
        ]);

        $uom = Uom::create([
            'name' => $request->name,
            'symbol' => $request->symbol,
            'description' => 'Created from Sample Delivery'
        ]);

        return response()->json([
            'success' => true,
            'message' => 'UOM berhasil ditambahkan',
            'uom' => [
                'id' => $uom->id,
                'text' => ($uom->symbol ? $uom->symbol . ' - ' : '') . $uom->name
            ]
        ]);
    }
}
