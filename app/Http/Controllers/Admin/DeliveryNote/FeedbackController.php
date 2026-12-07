<?php

namespace App\Http\Controllers\Admin\DeliveryNote;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Division;
use App\Models\FeedbackRevision;
use App\Models\Formula;
use App\Models\Notification;
use App\Models\SampleDelivery;
use App\Models\SampleDeliveryItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Yajra\DataTables\Facades\DataTables;

class FeedbackController extends Controller
{
    public function index(Request $request)
    {
        if (!auth()->user()->can('view sample feedback')) {
            if ($request->ajax()) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        if ($request->ajax()) {
            if ($request->has('get_counts')) {
                return response()->json($this->getStatusCounts($request));
            }

            $query = SampleDeliveryItem::with(['delivery.customer', 'delivery.sender', 'formula.sales', 'unit', 'feedbackBy'])
                ->select('t_sample_delivery_item.*')
                ->join('t_sample_delivery', 't_sample_delivery.id', '=', 't_sample_delivery_item.delivery_id')
                ->leftJoin('t_formula', 't_formula.id', '=', 't_sample_delivery_item.formula_id')
                ->leftJoin('m_customer', 'm_customer.id', '=', 't_sample_delivery.customer_id')
                ->leftJoin('m_employee', 'm_employee.id', '=', 't_sample_delivery.sender_id')
                ->whereIn('t_sample_delivery.status_delivery', ['sent', 'received', 'revision', 'cancelled'])
                ->orderBy('t_sample_delivery_item.updated_at', 'desc');
            
            $query = $this->applyCompanyFilter($query);

            if ($request->has('status') && $request->status !== 'all') {
                $query->where('t_sample_delivery_item.status_item', $request->status);
            }
            if ($request->filled('date_from')) {
                $query->whereDate('t_sample_delivery.delivery_date', '>=', $request->date_from);
            }
            if ($request->filled('date_to')) {
                $query->whereDate('t_sample_delivery.delivery_date', '<=', $request->date_to);
            }
            if ($request->filled('customer_id')) {
                $query->where('t_sample_delivery.customer_id', $request->customer_id);
            }
            if ($request->filled('brand_id')) {
                $query->whereHas('formula.sampleRequest', function ($q) use ($request) {
                    $q->where('brand_id', $request->brand_id);
                });
            }
            if ($request->filled('sj_no')) {
                $query->where('t_sample_delivery.sj_no', 'like', '%' . $request->sj_no . '%');
            }
            
            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('delivery_info', function($row) {
                    $html = '<div style="line-height: 1.6;">';
                    $html .= '<strong class="text-primary">' . ($row->delivery->sj_no ?? '-') . '</strong><br>';
                    $html .= '<small class="text-muted"><i class="fa fa-calendar"></i> ' . ($row->delivery->delivery_date ? $row->delivery->delivery_date->format('d/m/Y') : '-') . '</small><br>';
                    $html .= '<small class="text-muted"><i class="fa fa-building"></i> ' . ($row->delivery && $row->delivery->customer ? $row->delivery->customer->full_name : '-') . '</small><br>';
                    $html .= '<small class="text-muted"><i class="fa fa-user"></i> ' . ($row->delivery && $row->delivery->sender ? $row->delivery->sender->name : '-') . '</small>';
                    $html .= '</div>';
                    $html .= '<span class="delivery-id" data-delivery-id="' . $row->delivery_id . '" style="display:none;"></span>';
                    
                    return $html;
                })
                ->addColumn('formula_info', function($row) {
                    $remark = $row->remark_item ? '<br><small class="text-muted"><i class="fa fa-sticky-note-o"></i> ' . e($row->remark_item) . '</small>' : '';
                    return '
                        <div>
                            <strong class="text-primary">' . ($row->formula->formula_no ?? '-') . '</strong><br>
                            <small>' . ($row->formula->product_name ?? '-') . '</small>' . $remark . '
                        </div>
                    ';
                })
                ->addColumn('qty_info', function($row) {
                    $netto = $row->netto_custom == floor($row->netto_custom) ? number_format($row->netto_custom, 0) : number_format($row->netto_custom, 2);
                    return '<small>' . $netto . ' ' . ($row->unit->symbol ?? '') . ' x ' . $row->qty_send . '</small>';
                })
                ->addColumn('status_info', function($row) {
                    $html = '';
                    
                    if ($row->status_item === 'revision' && $row->formula_id) {
                        // Cek apakah ada revisi yang sudah dibuat untuk feedback ini
                        $feedbackRevision = FeedbackRevision::where('feedback_item_id', $row->id)
                            ->where('original_formula_id', $row->formula_id)
                            ->with('revisionFormula')
                            ->first();
                        
                        if ($feedbackRevision && $feedbackRevision->revisionFormula) {
                            $revisionFormula = $feedbackRevision->revisionFormula;
                            
                            if ($revisionFormula->status === 'release') {
                                $html .= '<span class="badge badge-success">Revisi Sudah Selesai</span>';
                            } elseif ($revisionFormula->status === 'checking') {
                                $html .= '<span class="badge ' . $row->status_color . '" style="text-decoration: line-through; font-style: italic;">' . $row->status_label . '</span>';
                                $html .= ' <small class="text-info" style="font-weight: 600;">Sedang Dicek</small>';
                            } elseif ($revisionFormula->status === 'draft') {
                                $html .= '<span class="badge ' . $row->status_color . '" style="text-decoration: line-through; font-style: italic;">' . $row->status_label . '</span>';
                                $html .= ' <small class="text-warning" style="font-weight: 600;">Sedang Dikerjakan</small>';
                            } else {
                                $html .= '<span class="badge ' . $row->status_color . '">' . $row->status_label . '</span>';
                            }
                        } else {
                            $html .= '<span class="badge ' . $row->status_color . '">' . $row->status_label . '</span>';
                        }
                    } else {
                        $html .= '<span class="badge ' . $row->status_color . '">' . $row->status_label . '</span>';
                    }
                    
                    if ($row->feedback_date) {
                        $html .= '<br><small class="text-muted">' . $row->feedback_date->format('d/m H:i') . '</small>';
                    }
                    if ($row->feedbackBy) {
                        $html .= '<br><small class="text-muted">oleh: ' . $row->feedbackBy->name . '</small>';
                    }

                    // Badge catatan di kolom status
                    if ($row->feedback_notes) {
                        $notes = json_decode($row->feedback_notes, true);
                        if (is_array($notes) && count($notes) > 0) {
                            $userIds = collect($notes)->pluck('by')->filter()->unique()->values()->toArray();
                            $userMap = [];
                            if (!empty($userIds)) {
                                $userMap = \App\Models\User::whereIn('id', $userIds)->pluck('name', 'id')->toArray();
                            }
                            foreach ($notes as &$entry) {
                                if (empty($entry['name']) && !empty($entry['by'])) {
                                    $entry['name'] = $userMap[$entry['by']] ?? ('User #' . $entry['by']);
                                }
                            }
                            unset($entry);
                            $total = count($notes);
                            $b64   = base64_encode(json_encode($notes));
                            $html .= '<br><a href="javascript:void(0)" '
                                . 'class="badge badge-info btn-show-notes" '
                                . 'style="cursor:pointer;" '
                                . 'data-notes-b64="' . $b64 . '" '
                                . 'title="Klik untuk lihat riwayat catatan">'
                                . '<i class="fa fa-comments"></i> ' . $total . ' Catatan'
                                . '</a>';
                        }
                    }

                    return $html;
                })
                ->addColumn('action', function($row) {
                    $html = '';
                    $user = auth()->user();
                    
                    // Status pending: semua yang punya 'create sample feedback' bisa edit
                    // Status bukan pending: butuh permission tambahan 'edit sample feedback'
                    $canEdit = $row->status_item === 'pending'
                        ? $user->can('create sample feedback')
                        : $user->can('edit sample feedback');

                    if ($canEdit) {
                        $notesJson = htmlspecialchars($row->feedback_notes ?? '[]', ENT_QUOTES);
                        $html .= '
                            <button type="button" class="btn btn-primary btn-xs btn-feedback" 
                                data-item-id="' . $row->id . '" 
                                data-formula="' . ($row->formula->formula_no ?? '-') . '"
                                data-status="' . $row->status_item . '"
                                data-notes=\'' . $notesJson . '\'>
                                <i class="fa fa-edit"></i> Edit Feedback
                            </button>
                        ';
                    }
                    
                    // Tambahan untuk status revision - tampilkan info trial baru
                    if ($row->status_item === 'revision' && $row->formula_id) {
                        $feedbackRevision = FeedbackRevision::where('feedback_item_id', $row->id)
                            ->where('original_formula_id', $row->formula_id)
                            ->with(['revisionFormula.creator', 'creator'])
                            ->first();
                        
                        if ($feedbackRevision && $feedbackRevision->revisionFormula) {
                            $revisionFormula = $feedbackRevision->revisionFormula;
                            
                            $html .= '<div style="margin-top: 8px;">';
                            $html .= '<div style="font-size: 11px; line-height: 1.4;">';
                            $html .= '<strong class="text-primary">' . $revisionFormula->formula_no . '</strong>';
                            $html .= '</div>';
                            $html .= '<small class="text-muted" style="font-size: 10px; line-height: 1.4;">';
                            $html .= 'oleh: ' . ($feedbackRevision->creator->name ?? '-') . '<br>';
                            $html .= $feedbackRevision->updated_at->format('d/m/Y H:i');
                            $html .= '</small>';
                            $html .= '</div>';
                            
                            if ($revisionFormula->status === 'release' && auth()->user()->can('view rnd update formula feedback')) {
                                $html .= '
                                    <button type="button" class="btn btn-success btn-xs btn-ganti-formula" data-item-id="' . $row->id . '" style="margin-top: 4px;">
                                        <i class="fa fa-exchange"></i> Ganti Formulasi Trial
                                    </button>
                                ';
                            }
                            
                            if ($revisionFormula->status === 'draft' && auth()->user()->can('create trial')) {
                                $html .= '
                                    <button type="button" class="btn btn-warning btn-xs btn-create-trial"
                                        data-url="' . route('formulas.create-trial', $row->formula_id) . '"
                                        data-is-crp="' . (int) ($row->formula?->is_customer_request_price ?? false) . '" data-feedback-item-id="' . $row->id . '"
                                        style="margin-top: 4px;" title="Buat Trial Baru">
                                        <i class="fa fa-flask"></i> Trial Baru
                                    </button>
                                ';
                            }
                        } else {
                            if (auth()->user()->can('create trial')) {
                                $html .= '
                                    <button type="button" class="btn btn-warning btn-xs btn-create-trial"
                                        data-url="' . route('formulas.create-trial', $row->formula_id) . '"
                                        data-is-crp="' . (int) ($row->formula?->is_customer_request_price ?? false) . '" data-feedback-item-id="' . $row->id . '"
                                        style="margin-top: 4px;" title="Buat Trial Baru">
                                        <i class="fa fa-flask"></i> Trial Baru
                                    </button>
                                ';
                            }
                        }
                    }
                    
                    if (empty($html)) {
                        $html = '<span class="text-muted">-</span>';
                    }
                    
                    return $html;
                })
                ->filterColumn('formula_info', function($query, $keyword) {
                    $query->where(function($q) use ($keyword) {
                        $q->where('t_formula.product_name', 'like', "%{$keyword}%")
                          ->orWhere('t_formula.formula_no', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('delivery_info', function($query, $keyword) {
                    $query->where(function($q) use ($keyword) {
                        $q->where('t_sample_delivery.sj_no', 'like', "%{$keyword}%")
                          ->orWhere('m_customer.nama_customer', 'like', "%{$keyword}%")
                          ->orWhere('m_employee.name', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('status_info', function($query, $keyword) {
                    $statusMap = [
                        'menunggu'   => 'pending',
                        'diterima'   => 'received',
                        'revisi'     => 'revision',
                        'ditolak'    => 'cancelled',
                        'pending'    => 'pending',
                        'received'   => 'received',
                        'revision'   => 'revision',
                        'cancelled'  => 'cancelled',
                    ];
                    $mapped = $statusMap[strtolower($keyword)] ?? $keyword;
                    $query->where('t_sample_delivery_item.status_item', 'like', "%{$mapped}%");
                })
                ->rawColumns(['delivery_info', 'formula_info', 'qty_info', 'status_info', 'action'])
                ->make(true);
        }
        
        $statusCounts = $this->getStatusCounts();
        $totalCount = $statusCounts['pending'] + $statusCounts['received'] + $statusCounts['revision_total'] + $statusCounts['cancelled'];
        
        $user = auth()->user();
        $activeCompanyId = session('active_company_id') ?? $user->getActiveCompanyId();
        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);

        $customers = collect();
        $brands = collect();

        if (!$isExcludedRole && $activeCompanyId && $activeCompanyId !== 'all') {
            $company = Company::find($activeCompanyId);
            if ($company) {
                $customers = Customer::whereHas('brands.customer')
                    ->where('sales_pic_id', $company->id)
                    ->orderBy('nama_customer')->get();
            }
        } else {
            $customers = Customer::orderBy('nama_customer')->get();
        }
        $brands = Brand::with(['customer', 'customers'])->orderBy('brand_name')->get();
        
        $page = 'Feedback Sampel';
        return view('pages.admin.delivery_note.feedback.index', compact('page', 'statusCounts', 'totalCount', 'customers', 'brands'));
    }

    public function show($id)
    {
        if (!auth()->user()->can('view sample feedback')) {
            abort(403);
        }

        $delivery = SampleDelivery::with(['customer', 'sender', 'items.formula.sampleRequest', 'items.feedbackBy', 'items.unit'])->findOrFail($id);
        
        $page = 'Detail & Feedback Sampel - ' . $delivery->sj_no;
        return view('pages.admin.delivery_note.feedback.show', compact('page', 'delivery'));
    }

    public function exportExcel(Request $request)
    {
        if (!auth()->user()->can('view sample feedback')) {
            abort(403);
        }

        $query = SampleDeliveryItem::with(['delivery.customer', 'delivery.sender', 'formula.sales', 'unit', 'feedbackBy'])
            ->select('t_sample_delivery_item.*')
            ->join('t_sample_delivery', 't_sample_delivery.id', '=', 't_sample_delivery_item.delivery_id')
            ->leftJoin('t_formula', 't_formula.id', '=', 't_sample_delivery_item.formula_id')
            ->leftJoin('m_customer', 'm_customer.id', '=', 't_sample_delivery.customer_id')
            ->leftJoin('m_employee', 'm_employee.id', '=', 't_sample_delivery.sender_id')
            ->whereIn('t_sample_delivery.status_delivery', ['sent', 'received', 'revision', 'cancelled'])
            ->orderBy('t_sample_delivery_item.updated_at', 'desc');

        $query = $this->applyCompanyFilter($query);

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('t_sample_delivery_item.status_item', $request->status);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('t_sample_delivery.delivery_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('t_sample_delivery.delivery_date', '<=', $request->date_to);
        }
        if ($request->filled('customer_id')) {
            $query->where('t_sample_delivery.customer_id', $request->customer_id);
        }
        if ($request->filled('brand_id')) {
            $query->whereHas('formula.sampleRequest', function ($q) use ($request) {
                $q->where('brand_id', $request->brand_id);
            });
        }
        if ($request->filled('sj_no')) {
            $query->where('t_sample_delivery.sj_no', 'like', '%' . $request->sj_no . '%');
        }

        $items = $query->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Feedback Sample');

        $headers = [
            'No', 'SJ No', 'Tanggal Kirim', 'Customer', 'Pengirim',
            'No Formula', 'Nama Produk', 'Qty Kirim', 'Netto', 'Satuan',
            'Status', 'Catatan Feedback', 'Tgl Feedback', 'Feedback Oleh',
        ];

        $colLetters = ['A','B','C','D','E','F','G','H','I','J','K','L','M','N'];

        foreach ($headers as $i => $header) {
            $sheet->setCellValue($colLetters[$i] . '1', $header);
        }

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '337AB7']],
        ];
        $sheet->getStyle('A1:' . $colLetters[count($headers) - 1] . '1')->applyFromArray($headerStyle);

        $row = 2;
        foreach ($items as $index => $item) {
            $notesText = '';
            if ($item->feedback_notes) {
                $notes = json_decode($item->feedback_notes, true);
                if (is_array($notes)) {
                    $parts = [];
                    foreach ($notes as $entry) {
                        $name = $entry['name'] ?? ('User #' . ($entry['by'] ?? ''));
                        $at = isset($entry['at']) ? date('d/m/Y H:i', strtotime($entry['at'])) : '';
                        $note = $entry['note'] ?? '';
                        $parts[] = "[{$name} - {$at}] {$note}";
                    }
                    $notesText = implode("\n", $parts);
                }
            }

            $netto = $item->netto_custom == floor($item->netto_custom)
                ? number_format($item->netto_custom, 0)
                : number_format($item->netto_custom, 2);

            $sheet->setCellValue('A' . $row, $index + 1);
            $sheet->setCellValue('B' . $row, $item->delivery->sj_no ?? '-');
            $sheet->setCellValue('C' . $row, $item->delivery->delivery_date?->format('d/m/Y') ?? '-');
            $sheet->setCellValue('D' . $row, $item->delivery->customer->full_name ?? '-');
            $sheet->setCellValue('E' . $row, $item->delivery->sender->name ?? '-');
            $sheet->setCellValue('F' . $row, $item->formula->formula_no ?? '-');
            $sheet->setCellValue('G' . $row, $item->formula->product_name ?? '-');
            $sheet->setCellValue('H' . $row, $item->qty_send);
            $sheet->setCellValue('I' . $row, $netto);
            $sheet->setCellValue('J' . $row, $item->unit->symbol ?? '-');
            $statusText = $item->status_label;

            if ($item->status_item === 'revision' && $item->formula_id) {
                $feedbackRevision = \App\Models\FeedbackRevision::where('feedback_item_id', $item->id)
                    ->where('original_formula_id', $item->formula_id)
                    ->with('revisionFormula.creator')
                    ->first();

                if ($feedbackRevision && $feedbackRevision->revisionFormula) {
                    $rev = $feedbackRevision->revisionFormula;
                    $statusText .= "\n[Revisi: " . $rev->formula_no . ']';
                    $statusText .= "\nStatus: ";
                    if ($rev->status === 'release') {
                        $statusText .= 'Selesai';
                    } elseif ($rev->status === 'checking') {
                        $statusText .= 'Sedang Dicek';
                    } elseif ($rev->status === 'draft') {
                        $statusText .= 'Sedang Dikerjakan';
                    }
                    $statusText .= "\noleh: " . ($rev->creator->name ?? '-');
                    $statusText .= "\n" . $rev->created_at->format('d/m/Y H:i');
                }
            }

            $sheet->setCellValue('K' . $row, $statusText);
            $sheet->getStyle('K' . $row)->getAlignment()->setWrapText(true);
            $sheet->setCellValue('L' . $row, $notesText);
            $sheet->setCellValue('M' . $row, $item->feedback_date?->format('d/m/Y H:i') ?? '-');
            $sheet->setCellValue('N' . $row, $item->feedbackBy->name ?? '-');

            $sheet->getStyle('L' . $row)->getAlignment()->setWrapText(true);
            $row++;
        }

        foreach (range('A', 'N') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet->getColumnDimension('K')->setWidth(30);
        $sheet->getColumnDimension('L')->setWidth(50);

        $writer = new Xlsx($spreadsheet);

        $filenameParts = ['feedback_sample'];

        if ($request->filled('brand_id')) {
            $brand = Brand::find($request->brand_id);
            if ($brand) {
                $filenameParts[] = strtolower(str_replace([' ', '/', '\\'], '_', $brand->brand_name));
            }
        }

        if ($request->filled('customer_id')) {
            $customer = Customer::find($request->customer_id);
            if ($customer) {
                $filenameParts[] = strtolower(str_replace([' ', '/', '\\'], '_', $customer->nama_customer));
            }
        }

        $months = ['', 'januari', 'februari', 'maret', 'april', 'mei', 'juni', 'juli', 'agustus', 'september', 'oktober', 'november', 'desember'];

        if ($request->filled('date_from')) {
            $d = (int) date('j', strtotime($request->date_from));
            $m = (int) date('n', strtotime($request->date_from));
            $y = date('Y', strtotime($request->date_from));
            $filenameParts[] = $d . '_' . $months[$m] . '_' . $y;
        }

        if ($request->filled('date_to') && $request->date_to !== $request->date_from) {
            $d = (int) date('j', strtotime($request->date_to));
            $m = (int) date('n', strtotime($request->date_to));
            $y = date('Y', strtotime($request->date_to));
            $lastKey = count($filenameParts) - 1;
            $filenameParts[$lastKey] .= '-' . $d . '_' . $months[$m] . '_' . $y;
        }

        $filenameParts[] = date('Ymd');
        $filename = implode('_', $filenameParts) . '.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function replaceFormula(Request $request)
    {
        $request->validate([
            'item_id'        => 'required|exists:t_sample_delivery_item,id',
            'formula_id'     => 'required|exists:t_formula,id',
        ]);

        $item = SampleDeliveryItem::findOrFail($request->item_id);
        $originalFormulaId = $item->formula_id;

        if (!$originalFormulaId) {
            return response()->json([
                'success' => false,
                'message' => 'Item ini tidak memiliki formula asli.'
            ], 400);
        }

        $revisionFormula = Formula::findOrFail($request->formula_id);
        if ($revisionFormula->status !== 'release') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya formula dengan status Release yang dapat digunakan.'
            ], 400);
        }

        FeedbackRevision::updateOrCreate(
            [
                'feedback_item_id'    => $item->id,
                'original_formula_id' => $originalFormulaId,
            ],
            [
                'revision_formula_id' => $revisionFormula->id,
                'created_by'          => auth()->id(),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Formulasi trial berhasil diganti.'
        ]);
    }

    public function searchFormulasRelease(Request $request)
    {
        $search = $request->get('q', '');
        $page = $request->get('page', 1);

        $query = Formula::where('status', 'release')
            ->where(function($q) use ($search) {
                $q->where('formula_no', 'like', "%{$search}%")
                  ->orWhere('product_name', 'like', "%{$search}%");
            })
            ->orderBy('formula_no');

        $total = $query->count();
        $formulas = $query->paginate(20, ['*'], 'page', $page);

        $results = $formulas->map(function($formula) {
            return [
                'id'   => $formula->id,
                'text' => $formula->formula_no . ' - ' . $formula->product_name,
            ];
        });

        return response()->json([
            'results'    => $results,
            'pagination' => [
                'more' => $formulas->hasMorePages(),
            ],
        ]);
    }

    public function getStatusCounts(?Request $request = null)
    {
        $items = \App\Models\SampleDeliveryItem::whereHas('delivery', function($q) {
            $q->whereIn('status_delivery', ['sent', 'received', 'revision', 'cancelled']);
        });
        
        $items = $this->applyCompanyFilter($items);

        if ($request) {
            if ($request->filled('date_from')) {
                $items->whereHas('delivery', fn($q) => $q->whereDate('delivery_date', '>=', $request->date_from));
            }
            if ($request->filled('date_to')) {
                $items->whereHas('delivery', fn($q) => $q->whereDate('delivery_date', '<=', $request->date_to));
            }
            if ($request->filled('customer_id')) {
                $items->whereHas('delivery', fn($q) => $q->where('customer_id', $request->customer_id));
            }
            if ($request->filled('brand_id')) {
                $items->whereHas('formula.sampleRequest', fn($q) => $q->where('brand_id', $request->brand_id));
            }
            if ($request->filled('sj_no')) {
                $items->whereHas('delivery', fn($q) => $q->where('sj_no', 'like', '%' . $request->sj_no . '%'));
            }
        }
        
        $revisionItems = \App\Models\SampleDeliveryItem::whereHas('delivery', function($q) {
            $q->whereIn('status_delivery', ['sent', 'received', 'revision', 'cancelled']);
        })
        ->where('status_item', 'revision')
        ->with('formula');
        
        $revisionItems = $this->applyCompanyFilter($revisionItems);

        if ($request) {
            if ($request->filled('date_from')) {
                $revisionItems->whereHas('delivery', fn($q) => $q->whereDate('delivery_date', '>=', $request->date_from));
            }
            if ($request->filled('date_to')) {
                $revisionItems->whereHas('delivery', fn($q) => $q->whereDate('delivery_date', '<=', $request->date_to));
            }
            if ($request->filled('customer_id')) {
                $revisionItems->whereHas('delivery', fn($q) => $q->where('customer_id', $request->customer_id));
            }
            if ($request->filled('brand_id')) {
                $revisionItems->whereHas('formula.sampleRequest', fn($q) => $q->where('brand_id', $request->brand_id));
            }
            if ($request->filled('sj_no')) {
                $revisionItems->whereHas('delivery', fn($q) => $q->where('sj_no', 'like', '%' . $request->sj_no . '%'));
            }
        }

        $revisionItems = $revisionItems->get();
        
        $revisionNew = 0;
        $revisionWorked = 0;
        
        foreach ($revisionItems as $item) {
            if ($item->formula_id) {
                $feedbackRevision = FeedbackRevision::where('feedback_item_id', $item->id)
                    ->where('original_formula_id', $item->formula_id)
                    ->first();
                
                if ($feedbackRevision) {
                    $revisionWorked++;
                } else {
                    $revisionNew++;
                }
            } else {
                $revisionNew++;
            }
        }
        
        return [
            'pending' => (clone $items)->where('status_item', 'pending')->count(),
            'received' => (clone $items)->where('status_item', 'received')->count(),
            'revision' => $revisionNew . ' baru, ' . $revisionWorked . ' dikerjakan',
            'revision_total' => $revisionNew + $revisionWorked,
            'cancelled' => (clone $items)->where('status_item', 'cancelled')->count(),
        ];
    }

    public function updateStatus(Request $request, $id)
    {
        $item = SampleDeliveryItem::findOrFail($id);
        $user = auth()->user();

        // Cek akses edit dasar
        $isPending = $item->status_item === 'pending';
        $canEdit   = $isPending
            ? $user->can('create sample feedback')
            : $user->can('edit sample feedback');

        if (!$canEdit) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin untuk mengubah feedback ini'
            ], 403);
        }

        $request->validate([
            'status'         => 'required|in:received,revision,cancelled',
            'feedback_notes' => 'nullable|string|max:1000'
        ]);

        // Cek permission per status yang dipilih
        $statusPermissions = [
            'received'  => 'feedback received sample',
            'revision'  => 'feedback revision sample',
            'cancelled' => 'feedback cancelled sample',
        ];

        $requiredPermission = $statusPermissions[$request->status] ?? null;
        if ($requiredPermission && !$user->can($requiredPermission)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin untuk mengubah status ke "' . $request->status . '"'
            ], 403);
        }

        // Append note baru ke array JSON
        $existing = [];
        if ($item->feedback_notes) {
            $decoded = json_decode($item->feedback_notes, true);
            if (is_array($decoded)) {
                $existing = $decoded;
            }
        }

        if ($request->filled('feedback_notes')) {
            $existing[] = [
                'note' => $request->feedback_notes,
                'by'   => auth()->id(),
                'name' => auth()->user()->name,
                'at'   => now()->toDateTimeString(),
            ];
        }

        $item->update([
            'status_item'    => $request->status,
            'feedback_notes' => !empty($existing) ? json_encode($existing) : $item->feedback_notes,
            'feedback_date'  => now(),
            'feedback_by'    => auth()->id(),
        ]);

        $userDivision = $user->employee->division->code_div ?? null;
        $statusLabel = match($request->status) {
            'received'  => 'Diterima',
            'revision'  => 'Revisi',
            'cancelled' => 'Ditolak',
            default     => $request->status
        };

        $item->load('formula.sampleRequest', 'delivery');
        $formulaNo = $item->formula->formula_no ?? '-';
        $sjNo = $item->delivery->sj_no ?? '-';
        $latestNote = $request->filled('feedback_notes') ? $request->feedback_notes : null;

        if ($userDivision && !in_array($userDivision, ['RND', 'R&D'])) {
            $rndUsers = \App\Models\User::whereHas('employee.division', function ($q) {
                $q->whereIn('code_div', ['RND', 'R&D']);
            })->get();

            foreach ($rndUsers as $rndUser) {
                Notification::create([
                    'title'          => $latestNote ? $latestNote : "Feedback {$statusLabel}",
                    'message'        => "{$formulaNo} — {$user->name}",
                    'type'           => $request->status === 'received' ? 'success' : ($request->status === 'cancelled' ? 'danger' : 'warning'),
                    'redirect_url'   => route('delivery-note.feedback.show', $item->delivery_id),
                    'from_user_id'   => $user->id,
                    'to_user_id'     => $rndUser->id,
                ]);
            }
        } elseif (in_array($userDivision, ['RND', 'R&D'])) {
            $srCreator = $item->formula->sampleRequest?->created_by;
            if ($srCreator && $srCreator !== $user->id) {
                Notification::create([
                    'title'          => $latestNote ? $latestNote : "Feedback {$statusLabel}",
                    'message'        => "{$formulaNo} — {$user->name}",
                    'type'           => $request->status === 'received' ? 'success' : ($request->status === 'cancelled' ? 'danger' : 'warning'),
                    'redirect_url'   => route('delivery-note.feedback.show', $item->delivery_id),
                    'from_user_id'   => $user->id,
                    'to_user_id'     => $srCreator,
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Feedback berhasil disimpan'
        ]);
    }
    
    private function applyCompanyFilter($query, $user = null)
    {
        if (!$user) {
            $user = Auth::user();
        }

        $activeCompanyId = session('active_company_id') ?? $user->getActiveCompanyId();
        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);

        if ($isExcludedRole) {
            return $query;
        }

        if ($activeCompanyId === 'all') {

            $userCompanies = $user->companies()->get(['m_company.id', 'm_company.code']);
            if ($userCompanies->isEmpty()) {
                return $query;
            }

            $userCompanyIds   = $userCompanies->pluck('id')->toArray();
            $userCompanyCodes = $userCompanies->pluck('code')->map(fn($c) => strtoupper($c))->toArray();
            $nonRndCodes      = array_values(array_filter($userCompanyCodes, fn($c) => $c !== 'RND'));

            $query->where(function ($q) use ($userCompanyIds, $nonRndCodes) {
                $q->orWhereHas('formula', function ($fq) use ($userCompanyIds) {
                    $fq->whereIn('sales_id', $userCompanyIds);
                });

                foreach ($nonRndCodes as $code) {
                    $q->orWhereHas('formula.sampleRequest', function ($srq) use ($code) {
                        $srq->where('no_request', 'like', $code . '%');
                    });
                }
            });

        }

        // MODE SINGLE COMPANY
        elseif ($activeCompanyId) {

            $company = \App\Models\Company::find($activeCompanyId);

            if (!$company) {
                return $query;
            }

            $query->where(function ($q) use ($company, $user) {

                if (strtoupper($company->code) === 'RND') {

                    $userCompanyIds = $user->companies()->pluck('m_company.id')->toArray();
                    $q->whereHas('formula', function ($fq) use ($userCompanyIds) {
                        $fq->whereIn('sales_id', $userCompanyIds);
                    });

                } else {

                    $q->orWhereHas('formula', function ($fq) use ($company) {
                        $fq->where('sales_id', $company->id);
                    });
                    $q->orWhereHas('formula.sampleRequest', function ($srq) use ($company) {
                        $srq->where('no_request', 'like', $company->code . '%');
                    });

                }
            });
        }

        return $query;
    }
}