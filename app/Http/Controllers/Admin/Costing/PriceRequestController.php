<?php

namespace App\Http\Controllers\Admin\Costing;

use App\Http\Controllers\Controller;
use App\Models\PriceRequest;
use App\Models\Quotation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class PriceRequestController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view price requests'), 403);

        if ($request->ajax()) {
            $query = $this->scopeToCompany(PriceRequest::query())
                ->with(['customer:id,nama_customer', 'requester:id,name', 'quotation:id,quotation_no'])
                ->withCount('items')
                ->latest('id');

            $canDelete = auth()->user()->can('delete price requests');
            $canAttach = $this->canAttachQuotation();
            $canViewAllColumns = auth()->user()->can('view all column price requests');

            $table = DataTables::eloquent($query)
                ->addIndexColumn()
                ->addColumn('customer_name', fn (PriceRequest $row) => e($row->customer?->nama_customer ?? '-'))
                ->addColumn('quotation_no', function (PriceRequest $row) {
                    if (! $row->quotation) {
                        return '-';
                    }

                    return '<a href="' . e(route('costing.quotations.show', $row->quotation_id)) . '">'
                        . e($row->quotation->quotation_no) . '</a>';
                })
                ->addColumn('requester', fn (PriceRequest $row) => e($row->requester?->name ?? '-'))
                ->addColumn('action', function (PriceRequest $row) use ($canDelete, $canAttach) {
                    $html = '<div class="btn-group">'
                        . '<button type="button" class="btn btn-default btn-xs dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">Aksi <span class="caret"></span></button>'
                        . '<ul class="dropdown-menu dropdown-menu-right">'
                        . '<li><a href="' . e(route('costing.price-requests.show', $row)) . '"><i class="fa fa-eye"></i> Detail</a></li>';

                    if ($canAttach) {
                        $html .= '<li><a href="javascript:void(0);" class="btn-open-price-request-quotation"'
                            . ' data-url="' . e(route('costing.price-requests.attach-quotation', $row)) . '"'
                            . ' data-quotation-id="' . e($row->quotation_id ?? '') . '"'
                            . ' data-quotation-text="' . e($row->quotation?->quotation_no ?? '') . '">'
                            . '<i class="fa fa-file-text-o"></i> Penawaran Harga</a></li>';
                    }

                    if ($canDelete) {
                        $html .= '<li role="separator" class="divider"></li>'
                            . '<li><a href="javascript:void(0);" class="text-danger btn-delete-price-request" data-url="'
                            . e(route('costing.price-requests.destroy', $row)) . '"><i class="fa fa-trash"></i> Hapus</a></li>';
                    }

                    return $html . '</ul></div>';
                })
                ->editColumn('created_at', fn (PriceRequest $row) => $row->created_at?->format('d/m/Y H:i'))
                ->rawColumns(['customer_name', 'quotation_no', 'requester', 'action']);

            // Tanpa izin view all column, kolom pengaju & tanggal tidak dikirim sama sekali (tidak cukup disembunyikan di tampilan).
            if (! $canViewAllColumns) {
                $table->removeColumn('requested_by', 'created_at', 'requester');
            }

            return $table->make(true);
        }

        return view('pages.admin.costing.price-requests.index', ['page' => 'Permintaan Harga']);
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('create price requests'), 403);

        $validated = $request->validate([
            'customer_id' => ['required', 'integer', 'exists:m_customer,id'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.formula_id' => ['nullable', 'integer', 'exists:t_formula,id'],
            'items.*.description' => ['required', 'string', 'max:2000'],
        ], [
            'customer_id.required' => 'Customer wajib dipilih.',
            'items.required' => 'Tambahkan minimal satu item request harga.',
            'items.*.description.required' => 'Deskripsi brief pada setiap item wajib diisi.',
        ]);

        $priceRequest = DB::transaction(function () use ($validated) {
            $priceRequest = PriceRequest::create([
                'request_no' => PriceRequest::nextNumber(),
                'customer_id' => $validated['customer_id'],
                'status' => 'new',
                'requested_by' => auth()->id(),
                'company_id' => $this->companyIdForCreate(),
            ]);

            $priceRequest->items()->createMany(array_map(fn (array $item) => [
                'formula_id' => $item['formula_id'] ?? null,
                'description' => $item['description'],
            ], $validated['items']));

            return $priceRequest;
        });

        return response()->json([
            'message' => 'Request harga ' . $priceRequest->request_no . ' berhasil diajukan.',
            'redirect_url' => route('costing.price-requests.index'),
        ]);
    }

    public function show(PriceRequest $priceRequest)
    {
        abort_unless(auth()->user()->can('view price requests'), 403);
        $this->abortIfOutsideCompany($priceRequest);

        $priceRequest->load(['customer:id,nama_customer', 'requester:id,name', 'quotation:id,quotation_no', 'items.formula:id,formula_no,product_name']);

        return view('pages.admin.costing.price-requests.show', ['page' => 'Permintaan Harga', 'priceRequest' => $priceRequest]);
    }

    /** Pencarian quotation untuk dropdown modal Penawaran Harga (select2). */
    public function searchQuotations(Request $request)
    {
        abort_unless($this->canAttachQuotation(), 403);

        $term = trim((string) $request->query('q', ''));
        $page = max(1, (int) $request->query('page', 1));

        $quotations = Quotation::query()
            ->select('t_quotations.id', 't_quotations.quotation_no', 't_quotations.customer_id')
            ->with('customer:id,nama_customer')
            ->when($term !== '', fn ($query) => $query->where('quotation_no', 'like', "%{$term}%"))
            ->orderByDesc('id')
            ->offset(($page - 1) * 20)
            ->limit(21)
            ->get();

        $hasMore = $quotations->count() > 20;

        return response()->json([
            'results' => $quotations->take(20)->map(fn (Quotation $q) => [
                'id' => $q->id,
                'text' => $q->quotation_no . ($q->customer?->nama_customer ? ' - ' . $q->customer->nama_customer : ''),
            ])->values(),
            'pagination' => ['more' => $hasMore],
        ]);
    }

    /** Hubungkan request harga ke quotation. */
    public function attachQuotation(Request $request, PriceRequest $priceRequest)
    {
        abort_unless($this->canAttachQuotation(), 403);
        $this->abortIfOutsideCompany($priceRequest);

        $validated = $request->validate([
            'quotation_id' => ['required', 'integer', 'exists:t_quotations,id'],
        ], [
            'quotation_id.required' => 'Pilih nomor penawaran harga terlebih dahulu.',
        ]);

        $priceRequest->update(['quotation_id' => $validated['quotation_id']]);

        return response()->json([
            'message' => 'Penawaran harga berhasil dihubungkan ke request ' . $priceRequest->request_no . '.',
        ]);
    }

    public function destroy(PriceRequest $priceRequest)
    {
        abort_unless(auth()->user()->can('delete price requests'), 403);
        $this->abortIfOutsideCompany($priceRequest);

        $requestNo = $priceRequest->request_no;
        $priceRequest->delete(); // item ikut terhapus lewat cascadeOnDelete

        return response()->json([
            'message' => 'Request harga ' . $requestNo . ' berhasil dihapus.',
        ]);
    }

    /** Penawaran harga dihubungkan oleh user yang punya akses menu Quotation. */
    private function canAttachQuotation(): bool
    {
        return auth()->user()->canAny(['view quotations', 'create quotations', 'edit quotations', 'approve quotations']);
    }

    /**
     * Batasi permintaan harga ke perusahaan aktif user. Permintaan milik sendiri selalu terlihat.
     * Permintaan dianggap milik perusahaan requester (t_access_company). Super Admin & IT Raycorp tidak dibatasi.
     */
    private function scopeToCompany($query)
    {
        $user = auth()->user();
        if ($user->can('view all price requests') || $user->hasRole(['Super Admin', 'IT Raycorp'])) {
            return $query;
        }

        $allowedIds = $user->companies()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $active = session('active_company_id') ?? $user->getActiveCompanyId();
        $companyIds = $active === 'all'
            ? $allowedIds
            : array_values(array_intersect($allowedIds, [(int) $active]));

        return $query->where(function ($q) use ($user, $companyIds) {
            $q->where('requested_by', $user->id);
            if ($companyIds) {
                $q->orWhereIn('company_id', $companyIds);
            }
        });
    }

    /** Perusahaan untuk request baru: perusahaan aktif, atau perusahaan utama user bila sedang "semua". */
    private function companyIdForCreate(): ?int
    {
        $user = auth()->user();
        $active = session('active_company_id') ?? $user->getActiveCompanyId();
        if (is_numeric($active)) {
            return (int) $active;
        }

        return $user->companies()->orderByDesc('t_access_company.is_primary')->first()?->id;
    }

    private function abortIfOutsideCompany(PriceRequest $priceRequest): void
    {
        abort_unless($this->scopeToCompany(PriceRequest::query())->whereKey($priceRequest->id)->exists(), 403);
    }
}
