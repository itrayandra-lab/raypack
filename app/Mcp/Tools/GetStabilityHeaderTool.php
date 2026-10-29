<?php

namespace App\Mcp\Tools;

use App\Mcp\Global\GlobalAccess;
use App\Models\StabilityDetail;
use App\Models\StabilityDetailFile;
use App\Models\StabilityHeader;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Collection;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_stability_header')]
#[Description('Returns one stability test header with observation points, weeks, attachments/photos, share-link status, and signoffs. Requires the view stability permission.')]
#[IsReadOnly]
class GetStabilityHeaderTool extends Tool
{
    public function __construct(
        private readonly GlobalAccess $access,
    ) {
        //
    }

    public function shouldRegister(Request $request): bool
    {
        $user = $request->user();

        return $user !== null && $this->access->stability($user);
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $user = $request->user();

        if (! $user || ! $this->access->stability($user)) {
            return Response::error('You do not have permission to view stability.');
        }

        $validated = $request->validate([
            'stability_id' => ['required', 'integer', 'min:1'],
        ]);

        $header = StabilityHeader::with([
            'formula.customer',
            'formula.sampleRequest.brand',
            'formula.product.brand',
            'request.customer',
            'request.brand',
            'request.creator',
            'details' => fn ($query) => $query->orderBy('point_type_weeks')->orderBy('actual_date')->orderBy('id'),
            'signoffs.employee',
        ])->find($validated['stability_id']);

        if (! $header) {
            return Response::error('Stability header not found.');
        }

        $allFiles = StabilityDetailFile::with('uploadedBy')
            ->where('stability_header_id', $header->id)
            ->orderBy('point_type_weeks')
            ->orderBy('order')
            ->orderBy('id')
            ->get();

        $files = $allFiles
            ->filter(fn (StabilityDetailFile $file) => $file->file_path !== null)
            ->values();

        $shareLinks = $allFiles
            ->filter(fn (StabilityDetailFile $file) => $file->share_token !== null)
            ->values();

        $formula = $header->formula;
        $sampleRequest = $header->request;

        return Response::structured([
            'id' => $header->id,
            'data_no' => $header->data_no,
            'formula_id' => $formula?->id,
            'request_id' => $sampleRequest?->id,
            'formula' => $formula ? [
                'id' => $formula->id,
                'formula_no' => $formula->formula_no,
                'product_name' => $formula->product_name,
                'status' => $formula->status,
                'trial_date' => $formula->trial_date?->format('Y-m-d'),
                'netto' => $formula->netto !== null ? (float) $formula->netto : null,
                'unit' => $formula->unit,
                'brand_id' => $formula->product?->brand?->id,
                'brand_name' => $formula->product?->brand?->brand_name,
                'customer_id' => $formula->customer?->id,
                'customer_name' => $formula->customer?->full_name,
                'product_id' => $formula->product?->id,
                'product_master_name' => $formula->product?->name,
                'sample_request_id' => $formula->sampleRequest?->id,
                'sample_request_no' => $formula->sampleRequest?->no_request,
            ] : null,
            'request' => $sampleRequest ? [
                'id' => $sampleRequest->id,
                'no_request' => $sampleRequest->no_request,
                'product_name' => $sampleRequest->product_name,
                'status' => $sampleRequest->status,
                'type_request' => $sampleRequest->type_request,
                'customer_name' => $sampleRequest->customer?->full_name,
                'brand_name' => $sampleRequest->brand?->brand_name,
                'creator_name' => $sampleRequest->creator?->name,
                'created_at' => $sampleRequest->created_at?->toIso8601String(),
            ] : null,
            'request_no' => $sampleRequest?->no_request,
            'dev_date' => $header->dev_date?->format('Y-m-d'),
            'day' => $header->day,
            'overall_status' => $header->overall_status,
            'final_conclusion' => $header->final_conclusion,
            'rnd_note' => $header->rnd_note,
            'completion_date' => $header->completion_date?->format('Y-m-d'),
            'is_import' => (bool) $header->is_import,
            'details_count' => $header->details->count(),
            'files_count' => $files->count(),
            'details' => $header->details->map(fn ($detail) => [
                'id' => $detail->id,
                'actual_date' => $detail->actual_date?->format('Y-m-d'),
                'point_type' => $detail->point_type,
                'point_type_weeks' => $detail->point_type_weeks,
                'week' => $detail->week,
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
            ])->all(),
            'files' => $files->map(fn (StabilityDetailFile $file) => $this->formatFile($file))->all(),
            'weeks' => $this->formatWeeks($header->details, $files, $shareLinks),
            'share_links' => $shareLinks->map(fn (StabilityDetailFile $file) => [
                'week' => $file->week ?? $file->point_type_weeks,
                'point_type_weeks' => $file->point_type_weeks !== null ? (int) $file->point_type_weeks : null,
                'point_type' => $file->point_type,
                'actual_date' => $file->actual_date?->format('Y-m-d'),
                'has_uploaded_file' => $file->file_path !== null,
            ])->values()->all(),
            'signoffs' => $header->signoffs->map(fn ($signoff) => [
                'id' => $signoff->id,
                'employee_id' => $signoff->employee_id,
                'role' => $signoff->role,
                'title' => $signoff->title,
                'sign_status' => $signoff->sign_status,
                'signed_name' => $signoff->displayName(),
                'signed_at' => $signoff->signed_at?->toIso8601String(),
                'note' => $signoff->note,
                'order' => $signoff->order,
            ])->all(),
            'created_at' => $header->created_at?->toIso8601String(),
            'updated_at' => $header->updated_at?->toIso8601String(),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'stability_id' => $schema->integer()
                ->required()
                ->description('The stability header ID returned by list_stability_headers.'),
        ];
    }

    /**
     * @param  Collection<int, StabilityDetail>  $details
     * @param  Collection<int, StabilityDetailFile>  $files
     * @param  Collection<int, StabilityDetailFile>  $shareLinks
     * @return array<int, array<string, mixed>>
     */
    private function formatWeeks(Collection $details, Collection $files, Collection $shareLinks): array
    {
        $weekKeys = $details->pluck('point_type_weeks')
            ->merge($files->pluck('point_type_weeks'))
            ->merge($shareLinks->pluck('point_type_weeks'))
            ->filter(fn ($value) => $value !== null)
            ->map(fn ($value) => (int) $value)
            ->unique()
            ->sort()
            ->values();

        return $weekKeys->map(function (int $week) use ($details, $files, $shareLinks) {
            $weekDetails = $details
                ->filter(fn ($detail) => (int) $detail->point_type_weeks === $week)
                ->values();
            $weekFiles = $files
                ->filter(fn (StabilityDetailFile $file) => (int) $file->point_type_weeks === $week)
                ->values();
            $weekShareLinks = $shareLinks
                ->filter(fn (StabilityDetailFile $file) => (int) $file->point_type_weeks === $week)
                ->values();

            $sample = $weekDetails->first() ?? $weekFiles->first() ?? $weekShareLinks->first();

            return [
                'point_type_weeks' => $week,
                'point_type' => $sample?->point_type,
                'week' => $sample?->week ?? $week,
                'actual_date' => $sample?->actual_date?->format('Y-m-d'),
                'details_count' => $weekDetails->count(),
                'files_count' => $weekFiles->count(),
                'has_share_link' => $weekShareLinks->isNotEmpty(),
                'detail_ids' => $weekDetails->pluck('id')->values()->all(),
                'file_ids' => $weekFiles->pluck('id')->values()->all(),
                'latest_observation_status' => $weekDetails->last()?->remarks_status,
            ];
        })->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function formatFile(StabilityDetailFile $file): array
    {
        $meta = $file->meta ?? [];

        return [
            'id' => $file->id,
            'week' => $file->week ?? $file->point_type_weeks,
            'point_type_weeks' => $file->point_type_weeks !== null ? (int) $file->point_type_weeks : null,
            'point_type' => $file->point_type,
            'actual_date' => $file->actual_date?->format('Y-m-d'),
            'file_name' => $file->file_name,
            'mime_type' => $file->mime_type,
            'extension' => $file->ext,
            'size_bytes' => $file->size,
            'size_human' => $file->size_human,
            'is_image' => $file->is_image,
            'url' => $file->url,
            'print_visible' => (bool) $file->print_visible,
            'has_share_link' => (bool) $file->share_token,
            'source' => $meta['source'] ?? 'upload',
            'source_url' => $meta['source_url'] ?? null,
            'meta' => $meta,
            'uploaded_by_name' => $file->uploaded_display_name,
            'uploaded_at' => $file->created_at?->toIso8601String(),
        ];
    }
}
