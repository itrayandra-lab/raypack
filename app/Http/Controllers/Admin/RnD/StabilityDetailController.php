<?php

namespace App\Http\Controllers\Admin\RnD;

use App\Http\Controllers\Controller;
use App\Models\StabilityDetail;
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
