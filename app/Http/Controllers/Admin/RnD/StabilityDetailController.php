<?php

namespace App\Http\Controllers\Admin\RnD;

use App\Http\Controllers\Controller;
use App\Models\StabilityDetail;
use App\Models\StabilityHeader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StabilityDetailController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'stability_id' => 'required|exists:t_stability_headers,id',
            'actual_date' => 'nullable|date',
            'point_type' => 'required|string',
            'color' => 'nullable|string|max:255',
            'odor' => 'nullable|string|max:255',
            'texture' => 'nullable|string|max:255',
            'ph_result' => 'nullable|string|max:255',
            'physical_test_result' => 'nullable|string|max:255',
            'temperature' => 'nullable|string|max:255',
            'visual_observation_status' => 'nullable|string|max:255',
            'homogeneity' => 'nullable|string|max:255',
            'remarks_status' => 'nullable|string',
            'remarks' => 'nullable|string',
        ]);

        $header = \App\Models\StabilityHeader::findOrFail($request->stability_id);
        $actualDate = $request->actual_date ?: ($header->dev_date ?: now()->toDateString());
        $weeks = StabilityDetail::pointTypeWeeks($request->point_type);

        $detail = StabilityDetail::create([
            'stability_id' => $request->stability_id,
            'actual_date' => $actualDate,
            'point_type' => $request->point_type,
            'point_type_weeks' => $weeks,
            'week' => $weeks,
            'color' => $request->color,
            'odor' => $request->odor,
            'texture' => $request->texture,
            'ph_result' => $request->ph_result,
            'physical_test_result' => $request->physical_test_result,
            'temperature' => $request->temperature,
            'visual_observation_status' => $request->visual_observation_status,
            'homogeneity' => $request->homogeneity,
            'remarks_status' => $request->remarks_status,
            'remarks' => $request->remarks,
            'created_by' => Auth::id(),
        ]);

        $header->syncFinalConclusionFromLatestDetail();

        return response()->json([
            'success' => true,
            'message' => 'Proses observasi berhasil ditambahkan',
            'data' => $this->detailPayload($detail),
            'final_conclusion' => $header->final_conclusion,
        ]);
    }

    public function show($id)
    {
        $detail = StabilityDetail::findOrFail($id);

        return response()->json($this->detailPayload($detail));
    }

    public function duplicate(Request $request)
    {
        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:t_stability_details,id',
        ]);

        $details = StabilityDetail::whereIn('id', $request->input('ids'))->get();

        $created = DB::transaction(function () use ($details) {
            return $details->map(function ($detail) {
                $copy = $detail->replicate();
                $copy->created_by = Auth::id();
                $copy->updated_by = null;
                $copy->save();

                return $copy->fresh();
            });
        });

        $header = $details->first()?->stability;
        $header?->syncFinalConclusionFromLatestDetail();

        return response()->json([
            'success' => true,
            'message' => $created->count() . ' observasi berhasil diduplikasi',
            'data' => $created->map(fn ($detail) => $this->detailPayload($detail))->values(),
            'final_conclusion' => $header?->final_conclusion,
        ]);
    }

    public function importSources(Request $request)
    {
        $excludeId = (int) $request->input('exclude_id');
        $keyword = trim((string) $request->input('q'));

        $query = StabilityHeader::query()
            ->with(['formula.product.brand'])
            ->withCount('details')
            ->whereHas('details')
            ->when($excludeId, fn ($q) => $q->where('t_stability_headers.id', '!=', $excludeId));

        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('t_stability_headers.data_no', 'like', "%{$keyword}%")
                    ->orWhereHas('formula', function ($f) use ($keyword) {
                        $f->where('formula_no', 'like', "%{$keyword}%")
                            ->orWhere('product_name', 'like', "%{$keyword}%")
                            ->orWhereHas('product', function ($p) use ($keyword) {
                                $p->where('name', 'like', "%{$keyword}%")
                                    ->orWhereHas('brand', fn ($b) => $b->where('brand_name', 'like', "%{$keyword}%"));
                            });
                    });
            });
        }

        $results = $query->orderByDesc('t_stability_headers.id')->limit(25)->get();

        return response()->json([
            'results' => $results->map(function (StabilityHeader $header) {
                $brand = $header->formula?->product?->brand?->brand_name;
                $product = trim(($brand ? $brand . ' ' : '') . ($header->formula?->product_name ?: '-'));
                $formulaNo = $header->formula?->formula_no ?: '-';
                $dataNo = $header->data_no ?: ('#' . $header->id);

                return [
                    'id' => $header->id,
                    'text' => $dataNo . ' — ' . $formulaNo . ' — ' . $product,
                    'data_no' => $dataNo,
                    'formula_no' => $formulaNo,
                    'product' => $product,
                    'details_count' => $header->details_count,
                ];
            })->values(),
        ]);
    }

    public function importSourceDetails(Request $request, $id)
    {
        $targetId = (int) $request->input('target_id');

        $source = StabilityHeader::with([
            'details' => fn ($q) => $q->orderBy('point_type_weeks')->orderBy('actual_date')->orderBy('id'),
        ])->findOrFail($id);

        $existing = $targetId ? $this->existingPointKeys($targetId) : [[], []];

        return response()->json([
            'details' => $source->details->map(function (StabilityDetail $detail) use ($existing) {
                $pointType = (string) $detail->point_type;
                $weeks = StabilityDetail::pointTypeWeeks($pointType) ?: (int) $detail->point_type_weeks;

                return array_merge($this->detailPayload($detail), [
                    'point_type_weeks' => $weeks,
                    'already_exists' => $this->isDuplicatePoint($pointType, $weeks, $existing),
                ]);
            })->values(),
        ]);
    }

    public function importDetails(Request $request)
    {
        $request->validate([
            'stability_id' => 'required|integer|exists:t_stability_headers,id',
            'source_stability_id' => 'required|integer|different:stability_id|exists:t_stability_headers,id',
            'detail_ids' => 'required|array|min:1',
            'detail_ids.*' => 'integer|exists:t_stability_details,id',
        ]);

        $target = StabilityHeader::with([
            'details' => fn ($q) => $q->orderBy('week')->orderBy('actual_date')->orderBy('id'),
        ])->findOrFail($request->input('stability_id'));

        $sourceDetails = StabilityDetail::where('stability_id', $request->input('source_stability_id'))
            ->whereIn('id', $request->input('detail_ids'))
            ->orderBy('point_type_weeks')
            ->orderBy('actual_date')
            ->orderBy('id')
            ->get();

        if ($sourceDetails->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada titik stabtest yang dipilih.',
            ], 422);
        }

        $baseDate = $target->details->first()?->actual_date?->copy()
            ?: ($target->dev_date?->copy() ?: now()->startOfDay());

        $created = DB::transaction(function () use ($sourceDetails, $target, $baseDate) {
            return $sourceDetails->map(function (StabilityDetail $detail) use ($target, $baseDate) {
                $pointType = (string) $detail->point_type;
                $weeks = StabilityDetail::pointTypeWeeks($pointType) ?: (int) $detail->point_type_weeks;

                $copy = StabilityDetail::create([
                    'stability_id' => $target->id,
                    'actual_date' => $baseDate->copy()->addDays(max(0, ($weeks - 1) * 7)),
                    'point_type' => $pointType,
                    'point_type_weeks' => $weeks,
                    'week' => $weeks,
                    'color' => $detail->color,
                    'odor' => $detail->odor,
                    'texture' => $detail->texture,
                    'ph_result' => $detail->ph_result,
                    'physical_test_result' => $detail->physical_test_result,
                    'temperature' => $detail->temperature,
                    'visual_observation_status' => $detail->visual_observation_status,
                    'homogeneity' => $detail->homogeneity,
                    'remarks_status' => $detail->remarks_status,
                    'remarks' => $detail->remarks,
                    'created_by' => Auth::id(),
                ]);

                return $copy;
            })->values();
        });

        $target->syncFinalConclusionFromLatestDetail();

        return response()->json([
            'success' => true,
            'message' => $created->count() . ' titik stabtest berhasil diimport',
            'data' => $created->map(fn (StabilityDetail $detail) => $this->detailPayload($detail))->values(),
            'final_conclusion' => $target->final_conclusion,
        ]);
    }

    public function updateAjax(Request $request, $id)
    {
        $detail = StabilityDetail::with('stability')->findOrFail($id);

        $request->validate([
            'actual_date' => 'nullable|date',
            'point_type' => 'required|string',
            'color' => 'nullable|string|max:255',
            'odor' => 'nullable|string|max:255',
            'texture' => 'nullable|string|max:255',
            'ph_result' => 'nullable|string|max:255',
            'physical_test_result' => 'nullable|string|max:255',
            'temperature' => 'nullable|string|max:255',
            'visual_observation_status' => 'nullable|string|max:255',
            'homogeneity' => 'nullable|string|max:255',
            'remarks_status' => 'nullable|string',
            'remarks' => 'nullable|string',
        ]);

        $actualDate = $request->actual_date ?: ($detail->stability->dev_date ?: now()->toDateString());
        $weeks = StabilityDetail::pointTypeWeeks($request->point_type);

        $detail->update([
            'actual_date' => $actualDate,
            'point_type' => $request->point_type,
            'point_type_weeks' => $weeks,
            'week' => $weeks,
            'color' => $request->color,
            'odor' => $request->odor,
            'texture' => $request->texture,
            'ph_result' => $request->ph_result,
            'physical_test_result' => $request->physical_test_result,
            'temperature' => $request->temperature,
            'visual_observation_status' => $request->visual_observation_status,
            'homogeneity' => $request->homogeneity,
            'remarks_status' => $request->remarks_status,
            'remarks' => $request->remarks,
            'updated_by' => Auth::id(),
        ]);

        $detail->stability->syncFinalConclusionFromLatestDetail();

        return response()->json([
            'success' => true,
            'message' => 'Observasi berhasil diperbarui',
            'data' => $this->detailPayload($detail->fresh()),
            'final_conclusion' => $detail->stability->final_conclusion,
        ]);
    }

    public function destroySelected(Request $request)
    {
        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:t_stability_details,id',
        ]);

        $details = StabilityDetail::whereIn('id', $request->input('ids'))->get();
        $header = $details->first()?->stability;

        DB::transaction(function () use ($details) {
            StabilityDetail::whereIn('id', $details->pluck('id'))->delete();
        });

        $header?->syncFinalConclusionFromLatestDetail();

        return response()->json([
            'success' => true,
            'message' => $details->count() . ' observasi berhasil dihapus',
            'deleted_ids' => $details->pluck('id')->values(),
            'final_conclusion' => $header?->final_conclusion,
        ]);
    }

    public function destroyAjax($id)
    {
        try {
            $detail = StabilityDetail::findOrFail($id);
            $header = $detail->stability;
            $detail->delete();

            if ($header) {
                $header->syncFinalConclusionFromLatestDetail();
            }

            return response()->json([
                'success' => true,
                'message' => 'Observasi berhasil dihapus',
                'final_conclusion' => $header?->final_conclusion,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
            ], 500);
        }
    }

    private function existingPointKeys(int $stabilityId): array
    {
        $labels = [];
        $weeks = [];

        StabilityDetail::where('stability_id', $stabilityId)
            ->get(['point_type', 'point_type_weeks'])
            ->each(function (StabilityDetail $detail) use (&$labels, &$weeks) {
                $label = strtolower(trim((string) $detail->point_type));
                if ($label !== '') {
                    $labels[$label] = true;
                }
                if ((int) $detail->point_type_weeks > 0) {
                    $weeks[(int) $detail->point_type_weeks] = true;
                }
            });

        return [$labels, $weeks];
    }

    private function isDuplicatePoint(string $pointType, int $weeks, array $existing): bool
    {
        [$labels, $weekKeys] = $existing;
        $label = strtolower(trim($pointType));

        if ($label !== '' && isset($labels[$label])) {
            return true;
        }

        return $weeks > 0 && isset($weekKeys[$weeks]);
    }

    private function detailPayload(StabilityDetail $detail): array
    {
        return [
            'id' => $detail->id,
            'week' => $detail->week,
            'actual_date' => $detail->actual_date ? $detail->actual_date->format('Y-m-d') : null,
            'point_type' => $detail->point_type,
            'color' => $detail->color,
            'odor' => $detail->odor,
            'texture' => $detail->texture,
            'ph_result' => $detail->ph_result,
            'physical_test_result' => $detail->physical_test_result,
            'temperature' => $detail->temperature,
            'visual_observation_status' => $detail->visual_observation_status,
            'homogeneity' => $detail->homogeneity,
            'remarks_status' => $detail->remarks_status,
            'remarks' => $detail->remarks,
        ];
    }
}
