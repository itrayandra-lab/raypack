<?php

namespace App\Http\Controllers\Admin;

use Fpdf;
use Carbon\Carbon;
use App\Models\Product;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Formulation;
use Illuminate\Support\Str;
use App\Models\DeliveryNote;
use Illuminate\Http\Request;
use App\Models\DeliveryNoteDetail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Yajra\DataTables\Facades\DataTables;

class DeliveryNoteController extends Controller
{

    #----------------------rnd view---------------------------
    public function indexRnd(Request $request)
    {
        if ($request->ajax()) {
            $query = DeliveryNote::with([
                'customer:id,name',
                'details:id,delivery_note_id,sample_status,formulations_id', 
                'details.formulation:id,code' 
            ])
            ->select('id', 'delivery_number', 'date', 'customer_id') 
            ->orderBy('updated_at', 'desc');

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('customer_name', function ($row) {
                    return $row->customer->name ?? 'N/A';
                })
                ->editColumn('date', function ($row) {
                    return $row->date->translatedFormat('d F Y');
                })

                ->addColumn('feedback', function ($row) {
                    $details = $row->details;
                    $total = $details->count();
                    $btnClass = 'btn-secondary'; 

                    if ($total > 0) {
                        $newSamples = $details->whereNull('sample_status');
                        $revisionSamples = $details->where('sample_status', 'revision');
                        $rejectSamples = $details->where('sample_status', 'reject');
                        $successSamples = $details->where('sample_status', 'success');

                        if ($revisionSamples->count() > 0 || $rejectSamples->count() > 0) {
                            $btnClass = 'btn-danger'; 
                        } elseif ($newSamples->count() > 0) {
                            $btnClass = 'btn-info'; 
                        } elseif ($successSamples->count() === $total) {
                            $btnClass = 'btn-success';
                        }
                    }
                    
                    $showUrl = route('rnd-delivery-note.show', $row->id);

                    return '<a href="'.$showUrl.'" class="btn btn-sm '.$btnClass.'">
                                Lihat Detail
                            </a>';
                })

                ->addColumn('notif_system', function ($row) {
                    $details = $row->details;
                    $total = $details->count();
                    
                    if ($total == 0) {
                        return '<span class="label label-default">Belum Ada Sample</span>';
                    }

                    $newSamples = $details->whereNull('sample_status');
                    $revisionSamples = $details->where('sample_status', 'revision');
                    $rejectSamples = $details->where('sample_status', 'reject');
                    $successSamples = $details->where('sample_status', 'success');

                    $summaryText = '';
                    if ($revisionSamples->count() > 0 || $rejectSamples->count() > 0) {
                        $summaryText = '<span class="label label-danger">Ada Feedback Customer</span>';
                    } elseif ($newSamples->count() === $total) {
                        $summaryText = '<span class="label label-warning">Menunggu Feedback Customer</span>';
                    } elseif ($newSamples->count() > 0) {
                        $summaryText = '<span class="label label-info">Sebagian Direview Customer</span>';
                    } elseif ($successSamples->count() === $total) {
                        $summaryText = '<span class="label label-success">Semua Sample di-ACC</span>';
                    } else {
                        $summaryText = '<span class="label label-primary">Semua Telah Direview</span>';
                    }

                    $noteText = ''; 

                    $createTable = function($samples, $title, $textColor) {
                        $codes = $samples->pluck('formulation.code')->filter();
                        if ($codes->isEmpty()) {
                            return '';
                        }
                        
                        $html = "<small class='{$textColor} d-block'><b>{$title}:</b></small>";
                        $html .= "<table class='table-borderless table-sm' style='margin-left: 10px; margin-bottom: 5px;'><tbody>"; 
                        foreach ($codes as $code) {
                            $html .= "<tr><td style='padding: 0 5px;'>
                                        <small>⮑ <span class='{$textColor}'>{$code}</span></small>
                                    </td></tr>";
                        }
                        $html .= "</tbody></table>";
                        return $html;
                    };

                    $noteText .= $createTable($newSamples, 'Menunggu Feedback', 'text-info');
                    $noteText .= $createTable($revisionSamples, 'Revisi', 'text-danger');
                    $noteText .= $createTable($rejectSamples, 'Ditolak', 'text-danger'); 
                    $noteText .= $createTable($successSamples, 'ACC', 'text-success');

                    return $summaryText . '<div class="mt-1">' . $noteText . '</div>';
                })

                ->addColumn('action', function ($row) {
                    $editUrl = route('rnd-delivery-note.edit', $row->id);
                    $showUrl = route('rnd-delivery-note.show', $row->id);
                    $printUrl = route('rnd-delivery-note.print', $row->id);
                    $deleteUrl = route('rnd-delivery-note.destroy', $row->id);

                    $editButton = '';
                    if (auth()->user()->hasPermissionTo('edit delivery-note-rnd')) {
                        $editButton = '<a href="' . $editUrl . '" class="btn btn-xs btn-primary"><i class="fa fa-edit"></i></a>';
                    }

                    $printButton = '';
                    if (auth()->user()->hasPermissionTo('print delivery-note')) {
                        $printButton = '<a href="' . $printUrl . '" class="btn btn-xs btn-success" target="_blank"><i class="fa fa-print"></i></a>';
                    }

                    $deleteButton = '';
                    if (auth()->user()->hasPermissionTo('delete delivery-note')) {
                        $deleteButton = '<form action="' . $deleteUrl . '" method="POST" class="delete-form d-inline">
                                            ' . csrf_field() . '
                                            ' . method_field('DELETE') . '
                                            <button type="submit" class="btn btn-xs btn-danger delete-form button"><i class="fa fa-trash"></i></button>
                                        </form>';
                    }

                    return '<div class="action-buttons">' . $editButton . $printButton . ' ' . $deleteButton . '</div>';
                })
                ->filterColumn('date', function($query, $keyword) {
                    $query->where('date', 'like', "%{$keyword}%");
                })
                
                ->filterColumn('notif_system', function($query, $keyword) {
                    $query->whereHas('details.formulation', function($q) use ($keyword) {
                        $q->where('code', 'like', "%{$keyword}%");
                    });
                })

                ->rawColumns(['action', 'feedback', 'notif_system'])
                ->make(true);
        }

        return view('pages.admin.rnd.delivery_note.index')->with('page', 'Surat Jalan');
    }

    #----------------------sales view---------------------------
    public function indexMarketing(Request $request)
    {
        if ($request->ajax()) {
            
            $query = DeliveryNote::with([
                'customer:id,name',
                'details:id,delivery_note_id,sample_status,formulations_id', 
                'details.formulation:id,code' 
            ])
            ->select('id', 'delivery_number', 'date', 'customer_id') 
            ->orderBy('updated_at', 'desc');

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('customer_name', function ($row) {
                    return $row->customer->name ?? 'N/A';
                })
                ->editColumn('date', function ($row) {
                    return $row->date->translatedFormat('d F Y');
                })
                ->addColumn('feedback', function ($row) {
                    $details = $row->details;
                    $total = $details->count();
                    $btnClass = 'btn-secondary'; 

                    if ($total > 0) {
                        $newSamples = $details->whereNull('sample_status');
                        $revisionSamples = $details->where('sample_status', 'revision');
                        $rejectSamples = $details->where('sample_status', 'reject');
                        $successSamples = $details->where('sample_status', 'success');

                        if ($revisionSamples->count() > 0 || $rejectSamples->count() > 0) {
                            $btnClass = 'btn-danger'; 
                        } elseif ($newSamples->count() > 0) {
                            $btnClass = 'btn-info'; 
                        } elseif ($successSamples->count() === $total) {
                            $btnClass = 'btn-success';
                        }
                    }
                    
                    $showUrl = route('sales-delivery-note.show', $row->id);

                    return '<a href="'.$showUrl.'" class="btn btn-sm '.$btnClass.'">
                                Lihat Detail
                            </a>';
                })

                ->addColumn('notif_system', function ($row) {
                    $details = $row->details;
                    $total = $details->count();
                    
                    if ($total == 0) {
                        return '<span class="label label-default">Belum Ada Sample</span>';
                    }

                    $newSamples = $details->whereNull('sample_status');
                    $revisionSamples = $details->where('sample_status', 'revision');
                    $rejectSamples = $details->where('sample_status', 'reject');
                    $successSamples = $details->where('sample_status', 'success');

                    $summaryText = '';
                    if ($revisionSamples->count() > 0 || $rejectSamples->count() > 0) {
                        $summaryText = '<span class="label label-danger">Ada Feedback Customer</span>';
                    } elseif ($newSamples->count() === $total) {
                        $summaryText = '<span class="label label-warning">Menunggu Feedback Customer</span>';
                    } elseif ($newSamples->count() > 0) {
                        $summaryText = '<span class="label label-info">Sebagian Direview Customer</span>';
                    } elseif ($successSamples->count() === $total) {
                        $summaryText = '<span class="label label-success">Semua Sample di-ACC</span>';
                    } else {
                        $summaryText = '<span class="label label-primary">Semua Telah Direview</span>';
                    }

                    $noteText = ''; 

                    $createTable = function($samples, $title, $textColor) {
                        $codes = $samples->pluck('formulation.code')->filter();
                        if ($codes->isEmpty()) {
                            return '';
                        }
                        
                        $html = "<small class='{$textColor} d-block'><b>{$title}:</b></small>";
                        $html .= "<table class='table-borderless table-sm' style='margin-left: 10px; margin-bottom: 5px;'><tbody>"; 
                        foreach ($codes as $code) {
                            $html .= "<tr><td style='padding: 0 5px;'>
                                        <small>⮑ <span class='{$textColor}'>{$code}</span></small>
                                    </td></tr>";
                        }
                        $html .= "</tbody></table>";
                        return $html;
                    };

                    $noteText .= $createTable($newSamples, 'Menunggu Feedback', 'text-info');
                    $noteText .= $createTable($revisionSamples, 'Revisi', 'text-danger');
                    $noteText .= $createTable($rejectSamples, 'Ditolak', 'text-danger'); 
                    $noteText .= $createTable($successSamples, 'ACC', 'text-success');

                    return $summaryText . '<div class="mt-1">' . $noteText . '</div>';
                })

                ->addColumn('action', function ($row) {
                    $editUrl = route('sales-delivery-note.edit', $row->id);
                    $printUrl = route('rnd-delivery-note.print', $row->id);
                    $deleteUrl = route('rnd-delivery-note.destroy', $row->id);
    
                    $editButton = '';
                    if (auth()->user()->hasPermissionTo('edit delivery-note-sales')) {
                        $editButton = '<a href="' . $editUrl . '" class="btn btn-xs btn-primary"><i class="fa fa-edit"></i></a>';
                    }
    
                    $printButton = '';
                    if (auth()->user()->hasPermissionTo('print delivery-note')) {
                        $printButton = '<a href="' . $printUrl . '" class="btn btn-xs btn-success" target="_blank"><i class="fa fa-print"></i></a>';
                    }
    
                    $deleteButton = '';
                    if (auth()->user()->hasPermissionTo('delete delivery-note')) {
                        $deleteButton = '<form action="' . $deleteUrl . '" method="POST" class="delete-form d-inline">
                                            ' . csrf_field() . '
                                            ' . method_field('DELETE') . '
                                            <button type="submit" class="btn btn-xs btn-danger delete-form button"><i class="fa fa-trash"></i></button>
                                        </form>';
                    }
    
                    return '<div class="action-buttons">' . $editButton . $printButton . ' ' . $deleteButton . '</div>';
                })
                
                ->filterColumn('date', function($query, $keyword) {
                    $query->where('date', 'like', "%{$keyword}%");
                })
                
                ->filterColumn('notif_system', function($query, $keyword) {
                    $query->whereHas('details.formulation', function($q) use ($keyword) {
                        $q->where('code', 'like', "%{$keyword}%");
                    });
                })

                ->rawColumns(['action', 'feedback', 'notif_system'])
                ->make(true);
        }

        return view('pages.admin.marketing.delivery_note.index')->with('page', 'Surat Jalan');
    }


    public function create()
    {
        $page = 'Add Delivery Note';
        $customers = Customer::select('id', 'name', 'address', 'prefix')->get();
        $employees = Employee::select('id', 'name')->get();
        $today = Carbon::now();
        $countToday = DeliveryNote::whereDate('created_at', $today)->count() + 1;
        $deliveryNumber = str_pad($countToday, 4, '0', STR_PAD_LEFT) . '/DN/' . $today->format('Ymd');
        $date = $today->format('Y-m-d');

        return view('pages.admin.rnd.delivery_note.create', compact(
            'page', 
            'customers', 
            'employees',
            'deliveryNumber',
            'date'
        ));
    }
   
    public function store(Request $request)
    {
        $request->validate([
            'delivery_number' => 'required|unique:delivery_notes,delivery_number',
            'date' => 'required|date',
            'customer_id' => 'required|exists:customers,id',
            'address' => 'required|string',
            'details' => 'required|array|min:1',
            'details.*.formulation_id' => 'required|exists:formulations,id',
            'details.*.netto' => 'required|string',
            'details.*.unit' => 'required|in:GR,ML,G,KG,PCS',
            'details.*.quantity' => 'required|integer|min:1',
        ]);

        DB::beginTransaction();
        try {
            $deliveryNote = DeliveryNote::create([
                'delivery_number' => $request->delivery_number,
                'date' => $request->date,
                'customer_id' => $request->customer_id,
                'status' => $request->status ?? 'Delivery',
                'address' => $request->address,
                'sender' => $request->sender,
                'receiver' => $request->receiver,
                'delivery_code' => $request->delivery_code,
            ]);

            $today = Carbon::now();
            foreach ($request->details as $detail) {
                DeliveryNoteDetail::create([
                    'delivery_note_id' => $deliveryNote->id,
                    'formulations_id' => $detail['formulation_id'],
                    'netto' => $detail['netto'],
                    'unit' => $detail['unit'],
                    'quantity' => $detail['quantity'],
                    'description' => $detail['description'] ?? null,
                    'sample_status' => null,
                    'revision_note' => null,
                    'rnd_checked' => null,
                    'packaging_availability' => null,
                    'rnd_note' => null,
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Surat jalan terkirim. mohon tunggu feadback dari customer',
                'status' => true,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->withErrors(['error' => 'Gagal menyimpan: ' . $e->getMessage()]);
        }
    }

    public function edit($id)
    {
        $deliveryNote = DeliveryNote::with(['details.formulation', 'customer'])->findOrFail($id);
        $page = 'Edit Delivery Note';
        $customers = Customer::select('id', 'name', 'address', 'prefix')->get();
        $employees = Employee::select('id', 'name')->get();

        return view('pages.admin.rnd.delivery_note.edit', compact(
            'page',
            'deliveryNote',
            'customers',
            'employees'
        ));
    }

    public function showFeedbackRnd($id)
    {
        $deliveryNote = DeliveryNote::with(['details.formulation', 'customer'])->findOrFail($id);
        $page = 'Show Delivery Note';

        return view('pages.admin.rnd.delivery_note.show', compact(
            'page',
            'deliveryNote',
        ));
    }

    public function showFeedbackSales($id)
    {
        $deliveryNote = DeliveryNote::with(['details.formulation.request', 'customer'])->findOrFail($id);
        $products = Product::orderBy('name', 'asc')->get();
        $page = 'Show Delivery Note';

        return view('pages.admin.marketing.delivery_note.show', compact(
            'page',
            'deliveryNote',
            'products'
        ));
    }

    public function update(Request $request, $id)
    {
        $deliveryNote = DeliveryNote::findOrFail($id);

        $request->validate([
            'delivery_number' => 'required|unique:delivery_notes,delivery_number,' . $deliveryNote->id,
            'date' => 'required|date',
            'customer_id' => 'required|exists:customers,id',
            'address' => 'nullable|string',
            'sender' => 'nullable|string',
            'details' => 'required|array|min:1',
            'details.*.formulation_id' => 'required|exists:formulations,id',
            'details.*.netto' => 'required|string',
            'details.*.unit' => 'required|in:GR,ML,G,KG,PCS',
            'details.*.quantity' => 'required|integer|min:1',
            'details.*.description' => 'nullable|string',
            'details.*.id' => 'nullable|exists:delivery_note_details,id,delivery_note_id,' . $deliveryNote->id,
        ]);

        DB::beginTransaction();
        try {
            $deliveryNote->update([
                'delivery_number' => $request->delivery_number,
                'date' => $request->date,
                'customer_id' => $request->customer_id,
                'status' => $request->status ?? 'Delivery',
                'address' => $request->address,
                'sender' => $request->sender,
                'receiver' => $request->receiver,
                'delivery_code' => $request->delivery_code,
            ]);

            $incomingDetails = $request->details;
            $incomingIds = collect($incomingDetails)
                ->filter(fn($d) => !empty($d['id']))
                ->pluck('id')
                ->toArray();

            DeliveryNoteDetail::where('delivery_note_id', $deliveryNote->id)
                ->when(!empty($incomingIds), fn($q) => $q->whereNotIn('id', $incomingIds))
                ->delete();

            foreach ($incomingDetails as $detail) {
                $data = [
                    'formulations_id' => $detail['formulation_id'],
                    'netto' => $detail['netto'],
                    'unit' => $detail['unit'],
                    'quantity' => $detail['quantity'],
                    'description' => $detail['description'] ?? null,
                ];

                if (!empty($detail['id'])) {
                    DeliveryNoteDetail::where('id', $detail['id'])
                        ->where('delivery_note_id', $deliveryNote->id)
                        ->update($data);
                } else {
                    $data['delivery_note_id'] = $deliveryNote->id;
                    DeliveryNoteDetail::create($data);
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Delivery Note berhasil diperbarui.',
                'redirect' => back()
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Update Delivery Note Failed', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui: ' . $e->getMessage(),
            ], 500);
        }
    }


    public function destroy($id)
    {
        $deliveryNote = DeliveryNote::findOrFail($id);
        DB::beginTransaction();
        try {
            $deliveryNote->details()->delete();
            $deliveryNote->delete();
            DB::commit();
            return redirect()->back()->with('success', 'Delivery Note berhasil dihapus');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal menghapus: ' . $e->getMessage());
        }
    }
    
    public function getFormulationsByCustomer(Customer $customer)
    {
        $requestSampleIds = $customer->requestSamples()->pluck('id');
        $formulations = Formulation::whereIn('request_id', $requestSampleIds)
            ->select('id', 'code')
            ->orderBy('updated_at', 'desc')
            ->get();

        return response()->json($formulations);
    }

    public function feedbackUpdate(Request $request, $id) {
        $request->validate([
            'rnd_checked' => 'nullable|string',
            'packaging_availability' => 'nullable|string|max:100',
            'rnd_note' => 'nullable|string',
        ]);

        $deliveryDetail = DeliveryNoteDetail::findOrFail($id);

        $deliveryDetail->update([
            'sample_status' => $request->sample_status ?? $deliveryDetail->sample_status,
            'revision_note' => $request->revision_note ?? $deliveryDetail->revision_note,
            'rnd_checked' => $request->rnd_checked ?? $deliveryDetail->rnd_checked,
            'packaging_availability' => $request->packaging_availability ?? $deliveryDetail->packaging_availability,
            'rnd_note' => $request->rnd_note ?? $deliveryDetail->rnd_note,
        ]);

        return response()->json([
            'success' => true, 
            'message' => 'Berhasil disimpan'
        ]);
    }


    #---------------------- print -----------------------------

    public function print($id)
    {
        $deliveryNote = DeliveryNote::with(['details.formulation.request', 'customer'])->findOrFail($id);
        
        Fpdf::AddPage('L', 'A4');
        Fpdf::SetMargins(10, 10, 10); 
        Fpdf::SetAutoPageBreak(true, 10);
        Fpdf::AliasNbPages();

        $printableWidth = 297 - 10 - 10;
        $pageHeight = 210;

        $logoPath = public_path('assets/watermak.png'); 
        if (file_exists($logoPath)) {
            $logoWidth = 80;
            $logoHeight = 70;

            $watermarkX = (297 - $logoWidth) / 2;
            $watermarkY = (210 - $logoHeight) / 2;

            Fpdf::Image($logoPath, $watermarkX, $watermarkY, $logoWidth, $logoHeight);
        }

        $startY = Fpdf::GetY();

        Fpdf::Image(public_path('assets/logo.png'), 10, $startY, 30); 
        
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
        $appUrl = env('URL_PRINT');
        Fpdf::Cell(150, 5, $appUrl, 0, 1, 'L');
        
        $endYKiri = Fpdf::GetY();

        Fpdf::SetY($startY); 
        Fpdf::SetX(205); 
        Fpdf::SetFont('Arial', 'B', 16);
        Fpdf::Cell(82, 10, 'SURAT JALAN', 0, 1, 'R'); 
        Fpdf::SetX(205);
        Fpdf::SetFont('Arial', '', 10);
        Fpdf::Cell(82, 5, $deliveryNote->delivery_code, 0, 1, 'R'); 
        
        $endYKanan = Fpdf::GetY();
        
        Fpdf::SetY(max($endYKiri, $endYKanan));
        Fpdf::Ln(3);

        Fpdf::SetLineWidth(0.5);
        Fpdf::Line(10, Fpdf::GetY(), 287, Fpdf::GetY()); 
        Fpdf::Ln(2);

        $startY = Fpdf::GetY();
        $colWidthInfo = $printableWidth / 2; 

        Fpdf::SetFont('Arial', 'B', 10);
        Fpdf::Cell($colWidthInfo, 6, 'Kepada Yth:', 0, 1, 'L'); 
        Fpdf::SetFont('Arial', '', 10);
        
        $customerName = ($deliveryNote->customer->prefix ?? '') . ' ' . ($deliveryNote->customer->name ?? 'N/A');
        Fpdf::Cell($colWidthInfo, 6, $customerName, 0, 1, 'L');
        
        Fpdf::MultiCell($colWidthInfo, 5, $deliveryNote->address, 0, 'L');
        
        Fpdf::SetFont('Arial', '', 10);
        Fpdf::SetX(10); 
        Fpdf::Cell($colWidthInfo, 6, 'Telp: ' . ($deliveryNote->customer->phone_number ?? '-'), 0, 1, 'L');
        
        $endYKiri = Fpdf::GetY();

        Fpdf::SetY($startY); 
        Fpdf::SetX(10 + $colWidthInfo + 5); 

        Fpdf::SetFont('Arial', 'B', 10);
        Fpdf::Cell(35, 6, 'No. Surat Jalan', 0, 0, 'L');
        Fpdf::SetFont('Arial', '', 10);
        Fpdf::Cell(0, 6, ': ' . $deliveryNote->delivery_number, 0, 1, 'L');

        Fpdf::SetX(10 + $colWidthInfo + 5);
        Fpdf::SetFont('Arial', 'B', 10);
        Fpdf::Cell(35, 6, 'Tanggal', 0, 0, 'L');
        Fpdf::SetFont('Arial', '', 10);
        Fpdf::Cell(0, 6, ': ' . Carbon::parse($deliveryNote->date)->format('d F Y'), 0, 1, 'L');

        Fpdf::SetX(10 + $colWidthInfo + 5);
        Fpdf::SetFont('Arial', 'B', 10);
        Fpdf::Cell(35, 6, 'Pengirim', 0, 0, 'L');
        Fpdf::SetFont('Arial', '', 10);
        Fpdf::Cell(0, 6, ': ' . $deliveryNote->sender, 0, 1, 'L');

        Fpdf::SetX(10 + $colWidthInfo + 5);
        Fpdf::SetFont('Arial', 'B', 10);
        Fpdf::Cell(35, 6, 'Penerima (di Lokasi)', 0, 0, 'L');
        Fpdf::SetFont('Arial', '', 10);
        Fpdf::Cell(0, 6, ': ' . $deliveryNote->receiver, 0, 1, 'L');

        $endYKanan = Fpdf::GetY();

        Fpdf::SetY(max($endYKiri, $endYKanan));
        Fpdf::Ln(5);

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

        Fpdf::SetFont('Arial', '', 10);
        $dnDate = Carbon::parse($deliveryNote->date)->format('d-m-Y');

        foreach ($deliveryNote->details as $detail) {
            
            $namaProduk = $detail->formulation->request->product_name ?? 'N/A';
            $nettoSatuan = $detail->netto . ' ' . $detail->unit;

            if (Fpdf::GetY() > $pageHeight - 55) { 
                Fpdf::AddPage('L', 'A4');
            }

            Fpdf::Cell($wFormulasi, 7, $detail->formulation->code, 0, 0, 'L');
            Fpdf::Cell($wTanggal, 7, $dnDate, 0, 0, 'L'); 
            Fpdf::Cell($wProduk, 7, $namaProduk, 0, 0, 'L');
            Fpdf::Cell($wNetto, 7, $nettoSatuan, 0, 0, 'L'); 
            Fpdf::Cell($wQty, 7, $detail->quantity, 0, 0, 'L'); 
            Fpdf::Cell($wKeterangan, 7, $detail->description, 0, 1, 'L');
        }

        Fpdf::Line(10, Fpdf::GetY(), 287, Fpdf::GetY());

        Fpdf::Ln(10);
        Fpdf::SetFont('Arial', '', 10);

        $colWidth = $printableWidth / 3; 

        Fpdf::Cell($colWidth, 6, 'Dibuat Oleh,', 0, 0, 'C');
        Fpdf::Cell($colWidth, 6, 'Mengetahui,', 0, 0, 'C');
        Fpdf::Cell($colWidth, 6, 'Diterima Oleh,', 0, 1, 'C');

        Fpdf::Ln(20);

        Fpdf::SetFont('Arial', 'B', 10);
        Fpdf::Cell($colWidth, 6, '( ' . $deliveryNote->sender . ' )', 0, 0, 'C');
        Fpdf::Cell($colWidth, 6, '(_________________)', 0, 0, 'C');
        Fpdf::Cell($colWidth, 6, '( ' . $deliveryNote->receiver . ' )', 0, 1, 'C');
        
        Fpdf::SetFont('Arial', '', 10);
        Fpdf::Cell($colWidth, 6, 'Pengirim', 0, 0, 'C');
        Fpdf::Cell($colWidth, 6, 'Atasan', 0, 0, 'C');
        Fpdf::Cell($colWidth, 6, 'Penerima', 0, 1, 'C');
        
        Fpdf::SetY(195); 
        Fpdf::SetFont('Arial', 'I', 8);
        Fpdf::SetX(10); 
        Fpdf::Cell(100, 5, 'Dicetak pada: ' . Carbon::now()->format('d F Y, H:i:s'), 0, 1, 'L');

        $namaFile = 'SuratJalan_' . $deliveryNote->delivery_number . '.pdf';
        Fpdf::Output('I', $namaFile);
        exit; 
    }
}