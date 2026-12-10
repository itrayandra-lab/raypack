<?php

namespace App\Http\Controllers\Admin\RnD;

use App\Events\FormulaReviewUpdated;
use App\Http\Controllers\Controller;
use App\Models\Feedback;
use App\Models\Formula;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class CustomerRequestPriceFormulaController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(Auth::user()->can('view customer request price formulas'), 403);

        if ($request->ajax()) {
            $formulas = Formula::with(['sampleRequest', 'customer'])
                ->where('is_customer_request_price', true)
                ->latest();
            $state = $this->reviewState();

            return DataTables::of($formulas)
                ->addIndexColumn()
                ->addColumn('formula_no_link', function (Formula $formula) {
                    return '<a href="' . route('formulas-crp.show', $formula->id) . '"><strong>' . e($formula->formula_no) . '</strong></a>'
                        . '<br><small class="text-muted">Request: ' . e($formula->sampleRequest?->no_request ?? '-') . '</small>';
                })
                ->addColumn('product_info', fn (Formula $formula) => '<strong>' . e($formula->product_name) . '</strong><br><small>' . e($formula->customer?->full_name ?? '-') . '</small>')
                ->addColumn('review', fn (Formula $formula) => $this->reviewCell($formula, $state))
                ->addColumn('status_badge', fn (Formula $formula) => '<span class="badge ' . e($formula->status_color) . '">' . e($formula->status_label) . '</span>')
                ->addColumn('created_date', fn (Formula $formula) => $formula->created_at?->format('d/m/Y H:i') ?? '-')
                ->addColumn('action', function (Formula $formula) use ($state) {
                    $items = [];
                    if (Auth::user()->can('edit customer request price formulas') && $formula->status === 'draft' && ! $formula->isLockedByReview()) {
                        $items[] = '<li><a href="' . route('formulas.edit', $formula->id) . '"><i class="fa fa-edit"></i> Edit</a></li>';
                    }
                    if ($this->canRequestReview($formula, $state)) {
                        $label = ($state[$formula->id]->decision ?? null) === Feedback::DECISION_REVISION ? 'Ajukan Ulang Review RnD' : 'Ajukan Review RnD';
                        $items[] = '<li><a href="javascript:void(0);" class="btn-request-review" data-url="' . route('formulas-crp.review-request', $formula->id) . '"><i class="fa fa-paper-plane"></i> ' . $label . '</a></li>';
                    }
                    if (Auth::user()->can('create trial')) {
                        $items[] = '<li><a href="javascript:void(0);" class="btn-create-trial" data-url="' . route('formulas.create-trial', $formula->id) . '" data-is-crp="1"><i class="fa fa-plus"></i> Trial Baru</a></li>';
                    }
                    if (Auth::user()->can('delete customer request price formulas') && $formula->status === 'draft') {
                        $items[] = '<li role="separator" class="divider"></li>'
                            . '<li><a href="javascript:void(0);" class="text-danger btn-delete-crp" data-url="' . route('formulas-crp.destroy', $formula->id) . '"><i class="fa fa-trash"></i> Hapus</a></li>';
                    }

                    if ($items === []) {
                        return '-';
                    }

                    return '<div class="btn-group">'
                        . '<button type="button" class="btn btn-default btn-xs dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">Aksi <span class="caret"></span></button>'
                        . '<ul class="dropdown-menu dropdown-menu-right">' . implode('', $items) . '</ul></div>';
                })
                ->rawColumns(['formula_no_link', 'product_info', 'review', 'status_badge', 'action'])
                ->make(true);
        }

        $pendingReviewCount = Auth::user()->can('view review customer request price formulas')
            ? $this->pendingReviewCount()
            : 0;

        return view('pages.admin.rnd.formula.crp.index', [
            'page' => 'Formulasi CRP',
            'pendingReviewCount' => $pendingReviewCount,
        ]);
    }

    /** Halaman review: formulasi CRP yang diajukan review oleh tim HPP, lengkap dengan aksi ACC / Revisi RnD. */
    public function reviewIndex(Request $request)
    {
        abort_unless(Auth::user()->can('view review customer request price formulas'), 403);

        if ($request->ajax()) {
            $status = $request->query('status');
            $reviews = Feedback::with(['formula.customer', 'formula.sourceFormula:id,formula_no', 'requester:id,name'])
                ->where('type', Feedback::TYPE_FORMULA_REVIEW)
                ->when(in_array($status, [Feedback::DECISION_PENDING, Feedback::DECISION_ACCEPTED, Feedback::DECISION_REVISION], true),
                    fn ($q) => $q->where('decision', $status))
                ->latest('id');

            // Jumlah per status untuk card filter; ikut dikirim di setiap respons tabel supaya selalu terbaru.
            $perDecision = Feedback::where('type', Feedback::TYPE_FORMULA_REVIEW)
                ->selectRaw('decision, COUNT(*) as total')
                ->groupBy('decision')
                ->pluck('total', 'decision');
            $counts = [
                'all' => $perDecision->sum(),
                Feedback::DECISION_PENDING => (int) ($perDecision[Feedback::DECISION_PENDING] ?? 0),
                Feedback::DECISION_ACCEPTED => (int) ($perDecision[Feedback::DECISION_ACCEPTED] ?? 0),
                Feedback::DECISION_REVISION => (int) ($perDecision[Feedback::DECISION_REVISION] ?? 0),
            ];

            return DataTables::of($reviews)->with(['counts' => $counts])
                ->addIndexColumn()
                ->addColumn('formula_no_link', function (Feedback $review) {
                    if (! $review->formula) {
                        return '-';
                    }

                    return '<a href="' . route('formulas-crp.show', $review->formula_id) . '"><strong>' . e($review->formula->formula_no) . '</strong></a>';
                })
                ->addColumn('source_formula_link', function (Feedback $review) {
                    $source = $review->formula?->sourceFormula;

                    return $source
                        ? '<a href="' . route('formulas.show', $source->id) . '"><strong>' . e($source->formula_no) . '</strong></a>'
                        : '-';
                })
                ->addColumn('product_info', fn (Feedback $review) => '<strong>' . e($review->formula?->product_name ?? '-') . '</strong><br><small>' . e($review->formula?->customer?->full_name ?? '-') . '</small>')
                ->addColumn('requester', fn (Feedback $review) => e($review->requester?->name ?? '-'))
                ->addColumn('requested_date', fn (Feedback $review) => $review->created_at?->format('d/m/Y H:i') ?? '-')
                ->addColumn('status_badge', fn (Feedback $review) => $this->decisionBadge($review))
                ->addColumn('note_text', fn (Feedback $review) => $review->note ? e($review->note) : '-')
                ->addColumn('action', function (Feedback $review) {
                    $buttons = '';
                    if (Auth::user()->can('view customer request price formulas')) {
                        $buttons .= '<a href="' . route('formulas-crp.show', $review->formula_id) . '" class="btn btn-info btn-xs"><i class="fa fa-eye"></i> Detail</a> ';
                    }
                    if ($review->decision === Feedback::DECISION_PENDING && Auth::user()->can('cancel review customer request price formulas')) {
                        $buttons .= '<button type="button" class="btn btn-danger btn-xs btn-cancel-crp" data-url="' . route('formulas-crp.review-cancel', $review->id) . '"><i class="fa fa-times"></i> Batal Ajukan</button>';
                    }

                    return $buttons !== '' ? $buttons : '-';
                })
                ->rawColumns(['formula_no_link', 'source_formula_link', 'product_info', 'status_badge', 'note_text', 'action'])
                ->make(true);
        }

        return view('pages.admin.rnd.formula.crp.review', [
            'page' => 'Review Formulasi CRP',
            // Kembali ke halaman asal: dari Formulasi Lab atau dari Formulasi CRP.
            'backUrl' => $request->query('from') === 'lab' ? route('formulas.index') : route('formulas-crp.index'),
        ]);
    }

    /** HPP mengajukan review formulasi CRP ke RnD. Review baru hanya bisa diajukan kalau belum ada yang menunggu. */
    public function requestReview(Formula $formula)
    {
        abort_unless(Auth::user()->can('request review customer request price formulas'), 403);
        abort_unless($formula->is_customer_request_price, 404);

        if ($formula->isLockedByReview()) {
            return response()->json(['message' => 'Formulasi ini sudah diterima RnD dan tidak bisa diajukan ulang.'], 422);
        }

        $waiting = Feedback::where('type', Feedback::TYPE_FORMULA_REVIEW)
            ->where('formula_id', $formula->id)
            ->where('decision', Feedback::DECISION_PENDING)
            ->exists();
        if ($waiting) {
            return response()->json(['message' => 'Review formulasi ini masih menunggu RnD.'], 422);
        }

        // Pengajuan ulang setelah revisi memakai alur yang sama: baris review baru dengan status menunggu RnD.
        $review = Feedback::create([
            'type' => Feedback::TYPE_FORMULA_REVIEW,
            'formula_id' => $formula->id,
            'decision' => Feedback::DECISION_PENDING,
            'requested_by' => Auth::id(),
        ]);
        $this->notifyReviewChanged();

        return response()->json([
            'message' => 'Formulasi CRP diajukan ke RnD.',
            'review_id' => $review->id,
            'review_url' => route('formulas-crp.review', $review->id),
            'requested_by' => Auth::user()->name,
            'requested_at' => $review->created_at->format('d/m/Y H:i'),
        ]);
    }

    /** RnD menerima (accepted) atau meminta revisi (revision) dengan catatan. */
    public function reviewFormula(Request $request, Feedback $feedback)
    {
        abort_unless(Auth::user()->can('review customer request price formulas'), 403);
        abort_unless($feedback->type === Feedback::TYPE_FORMULA_REVIEW, 404);

        if ($feedback->decision !== Feedback::DECISION_PENDING) {
            return response()->json(['message' => 'Review ini sudah diproses.'], 422);
        }

        $validated = $request->validate([
            'decision' => ['required', Rule::in([Feedback::DECISION_ACCEPTED, Feedback::DECISION_REVISION])],
            'note' => ['required_if:decision,' . Feedback::DECISION_REVISION, 'nullable', 'string', 'max:1000'],
        ], [
            'note.required_if' => 'Catatan revisi wajib diisi.',
        ]);

        $feedback->update([
            'decision' => $validated['decision'],
            'note' => $validated['decision'] === Feedback::DECISION_REVISION ? $validated['note'] : null,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);
        $this->notifyReviewChanged();

        return response()->json(['message' => $validated['decision'] === Feedback::DECISION_ACCEPTED
            ? 'Formulasi CRP diterima RnD.'
            : 'Formulasi CRP dikembalikan untuk revisi.']);
    }

    /** HPP membatalkan review yang belum diproses RnD, supaya formulasi bisa diperbaiki lalu diajukan ulang. */
    public function cancelReview(Feedback $feedback)
    {
        abort_unless(Auth::user()->can('cancel review customer request price formulas'), 403);
        abort_unless($feedback->type === Feedback::TYPE_FORMULA_REVIEW, 404);

        // Hapus hanya kalau masih pending, supaya tidak balapan dengan keputusan RnD.
        $deleted = Feedback::whereKey($feedback->id)->where('decision', Feedback::DECISION_PENDING)->delete();
        if (! $deleted) {
            return response()->json(['message' => 'Review ini sudah diproses RnD dan tidak bisa dibatalkan.'], 422);
        }
        $this->notifyReviewChanged();

        return response()->json(['message' => 'Pengajuan review dibatalkan. Formulasi bisa diajukan ulang setelah diperbaiki.']);
    }

    /** Review terakhir per formulasi (satu baris per formulasi). */
    private function reviewState(): array
    {
        return Feedback::where('type', Feedback::TYPE_FORMULA_REVIEW)
            ->orderBy('id')
            ->get()
            ->keyBy('formula_id')
            ->all();
    }

    /** Kolom Review RnD: tombol ajukan, hasil review, dan catatan revisi. */
    private function reviewCell(Formula $formula, array $state): string
    {
        $review = $state[$formula->id] ?? null;
        $badge = $review
            ? $this->decisionBadge($review)
            : '<span class="label label-default">Belum diajukan</span>';
        $note = $review?->decision === Feedback::DECISION_REVISION && $review->note
            ? '<br><small class="text-danger">' . e($review->note) . '</small>'
            : '';

        return $badge . $note;
    }

    private function canRequestReview(Formula $formula, array $state): bool
    {
        $review = $state[$formula->id] ?? null;

        return Auth::user()->can('request review customer request price formulas')
            && (! $review || $review->decision === Feedback::DECISION_REVISION);
    }

    private function pendingReviewCount(): int
    {
        return Feedback::where('type', Feedback::TYPE_FORMULA_REVIEW)->where('decision', Feedback::DECISION_PENDING)->count();
    }

    /** Kabari layar RnD secara realtime. Gagal kirim (Reverb mati) tidak boleh menggagalkan aksi yang sudah tersimpan. */
    private function notifyReviewChanged(): void
    {
        try {
            event(new FormulaReviewUpdated($this->pendingReviewCount()));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function decisionBadge(Feedback $review): string
    {
        return match ($review->decision) {
            Feedback::DECISION_PENDING => '<span class="label label-warning">Menunggu RnD</span>',
            Feedback::DECISION_ACCEPTED => '<span class="label label-success">Diterima</span>',
            Feedback::DECISION_REVISION => '<span class="label label-danger">Revisi</span>',
            default => '-',
        };
    }

    public function destroy(Formula $formula)
    {
        abort_unless(Auth::user()->can('delete customer request price formulas'), 403);
        abort_unless($formula->is_customer_request_price, 404);

        if ($formula->status !== 'draft') {
            return response()->json(['message' => 'Formulasi CRP yang sudah Checking atau Release tidak dapat dihapus.'], 422);
        }

        // Formulasi yang sudah dipakai di tempat lain tidak dihapus, karena sebagian relasinya ikut terhapus (cascade).
        $usedIn = [
            'Produk' => DB::table('m_products')->where('formulation_id', $formula->id)->exists(),
            'Permintaan BPOM' => DB::table('t_sample_acc_bpom_request')->where('formula_id', $formula->id)->exists(),
            'Surat Jalan Sample' => DB::table('t_sample_delivery_item')->where('formula_id', $formula->id)->exists(),
            'HPP' => DB::table('t_hpp_calculations')->where('formula_id', $formula->id)->exists(),
        ];
        $blocked = array_keys(array_filter($usedIn));
        if ($blocked !== []) {
            return response()->json([
                'message' => 'Formulasi CRP tidak dapat dihapus karena sudah dipakai di: ' . implode(', ', $blocked) . '.',
            ], 422);
        }

        $formula->delete();

        return response()->json(['message' => 'Formulasi CRP berhasil dihapus.']);
    }
}
