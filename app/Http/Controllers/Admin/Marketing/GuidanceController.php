<?php

namespace App\Http\Controllers\Admin\Marketing;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Guidance;
use App\Models\Notification;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;

class GuidanceController extends Controller
{
    public function index(Request $request)
    {
        if (!auth()->user()->can('view guidance')) {
            abort(403);
        }

        $user = auth()->user();
        $activeCompanyId = session('active_company_id');
        if (!$activeCompanyId || $activeCompanyId === 'all') {
            $activeCompanyId = $user->getActiveCompanyId();
        }

        if ($request->ajax()) {
            $query = Guidance::with(['brand', 'product', 'customer', 'creator'])
                ->select('t_guidance.*')
                ->orderBy('created_at', 'desc');

            if ($activeCompanyId && $activeCompanyId !== 'all') {
                $query->join('users', 't_guidance.created_by', '=', 'users.id')
                    ->join('m_employee', 'users.employee_id', '=', 'm_employee.id')
                    ->where('m_employee.company_id', $activeCompanyId);
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('brand_name', fn($row) => $row->brand?->brand_name ?? '-')
                ->addColumn('product_name', fn($row) => $row->product?->name ?? '-')
                ->addColumn('customer_name', fn($row) => $row->customer?->full_name ?? '-')
                ->addColumn('created_by_name', fn($row) => $row->creator?->name ?? '-')
                ->editColumn('effective_date', fn($row) => $row->effective_date ? $row->effective_date->translatedFormat('j F Y') : '-')
                ->addColumn('action', function ($row) {
                    $html = '<a href="' . route('marketing.guidance.show', $row->id) . '" class="btn btn-info btn-xs"><i class="fa fa-eye"></i></a>';
                    $html .= ' <a href="' . route('marketing.guidance.edit', $row->id) . '" class="btn btn-warning btn-xs"><i class="fa fa-edit"></i></a>';
                    $html .= ' <a href="' . route('marketing.guidance.pdf', $row->id) . '" class="btn btn-danger btn-xs" target="_blank"><i class="fa fa-file-pdf-o"></i></a>';
                    $html .= ' <div class="btn-group">
                        <button type="button" class="btn btn-success btn-xs dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="fa fa-share-alt"></i> Bagikan <span class="caret"></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-right">
                            <li><a href="#" class="btn-copy-link" data-link="' . $row->share_url . '"><i class="fa fa-link"></i> Salin Link</a></li>
                            <li><a href="#" class="btn-share-to" data-id="' . $row->id . '" data-doc="' . $row->doc_number . '"><i class="fa fa-send"></i> Kirim Ke...</a></li>
                        </ul>
                    </div>';
                    $html .= ' <button type="button" class="btn btn-danger btn-xs btn-delete" data-id="' . $row->id . '"><i class="fa fa-trash"></i></button>';
                    return $html;
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        $page = 'Guidance Kemasan';
        return view('pages.admin.marketing.guidance.index', compact('page'));
    }

    public function create()
    {
        if (!auth()->user()->can('create guidance')) {
            abort(403);
        }

        $brands = Brand::with('customer')->orderBy('brand_name')->get();
        $page = 'Buat Guidance Kemasan';
        $defaultTemplate = Guidance::defaultTemplate();
        $effectiveDate = now()->format('Y-m-d');
        $signatureDefaults = $this->signatureDefaults();

        $activeCompany = auth()->user()->getActiveCompany();
        $companyName = $activeCompany?->nama ?? 'PT Nama Perusahaan';
        $companyLogo = $activeCompany?->logo_path
            ? asset('storage/' . $activeCompany->logo_path)
            : asset('assets/logo.png');

        return view('pages.admin.marketing.guidance.form', compact(
            'page', 'brands', 'defaultTemplate', 'effectiveDate', 'signatureDefaults', 'companyName', 'companyLogo'
        ));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->can('create guidance')) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $this->validateImages($request);

        $data = $this->buildData($request);
        $data['created_by'] = Auth::id();

        if (empty($data['no_bpom']) && $request->product_id) {
            $product = Product::find($request->product_id);
            $data['no_bpom'] = $product?->no_bpom;
        }

        $guidance = Guidance::create($data);
        $this->handleImages($guidance, $request);

        if ($request->ajax() || $request->wantsJson()) {
            session()->flash('success', 'Guidance berhasil dibuat.');
            return response()->json(['success' => true, 'message' => 'Guidance berhasil dibuat.', 'redirect' => route('marketing.guidance.index')]);
        }

        return redirect()->route('marketing.guidance.index')
            ->with('success', 'Guidance berhasil dibuat.');
    }

    public function show($id)
    {
        if (!auth()->user()->can('view guidance')) {
            abort(403);
        }

        $guidance = Guidance::with(['brand', 'product', 'creator'])->findOrFail($id);
        $page = 'Detail Guidance - ' . $guidance->doc_number;

        $activeCompany = auth()->user()->getActiveCompany();
        $companyLogo = $activeCompany?->logo_path
            ? asset('storage/' . $activeCompany->logo_path)
            : asset('assets/logo.png');

        return view('pages.admin.marketing.guidance.show', compact('page', 'guidance', 'companyLogo'));
    }

    public function edit($id)
    {
        if (!auth()->user()->can('edit guidance')) {
            abort(403);
        }

        $guidance = Guidance::with(['brand', 'product'])->findOrFail($id);
        $brands = Brand::with('customer')->orderBy('brand_name')->get();
        $page = 'Edit Guidance - ' . $guidance->doc_number;

        $activeCompany = auth()->user()->getActiveCompany();
        $companyName = $activeCompany?->nama ?? 'PT Nama Perusahaan';
        $companyLogo = $activeCompany?->logo_path
            ? asset('storage/' . $activeCompany->logo_path)
            : asset('assets/logo.png');
        $defaultTemplate = Guidance::defaultTemplate();
        $signatureDefaults = $this->signatureDefaults();

        return view('pages.admin.marketing.guidance.form', compact(
            'page', 'guidance', 'brands', 'companyName', 'companyLogo', 'defaultTemplate', 'signatureDefaults'
        ));
    }

    public function update(Request $request, $id)
    {
        if (!auth()->user()->can('edit guidance')) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $guidance = Guidance::findOrFail($id);
        $this->validateImages($request);
        $data = $this->buildData($request);
        $data['updated_by'] = Auth::id();

        $guidance->update($data);
        $this->handleImages($guidance, $request);

        if ($request->ajax() || $request->wantsJson()) {
            session()->flash('success', 'Guidance berhasil diperbarui.');
            return response()->json(['success' => true, 'message' => 'Guidance berhasil diperbarui.', 'redirect' => route('marketing.guidance.index')]);
        }

        return redirect()->route('marketing.guidance.index')
            ->with('success', 'Guidance berhasil diperbarui.');
    }

    private function buildData(Request $request)
    {
        $guidanceId = $request->route('guidance');

        $request->validate([
            'doc_number' => 'required|string|max:50|unique:t_guidance,doc_number' . ($guidanceId ? ',' . $guidanceId : ''),
            'effective_date' => 'nullable|date',
            'brand_id' => 'required|exists:m_brand,id',
            'product_id' => 'required|exists:m_products,id',
            'customer_id' => 'nullable|exists:m_customer,id',
        ]);

        $data = [
            'doc_number' => $request->doc_number,
            'effective_date' => $request->effective_date,
            'brand_id' => $request->brand_id,
            'product_id' => $request->product_id,
            'customer_id' => $request->customer_id,
            'no_bpom' => $request->no_bpom,
        ];

        // Primary Packaging - Multiple Blocks
        $primaryLabels = $request->input('primary_labels', []);
        $primaryValues = $request->input('primary_values', []);
        $primaryImages = $request->file('primary_images', []);
        $primaryImagePaths = $request->input('primary_image_paths', []);
        $primaryPackaging = [];
        $pImgIdx = 0;
        
        if (is_array($primaryLabels)) {
            foreach ($primaryLabels as $blockId => $labels) {
                $details = [];
                if (is_array($labels)) {
                    foreach ($labels as $i => $label) {
                        if (trim($label ?? '') || trim($primaryValues[$blockId][$i] ?? '')) {
                            $details[] = [
                                'label' => $label ?? '',
                                'value' => $primaryValues[$blockId][$i] ?? '',
                            ];
                        }
                    }
                }
                if (!empty($details)) {
                    $img = $primaryImagePaths[$pImgIdx] ?? '';
                    if (isset($primaryImages[$pImgIdx])) {
                        $img = ''; // Placeholder, actual storage handled in handleImages
                    }
                    $primaryPackaging[] = [
                        'image' => $img,
                        'details' => $details
                    ];
                }
                $pImgIdx++;
            }
        }
        $data['primary_packaging'] = $primaryPackaging;

        // Secondary Packaging - Multiple Blocks
        $secondaryLabels = $request->input('secondary_labels', []);
        $secondaryValues = $request->input('secondary_values', []);
        $secondaryImages = $request->file('secondary_images', []);
        $secondaryImagePaths = $request->input('secondary_image_paths', []);
        $secondaryPackaging = [];
        $sImgIdx = 0;
        
        if (is_array($secondaryLabels)) {
            foreach ($secondaryLabels as $blockId => $labels) {
                $details = [];
                if (is_array($labels)) {
                    foreach ($labels as $i => $label) {
                        if (trim($label ?? '') || trim($secondaryValues[$blockId][$i] ?? '')) {
                            $details[] = [
                                'label' => $label ?? '',
                                'value' => $secondaryValues[$blockId][$i] ?? '',
                            ];
                        }
                    }
                }
                if (!empty($details)) {
                    $img = $secondaryImagePaths[$sImgIdx] ?? '';
                    if (isset($secondaryImages[$sImgIdx])) {
                        $img = ''; // Placeholder, actual storage handled in handleImages
                    }
                    $secondaryPackaging[] = [
                        'image' => $img,
                        'details' => $details
                    ];
                }
                $sImgIdx++;
            }
        }
        $data['secondary_packaging'] = $secondaryPackaging;

        // Marking Design
        $markingTitles = $request->input('marking_section_titles', []);
        $markingDetailLabels = $request->input('marking_detail_labels', []);
        $markingDetailValues = $request->input('marking_detail_values', []);

        $sectionCounts = $request->input('marking_section_counts', []);
        $markingImages = $request->file('marking_images', []);
        $markingImagePaths = $request->input('marking_image_paths', []);
        $markingDesign = [];
        $detailIdx = 0;
        foreach ($markingTitles as $si => $title) {
            $details = [];
            $count = intval($sectionCounts[$si] ?? 0);
            for ($j = 0; $j < $count; $j++) {
                if (isset($markingDetailLabels[$detailIdx])) {
                    $details[] = [
                        'label' => $markingDetailLabels[$detailIdx] ?? '',
                        'value' => $markingDetailValues[$detailIdx] ?? '',
                    ];
                }
                $detailIdx++;
            }

            $images = [];
            $existingPaths = $markingImagePaths[$si] ?? [];
            $newFiles = $markingImages[$si] ?? [];
            $imgCount = max(count($existingPaths), count($newFiles));
            for ($i = 0; $i < $imgCount; $i++) {
                if (isset($newFiles[$i])) {
                    $images[] = '';
                } else {
                    $images[] = $existingPaths[$i] ?? '';
                }
            }

            $markingDesign[] = [
                'section_title' => $title ?? '',
                'images' => $images,
                'details' => $details,
            ];
        }
        $data['marking_design'] = $markingDesign;

        // Additional Notes
        $noteTitles = $request->input('note_titles', []);
        $notePoints = $request->input('note_points', []);
        $noteSectionCounts = $request->input('note_section_counts', []);
        $additionalNotes = [];
        $pointIdx = 0;
        foreach ($noteTitles as $ni => $title) {
            $points = [];
            $count = intval($noteSectionCounts[$ni] ?? 0);
            for ($j = 0; $j < $count; $j++) {
                if (isset($notePoints[$pointIdx])) {
                    $points[] = $notePoints[$pointIdx] ?? '';
                }
                $pointIdx++;
            }
            $additionalNotes[] = [
                'title' => $title ?? '',
                'points' => $points,
            ];
        }
        $data['additional_notes'] = $additionalNotes;

        // Signatures
        $sigRoles = $request->input('sig_roles', []);
        $sigNames = $request->input('sig_names', []);
        $sigPositions = $request->input('sig_positions', []);
        $sigDates = $request->input('sig_dates', []);
        $sigImages = $request->input('sig_images', []);
        $signatures = [];
        foreach ($sigRoles as $i => $role) {
            $signatures[] = [
                'role' => $role ?? '',
                'name' => $sigNames[$i] ?? '',
                'position' => $sigPositions[$i] ?? '',
                'date' => $sigDates[$i] ?? '',
                'signature_image' => $sigImages[$i] ?? '',
            ];
        }
        $data['signatures'] = $signatures;

        return $data;
    }

    private function validateImages(Request $request)
    {
        $rules = [];
        $attributeNames = [];

        if ($request->hasFile('primary_images')) {
            foreach ($request->file('primary_images') as $idx => $file) {
                if ($file instanceof \Illuminate\Http\UploadedFile) {
                    $key = "primary_images.{$idx}";
                    $rules[$key] = 'mimes:jpg,jpeg,png|max:2048';
                    $attributeNames[$key] = "Gambar Primary ke-" . ($idx + 1);
                }
            }
        }

        if ($request->hasFile('secondary_images')) {
            foreach ($request->file('secondary_images') as $idx => $file) {
                if ($file instanceof \Illuminate\Http\UploadedFile) {
                    $key = "secondary_images.{$idx}";
                    $rules[$key] = 'mimes:jpg,jpeg,png|max:2048';
                    $attributeNames[$key] = "Gambar Secondary ke-" . ($idx + 1);
                }
            }
        }

        if ($request->hasFile('marking_images')) {
            foreach ($request->file('marking_images') as $sectionIdx => $images) {
                if (is_array($images)) {
                    foreach ($images as $imgIdx => $file) {
                        if ($file instanceof \Illuminate\Http\UploadedFile) {
                            $key = "marking_images.{$sectionIdx}.{$imgIdx}";
                            $rules[$key] = 'mimes:jpg,jpeg,png|max:2048';
                            $attributeNames[$key] = "Gambar Marking Section {$sectionIdx} ke-" . ($imgIdx + 1);
                        }
                    }
                }
            }
        }

        if (!empty($rules)) {
            $request->validate($rules, [
                'mimes' => ':attribute harus berformat jpg, jpeg, atau png.',
                'max' => ':attribute maksimal 2MB.',
            ], $attributeNames);
        }
    }

    private function handleImages($guidance, $request)
    {
        $basePath = 'guidance/' . $guidance->id;
        $updated = false;

        if ($request->hasFile('primary_images')) {
            $primary = $guidance->primary_packaging ?? [];
            foreach ($request->file('primary_images') as $idx => $file) {
                if (isset($primary[$idx]) && $file->isValid()) {
                    $path = $file->store($basePath . '/primary', 'public');
                    $primary[$idx]['image'] = $path;
                    $updated = true;
                }
            }
            $guidance->primary_packaging = $primary;
        }

        if ($request->hasFile('secondary_images')) {
            $secondary = $guidance->secondary_packaging ?? [];
            foreach ($request->file('secondary_images') as $idx => $file) {
                if (isset($secondary[$idx]) && $file->isValid()) {
                    $path = $file->store($basePath . '/secondary', 'public');
                    $secondary[$idx]['image'] = $path;
                    $updated = true;
                }
            }
            $guidance->secondary_packaging = $secondary;
        }

        if ($request->hasFile('marking_images')) {
            $marking = $guidance->marking_design ?? [];
            foreach ($request->file('marking_images') as $sectionIdx => $images) {
                if (isset($marking[$sectionIdx])) {
                    $imgPaths = [];
                    foreach ($images as $file) {
                        if ($file->isValid()) {
                            $path = $file->store($basePath . '/marking', 'public');
                            $imgPaths[] = $path;
                        }
                    }
                    $marking[$sectionIdx]['images'] = $imgPaths;
                    $updated = true;
                }
            }
            $guidance->marking_design = $marking;
        }

        if ($updated) {
            $guidance->save();
        }
    }

    public function destroy($id)
    {
        if (!auth()->user()->can('delete guidance')) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $guidance = Guidance::findOrFail($id);
        $guidance->delete();

        return response()->json(['success' => true, 'message' => 'Guidance berhasil dihapus.']);
    }

    public function printPdf($id)
    {
        if (!auth()->user()->can('view guidance')) {
            abort(403);
        }

        $guidance = Guidance::with(['brand', 'product', 'creator'])->findOrFail($id);

        $pdf = new \App\Fpdf\GuidancePrintFpdf($guidance);
        return $pdf->build();
    }

    public function share(Request $request, $id)
    {
        $guidance = Guidance::with(['brand', 'product'])->findOrFail($id);
        $userIds = $request->user_ids;

        if (empty($userIds) || !is_array($userIds)) {
            return response()->json(['success' => false, 'message' => 'Pilih minimal 1 user.'], 422);
        }

        $brandName   = $guidance->brand?->brand_name ?? '-';
        $productName = $guidance->product?->name ?? '-';
        $link        = $guidance->share_url;

        foreach ($userIds as $userId) {
            Notification::create([
                'title'        => 'Guidance Kemasan: ' . $guidance->doc_number,
                'message'      => auth()->user()->name . ' membagikan guidance ' . $guidance->doc_number . ' (' . $brandName . ' - ' . $productName . '). Klik untuk lihat detail.',
                'type'         => 'info',
                'redirect_url' => $link,
                'from_user_id' => Auth::id(),
                'to_user_id'   => $userId,
            ]);
        }

        return response()->json(['success' => true, 'message' => 'Berhasil dibagikan ke ' . count($userIds) . ' user.']);
    }

    private function signatureDefaults()
    {
        $user = auth()->user();

        return [
            'name' => $user->name ?? '',
            'position' => $user->employee?->division?->division_name ?? '',
            'date' => now()->format('Y-m-d'),
            'signature_image' => $user->employee?->signature
                ? str_replace('storage/', '', $user->employee->signature)
                : '',
        ];
    }

    public function getCustomersByBrand($brandId)
    {
        $brand = Brand::with('customer', 'customers')->findOrFail($brandId);

        $customers = collect();
        if ($brand->customer) {
            $customers->push($brand->customer);
        }
        foreach ($brand->customers as $customer) {
            $customers->push($customer);
        }
        $customers = $customers->unique('id')->values();

        return response()->json($customers);
    }

    public function getProductsByBrand($brandId)
    {
        $products = Product::where('brand_id', $brandId)
            ->orderBy('name')
            ->get(['id', 'name', 'no_bpom']);

        return response()->json($products);
    }

    public function getDocNumber($brandId)
    {
        $brand = Brand::with('customer')->findOrFail($brandId);
        $customerCode = $brand->customer?->code_cust;

        if (!$customerCode) {
            return response()->json(['doc_number' => '']);
        }

        $docNumber = Guidance::getNextDocNumber($customerCode);

        return response()->json(['doc_number' => $docNumber]);
    }
}
