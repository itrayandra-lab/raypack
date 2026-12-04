<?php

namespace App\Http\Controllers\Admin\Qc;

use App\Fpdf\QcSpecificationPrintFpdf;
use App\Http\Controllers\Controller;
use App\Models\IngredientsTechnical;
use App\Models\KopBatchRecord;
use App\Models\PackagingType;
use App\Models\Product;
use App\Models\QcSpecification;
use App\Support\QcUnit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

/**
 * Spesifikasi QC: satu controller untuk bahan baku, bahan pengemas, ruahan dan produk jadi.
 * Jenis ditentukan oleh slug URL; permission dicek per jenis (view/create/edit/delete spesifikasi ...).
 */
class QcSpecificationController extends Controller
{
    public function index(Request $request, string $slug)
    {
        $type = $this->resolveType($slug);
        $this->authorizeAction($type, 'view');

        if ($request->ajax()) {
            return $this->datatable($request, $type);
        }

        $page = QcSpecification::TYPES[$type]['label'];
        $cfg = QcSpecification::TYPES[$type];

        $counts = $this->counts($type);

        return view('pages.admin.qc.specification.index', compact('page', 'type', 'slug', 'cfg', 'counts'));
    }

    public function create(Request $request, string $slug)
    {
        $type = $this->resolveType($slug);
        $this->authorizeAction($type, 'create');

        $page = QcSpecification::TYPES[$type]['label'];
        $cfg = QcSpecification::TYPES[$type];
        $spec = new QcSpecification(['type' => $type]);
        $items = collect(QcSpecification::defaultPoints($type))->map(fn ($p) => [
            'specification_point' => $p,
            'specification' => '',
            'method' => '',
        ])->values();

        $prefill = $this->prefill($request, $type);
        if ($type === QcSpecification::TYPE_BULK && $prefill) {
            $specifications = $prefill['specifications'] ?? [];
            $items = $items->map(function ($item) use ($specifications) {
                $item['specification'] = $specifications[$item['specification_point']] ?? '';

                return $item;
            });
        }

        return view('pages.admin.qc.specification.form', compact('page', 'type', 'slug', 'cfg', 'spec', 'items', 'prefill'));
    }

    public function store(Request $request, string $slug)
    {
        $type = $this->resolveType($slug);
        $this->authorizeAction($type, 'create');

        $data = $this->validated($request, $type);

        $createdId = null;
        DB::transaction(function () use ($request, $type, $data, &$createdId) {
            $spec = QcSpecification::create($this->headerData($request, $type, $data) + [
                'company_id' => $this->userCompanyId(),
                'created_by' => auth()->id(),
            ]);
            $this->syncItems($spec, $data['items']);
            $createdId = $spec->id;
        });

        return $this->done($request, 'Spesifikasi berhasil disimpan.', route('qc.specifications.index', $slug), ['id' => $createdId]);
    }

    public function show(string $slug, QcSpecification $specification)
    {
        $type = $this->resolveType($slug);
        $this->authorizeAction($type, 'view');
        abort_unless($specification->type === $type, 404);

        $page = QcSpecification::TYPES[$type]['label'];
        $cfg = QcSpecification::TYPES[$type];
        $specification->load([
            'items', 'creator',
            'ingredientTechnical.supplier',
            'packagingType.supplier', 'packagingType.product.brand', 'packagingType.uom',
            'product.brand', 'formula',
        ]);
        $spec = $specification;

        return view('pages.admin.qc.specification.show', compact('page', 'type', 'slug', 'cfg', 'spec'));
    }

    public function edit(string $slug, QcSpecification $specification)
    {
        $type = $this->resolveType($slug);
        $this->authorizeAction($type, 'edit');
        abort_unless($specification->type === $type, 404);

        $page = QcSpecification::TYPES[$type]['label'];
        $cfg = QcSpecification::TYPES[$type];
        $specification->load(['items', 'ingredientTechnical.supplier', 'packagingType.supplier', 'packagingType.product.brand', 'packagingType.uom', 'product.brand', 'formula']);
        $spec = $specification;
        $items = $spec->items->map(fn ($i) => [
            'specification_point' => $i->specification_point,
            'specification' => QcUnit::normalize($i->specification_point, $i->specification),
            'method' => $i->method,
        ])->values();

        $prefill = null;

        return view('pages.admin.qc.specification.form', compact('page', 'type', 'slug', 'cfg', 'spec', 'items', 'prefill'));
    }

    public function update(Request $request, string $slug, QcSpecification $specification)
    {
        $type = $this->resolveType($slug);
        $this->authorizeAction($type, 'edit');
        abort_unless($specification->type === $type, 404);

        $data = $this->validated($request, $type, $specification);

        DB::transaction(function () use ($request, $type, $data, $specification) {
            $header = $this->headerData($request, $type, $data, $specification) + ['updated_by' => auth()->id()];
            $specification->update($header);
            $this->syncItems($specification, $data['items']);
        });

        return $this->done($request, 'Spesifikasi berhasil diperbarui.', route('qc.specifications.index', $slug));
    }

    public function destroy(Request $request, string $slug, QcSpecification $specification)
    {
        $type = $this->resolveType($slug);
        $this->authorizeAction($type, 'delete');
        abort_unless($specification->type === $type, 404);

        if ($specification->image) {
            Storage::disk('public')->delete($specification->image);
        }
        $specification->delete();

        return $this->done($request, 'Spesifikasi berhasil dihapus.', route('qc.specifications.index', $slug));
    }

    /** Lembar spesifikasi PDF dengan kop Batch Record sesuai jenis. */
    public function pdf(Request $request, string $slug, QcSpecification $specification)
    {
        $type = $this->resolveType($slug);
        $this->authorizeAction($type, 'view');
        abort_unless($specification->type === $type, 404);

        $specification->load([
            'items',
            'ingredientTechnical.supplier',
            'packagingType.supplier', 'packagingType.product.brand', 'packagingType.uom',
            'product.brand', 'formula',
        ]);

        $kop = KopBatchRecord::with(['preparedBy.employee', 'reviewedBy.employee', 'approvedBy.employee', 'replaces'])
            ->where('is_active', true)
            ->where('type', QcSpecification::TYPES[$type]['kop'])
            ->latest()
            ->first();

        $pdf = new QcSpecificationPrintFpdf($specification, $kop);
        $content = $pdf->build();

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($request->boolean('download') ? 'attachment' : 'inline') . '; filename="' . $pdf->getFilename() . '"',
        ]);
    }

    /** Pencarian bahan/kemasan/produk untuk Select2 di form. */
    public function search(Request $request, string $slug)
    {
        $type = $this->resolveType($slug);
        abort_unless(
            auth()->user()->can('create ' . QcSpecification::TYPES[$type]['permission'])
            || auth()->user()->can('edit ' . QcSpecification::TYPES[$type]['permission']),
            403
        );

        $q = trim((string) $request->get('q', ''));

        if ($type === QcSpecification::TYPE_PACKAGING) {
            $result = PackagingType::search($q, ['limit' => 20, 'page' => (int) $request->get('page', 1)]);
            $types = PackagingType::whereIn('id', collect($result['results'])->pluck('id'))->pluck('package_name', 'id');
            $result['results'] = collect($result['results'])->map(fn ($r) => $r + ['physical_form' => $types[$r['id']] ?? null])->values();

            return response()->json($result);
        }

        if ($type === QcSpecification::TYPE_RAW_MATERIAL) {
            $items = IngredientsTechnical::query()
                ->with('supplier:id,prefix,supplier_name')
                ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                    $sub->where('ingredient_name', 'like', "%{$q}%")->orWhere('ingredient_code', 'like', "%{$q}%");
                }))
                ->orderBy('ingredient_name')
                ->limit(20)
                ->get();

            return response()->json(['results' => $items->map(fn ($i) => [
                'id' => $i->id,
                'text' => ($i->ingredient_code ? $i->ingredient_code . ' — ' : '') . $i->ingredient_name
                    . ($i->supplier?->full_name ? ' — ' . $i->supplier->full_name : ''),
                'physical_form' => $i->dosage_form,
            ])]);
        }

        $products = Product::query()
            ->with(['formulation:id,formula_no', 'brand:id,brand_name'])
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhereHas('brand', fn ($b) => $b->where('brand_name', 'like', "%{$q}%"));
            }))
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'brand_id', 'no_bpom', 'formulation_id']);

        return response()->json(['results' => $products->map(fn ($p) => [
            'id' => $p->id,
            'text' => trim(($p->brand?->brand_name ?? '') . ' ' . $p->name),
            'no_bpom' => $p->no_bpom,
            'formula_id' => $p->formulation_id,
            'formula_no' => $p->formulation?->formula_no,
        ])]);
    }

    /**
     * Job list QC: seluruh bahan baku teknis / kemasan / produk beserta status spesifikasinya.
     * Filter status: belum (default), sudah, semua.
     */
    private function datatable(Request $request, string $type)
    {
        $user = auth()->user();
        $perm = QcSpecification::TYPES[$type]['permission'];
        $slug = QcSpecification::TYPES[$type]['slug'];

        if ($type === QcSpecification::TYPE_RAW_MATERIAL) {
            $base = 'm_ingredients_technical';
            $subjectCol = 'ingredient_technical_id';
            $nameCol = 'm_ingredients_technical.ingredient_name';
            $extraCol = "TRIM(CONCAT_WS(' ', NULLIF(sp.prefix, ''), sp.supplier_name))";
            $query = IngredientsTechnical::query()
                ->leftJoin('m_supplier as sp', 'sp.id', '=', 'm_ingredients_technical.supplier_id');
        } elseif ($type === QcSpecification::TYPE_PACKAGING) {
            $base = 'm_packaging_type';
            $subjectCol = 'packaging_type_id';
            $nameCol = 'm_packaging_type.package_name';
            $extraCol = "TRIM(CONCAT_WS(' ', NULLIF(sp.prefix, ''), sp.supplier_name))";
            $query = PackagingType::query()
                ->with(['product.brand', 'uom'])
                ->leftJoin('m_supplier as sp', 'sp.id', '=', 'm_packaging_type.supplier_id')
                ->leftJoin('m_products as pp', 'pp.id', '=', 'm_packaging_type.product_id')
                ->leftJoin('m_brand as pb', 'pb.id', '=', 'pp.brand_id');
            // Pencarian nama kemasan juga mencakup brand + nama produk (sama seperti nama tampilan).
            $searchNameCol = "CONCAT_WS(' ', pb.brand_name, pp.name, m_packaging_type.package_name)";
        } else {
            $base = 'm_products';
            $subjectCol = 'product_id';
            // Nama produk = nama brand + nama produk
            $nameCol = "TRIM(CONCAT(COALESCE(bd.brand_name, ''), ' ', m_products.name))";
            if ($type === QcSpecification::TYPE_BULK) {
                $extraCol = 'f.formula_no';
                $query = Product::query()->leftJoin('t_formula as f', 'f.id', '=', 'm_products.formulation_id');
            } else {
                $extraCol = 'm_products.no_bpom';
                $query = Product::query();
                if ($type === QcSpecification::TYPE_FINISHED_GOOD) {
                    // Produk jadi: hanya produk yang punya kemasan bertipe Primary.
                    $query->whereExists(fn ($q) => $q->select(DB::raw(1))->from('m_packaging_type as pk')
                        ->whereColumn('pk.product_id', 'm_products.id')
                        ->where('pk.type', 'Primary')->where('pk.is_active', true)->whereNull('pk.deleted_at'));
                }
            }
            $query->leftJoin('m_brand as bd', 'bd.id', '=', 'm_products.brand_id');
        }

        $history = $type === QcSpecification::TYPE_BULK && $request->get('status') === 'riwayat';

        if ($history) {
            // Riwayat ruahan: spesifikasi milik formulasi lama (produk sudah ganti formulasi). Tetap bisa dilihat/dicetak.
            $base = 't_qc_specification';
            $nameCol = "TRIM(CONCAT(COALESCE(bd.brand_name, ''), ' ', p.name))";
            $extraCol = 'f.formula_no';
            $query = QcSpecification::query()
                ->join('m_products as p', 'p.id', '=', 't_qc_specification.product_id')
                ->leftJoin('m_brand as bd', 'bd.id', '=', 'p.brand_id')
                ->leftJoin('t_formula as f', 'f.id', '=', 't_qc_specification.formula_id')
                ->where('t_qc_specification.type', $type)
                ->whereRaw('NOT (t_qc_specification.formula_id <=> p.formulation_id)')
                ->whereNull('p.deleted_at')
                ->leftJoin('t_qc_specification as s', 's.id', '=', 't_qc_specification.id');
        } else {
            $query->leftJoin('t_qc_specification as s', function ($join) use ($base, $subjectCol, $type) {
                $join->on('s.' . $subjectCol, '=', $base . '.id')->where('s.type', '=', $type);
                // Ruahan: spesifikasi dihitung per produk + no formulasi aktif produk saat ini.
                if ($type === QcSpecification::TYPE_BULK) {
                    $join->whereRaw('s.formula_id <=> m_products.formulation_id');
                }
            });
        }

        // Nama merek dan produk hanya ada pada spesifikasi ruahan dan produk jadi.
        $productBased = in_array($type, [QcSpecification::TYPE_BULK, QcSpecification::TYPE_FINISHED_GOOD], true);

        $query->leftJoin('m_company as c', 'c.id', '=', 's.company_id')
            ->leftJoin('users as u', 'u.id', '=', 's.created_by')
            ->select(
                $base . '.id',
                DB::raw($nameCol . ' as subject_name'),
                DB::raw($extraCol . ' as extra_name'),
                's.id as spec_id',
                DB::raw(($productBased ? ($history ? 'p.name' : 'm_products.name') : 'NULL') . ' as product_raw'),
                DB::raw(($productBased ? 'bd.brand_name' : 'NULL') . ' as brand_raw'),
                DB::raw('(select count(*) from t_qc_specification_item i where i.qc_specification_id = s.id) as items_count'),
                'c.nama as company_name',
                'u.name as created_by_name'
            );

        $status = $request->get('status', 'belum');
        if ($history) {
            // sudah difilter di atas
        } elseif ($status === 'belum') {
            $query->whereNull('s.id');
        } elseif ($status === 'sudah') {
            $query->whereNotNull('s.id');
        }

        // Kemasan: kolom base dibutuhkan formatDisplayName dan eager load relasi.
        if ($type === QcSpecification::TYPE_PACKAGING) {
            $query->addSelect('m_packaging_type.package_name', 'm_packaging_type.product_id', 'm_packaging_type.netto', 'm_packaging_type.uom_id');
        }

        return DataTables::of($query)
            ->addIndexColumn()
            ->filterColumn('subject_name', fn ($q, $kw) => $type === QcSpecification::TYPE_PACKAGING
                ? $q->matchesDisplay($kw)
                : $q->whereRaw($nameCol . ' like ?', ["%{$kw}%"]))
            ->filterColumn('extra_name', fn ($q, $kw) => $type === QcSpecification::TYPE_PACKAGING
                ? $q->matchesDisplay($kw)
                : $q->whereRaw($extraCol . ' like ?', ["%{$kw}%"]))
            ->orderColumn('subject_name', 'subject_name $1')
            ->orderColumn('extra_name', 'extra_name $1')
            ->addColumn('subject_label', function ($r) use ($type, $productBased) {
                return $type === QcSpecification::TYPE_PACKAGING
                    ? QcSpecification::packagingDisplayName($r)
                    : ($productBased
                        ? (QcSpecification::formatBrandProduct($r->brand_raw, $r->product_raw) ?: '-')
                        : ($r->subject_name ?? '-'));
            })
            ->addColumn('extra_label', fn ($r) => $r->extra_name ?: '-')
            ->addColumn('status_label', fn ($r) => $history
                ? '<span class="label label-default">Formulasi lama</span>'
                : ($r->spec_id
                    ? '<span class="label label-success">Sudah ada</span>'
                    : '<span class="label label-warning">Belum dibuat</span>'))
            ->addColumn('company_label', fn ($r) => $r->company_name ?: '-')
            ->addColumn('creator_label', fn ($r) => $r->created_by_name ?: '-')
            ->editColumn('items_count', fn ($r) => $r->spec_id ? (int) $r->items_count : '-')
            ->addColumn('action', function ($r) use ($user, $perm, $slug) {
                if (! $r->spec_id) {
                    return $user->can('create ' . $perm)
                        ? '<a href="' . route('qc.specifications.create', [$slug, 'subject' => $r->id]) . '" class="btn btn-primary btn-xs"><i class="fa fa-plus"></i> Buat Spesifikasi</a>'
                        : '<span class="text-muted">-</span>';
                }

                // Spesifikasi sudah ada: aksi dalam dropdown (PDF, Edit, Hapus)
                $html = '<div class="btn-group">
                    <button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown">
                        <i class="fa fa-cog"></i> Aksi <span class="caret"></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-right">
                        <li><a href="' . route('qc.specifications.show', [$slug, $r->spec_id]) . '"><i class="fa fa-eye"></i> Detail</a></li>
                        <li><a href="' . route('qc.specifications.pdf', [$slug, $r->spec_id]) . '" target="_blank" rel="noopener"><i class="fa fa-file-pdf-o"></i> PDF</a></li>';
                if ($user->can('edit ' . $perm)) {
                    $html .= '<li><a href="' . route('qc.specifications.edit', [$slug, $r->spec_id]) . '"><i class="fa fa-edit"></i> Edit</a></li>';
                }
                if ($user->can('delete ' . $perm)) {
                    $html .= '<li class="divider"></li><li><a href="#" class="btn-delete-spec text-danger" data-url="' . route('qc.specifications.destroy', [$slug, $r->spec_id]) . '"><i class="fa fa-trash"></i> Hapus</a></li>';
                }

                return $html . '</ul></div>';
            })
            ->rawColumns(['status_label', 'action'])
            ->with('counts', $this->counts($type))
            ->make(true);
    }

    /** Angka untuk card filter: belum, sudah, semua (+ riwayat formulasi lama untuk ruahan). */
    private function counts(string $type): array
    {
        $spec = DB::table('t_qc_specification as s')->where('s.type', $type);
        $history = null;

        if ($type === QcSpecification::TYPE_RAW_MATERIAL) {
            $total = IngredientsTechnical::count();
            $done = (clone $spec)->join('m_ingredients_technical as t', 't.id', '=', 's.ingredient_technical_id')
                ->whereNull('t.deleted_at')->distinct()->count('t.id');
        } elseif ($type === QcSpecification::TYPE_PACKAGING) {
            $total = PackagingType::count();
            $done = (clone $spec)->join('m_packaging_type as t', 't.id', '=', 's.packaging_type_id')
                ->whereNull('t.deleted_at')->distinct()->count('t.id');
        } else {
            $primaryOnly = fn ($q) => $q->whereExists(fn ($x) => $x->select(DB::raw(1))->from('m_packaging_type as pk')
                ->whereColumn('pk.product_id', 't.id')->where('pk.type', 'Primary')
                ->where('pk.is_active', true)->whereNull('pk.deleted_at'));
            $total = DB::table('m_products as t')->whereNull('t.deleted_at')
                ->when($type === QcSpecification::TYPE_FINISHED_GOOD, $primaryOnly)->count();
            $joined = (clone $spec)->join('m_products as t', 't.id', '=', 's.product_id')->whereNull('t.deleted_at')
                ->when($type === QcSpecification::TYPE_FINISHED_GOOD, $primaryOnly);
            if ($type === QcSpecification::TYPE_BULK) {
                $done = (clone $joined)->whereRaw('s.formula_id <=> t.formulation_id')->distinct()->count('t.id');
                $history = (clone $joined)->whereRaw('NOT (s.formula_id <=> t.formulation_id)')->count('s.id');
            } else {
                $done = (clone $joined)->distinct()->count('t.id');
            }
        }

        $counts = ['belum' => max(0, $total - $done), 'sudah' => $done, 'semua' => $total];
        if ($history !== null) {
            $counts['riwayat'] = $history;
        }

        return $counts;
    }

    /** Data awal form dari tombol "Buat Spesifikasi" di job list (?subject=ID). */
    private function prefill(Request $request, string $type): ?array
    {
        $id = (int) $request->query('subject');
        if (! $id) {
            return null;
        }

        if ($type === QcSpecification::TYPE_RAW_MATERIAL) {
            $i = IngredientsTechnical::with('supplier:id,prefix,supplier_name')->find($id);

            return $i ? ['id' => $i->id, 'text' => $i->ingredient_name . ($i->supplier?->full_name ? ' — ' . $i->supplier->full_name : ''), 'physical_form' => $i->dosage_form] : null;
        }
        if ($type === QcSpecification::TYPE_PACKAGING) {
            $pt = PackagingType::with(['product.brand', 'uom'])->find($id);

            return $pt ? ['id' => $pt->id, 'text' => PackagingType::formatDisplayName($pt), 'physical_form' => $pt->package_name] : null;
        }
        $p = Product::with(['formulation:id,formula_no', 'formulation.specification', 'brand:id,brand_name'])->find($id);
        if (! $p) {
            return null;
        }

        $prefill = [
            'id' => $p->id,
            'text' => trim(($p->brand?->brand_name ?? '') . ' ' . $p->name),
            'no_bpom' => $p->no_bpom,
            'formula_id' => $p->formulation_id,
            'formula_no' => $p->formulation?->formula_no,
        ];

        if ($type === QcSpecification::TYPE_BULK) {
            $rndSpecification = $p->formulation?->specification;
            $normalize = static function ($value): string {
                $value = trim((string) ($value ?? ''));

                return $value === '-' ? '' : $value;
            };

            $prefill['physical_form'] = $normalize($rndSpecification?->form_types);
            $prefill['specifications'] = [
                'Warna' => $normalize($rndSpecification?->color),
                'Bentuk Sediaan' => $normalize($rndSpecification?->form_types),
                'Bau' => $normalize($rndSpecification?->odor),
                'pH' => $normalize($rndSpecification?->ph_standard),
                'Rotor' => $normalize($rndSpecification?->viscosity_standard_rotor),
                'Revs' => $normalize($rndSpecification?->revs_standard),
                'Angel' => $normalize($rndSpecification?->angle_standard),
                'Viskositas' => $normalize($rndSpecification?->range_standard),
                'Berat Jenis' => $normalize($rndSpecification?->density_standard),
                'Homogenitas' => $normalize($rndSpecification?->homogeneity),
            ];
        }

        return $prefill;
    }

    private function validated(Request $request, string $type, ?QcSpecification $current = null): array
    {
        $subjectKey = match ($type) {
            QcSpecification::TYPE_RAW_MATERIAL => 'ingredient_technical_id',
            QcSpecification::TYPE_PACKAGING => 'packaging_type_id',
            default => 'product_id',
        };
        $subjectTable = match ($type) {
            QcSpecification::TYPE_RAW_MATERIAL => 'm_ingredients_technical',
            QcSpecification::TYPE_PACKAGING => 'm_packaging_type',
            default => 'm_products',
        };

        // Ruahan: formulasi ditentukan server (formulasi aktif produk; spesifikasi lama tetap pada formulasinya).
        $formulaId = null;
        if ($type === QcSpecification::TYPE_BULK) {
            $formulaId = ($current && (int) $current->product_id === (int) $request->input('product_id'))
                ? $current->formula_id
                : Product::where('id', $request->input('product_id'))->value('formulation_id');

            // Dibuat dari halaman Checking Ruahan: ikuti formulasi batch yang sedang dicek.
            if (! $current && $request->filled('formula_id') && \App\Models\Formula::whereKey($request->input('formula_id'))->exists()) {
                $formulaId = (int) $request->input('formula_id');
            }
        }

        $rules = [
            $subjectKey => [
                'required',
                Rule::exists($subjectTable, 'id'),
                Rule::unique('t_qc_specification', $subjectKey)
                    ->where(function ($q) use ($type, $formulaId) {
                        $q->where('type', $type);
                        if ($type === QcSpecification::TYPE_BULK) {
                            $formulaId ? $q->where('formula_id', $formulaId) : $q->whereNull('formula_id');
                        }
                    })
                    ->ignore($current?->id),
            ],
            'physical_form' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.specification_point' => 'nullable|string|max:255',
            'items.*.specification' => 'nullable|string|max:5000',
            'items.*.method' => 'nullable|string|max:255',
        ];
        if (in_array($type, [QcSpecification::TYPE_FINISHED_GOOD, QcSpecification::TYPE_PACKAGING], true)) {
            // JPG/PNG saja agar bisa dirender ke PDF
            $rules['image'] = 'nullable|file|mimes:jpg,jpeg,png|max:5120';
        }

        $data = $request->validate($rules, [
            $subjectKey . '.required' => 'Pilih data terlebih dahulu.',
            $subjectKey . '.unique' => $type === QcSpecification::TYPE_BULK
                ? 'Spesifikasi produk ini dengan no formulasi tersebut sudah ada. Edit spesifikasi yang sudah ada.'
                : 'Spesifikasi untuk data ini sudah ada. Edit spesifikasi yang sudah ada.',
        ]);
        $data['formula_id'] = $formulaId;

        $data['items'] = collect($data['items'])
            ->filter(fn ($i) => filled($i['specification_point'] ?? null))
            ->values()
            ->all();

        if (empty($data['items'])) {
            throw ValidationException::withMessages(['items' => 'Isi minimal satu poin spesifikasi.']);
        }

        // Poin tes sudah baku: hanya poin bawaan jenis ini (atau poin yang sudah tersimpan di spesifikasi ini).
        $allowed = array_merge(
            QcSpecification::defaultPoints($type),
            $current ? $current->items()->pluck('specification_point')->all() : []
        );
        foreach ($data['items'] as $item) {
            if (! in_array(trim($item['specification_point']), $allowed, true)) {
                throw ValidationException::withMessages(['items' => 'Poin pengecekan tidak valid: ' . $item['specification_point']]);
            }
        }

        return $data;
    }

    private function headerData(Request $request, string $type, array $data, ?QcSpecification $current = null): array
    {
        $header = ['type' => $type, 'physical_form' => $data['physical_form'] ?? null];

        if ($type === QcSpecification::TYPE_RAW_MATERIAL) {
            $header['ingredient_technical_id'] = $data['ingredient_technical_id'];
        } elseif ($type === QcSpecification::TYPE_PACKAGING) {
            $header['packaging_type_id'] = $data['packaging_type_id'];
        } else {
            $header['product_id'] = $data['product_id'];
        }
        if ($type === QcSpecification::TYPE_BULK) {
            $header['formula_id'] = $data['formula_id'] ?? null;
        }
        if (in_array($type, [QcSpecification::TYPE_FINISHED_GOOD, QcSpecification::TYPE_PACKAGING], true) && $request->hasFile('image')) {
            if ($current?->image) {
                Storage::disk('public')->delete($current->image);
            }
            $header['image'] = $request->file('image')->store('qc_specifications', 'public');
        }

        return $header;
    }

    private function syncItems(QcSpecification $spec, array $items): void
    {
        $spec->items()->delete();
        $now = now();
        $isBulk = $spec->type === QcSpecification::TYPE_BULK;
        $spec->items()->insert(array_map(function ($i) use ($spec, $now, $isBulk) {
            $point = trim($i['specification_point']);
            $value = QcUnit::normalize($point, $i['specification'] ?? null);
            $method = $i['method'] ?? null;
            if ($isBulk) {
                // Ruahan: Warna, Bentuk Sediaan, Bau, Homogenitas dan semua metode otomatis proper case.
                if (QcSpecification::isProperPoint($point)) {
                    $value = QcSpecification::properCase($value);
                }
                $method = QcSpecification::properCase($method);
            }

            return [
            'qc_specification_id' => $spec->id,
            'specification_point' => $point,
            'specification' => $value,
            'method' => $method,
            'created_at' => $now,
            'updated_at' => $now,
            ];
        }, $items));
    }

    /** Company user yang menginput; bila sesi "semua company", pakai company pertama user. */
    private function userCompanyId(): ?int
    {
        $user = auth()->user();
        $active = $user->getActiveCompanyId();
        if (is_numeric($active)) {
            return (int) $active;
        }

        return $user->companies()->value('m_company.id');
    }

    private function resolveType(string $slug): string
    {
        $type = QcSpecification::typeBySlug($slug);
        abort_if($type === null, 404);

        return $type;
    }

    private function authorizeAction(string $type, string $action): void
    {
        abort_unless(auth()->user()->can($action . ' ' . QcSpecification::TYPES[$type]['permission']), 403);
    }

    private function done(Request $request, string $message, string $redirect, array $extra = [])
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $message, 'redirect' => $redirect] + $extra);
        }

        return redirect($redirect)->with('success', $message);
    }
}
