<?php

namespace App\Mcp\Tools;

use App\Mcp\Global\GlobalAccess;
use App\Mcp\Global\GlobalCompanyScope;
use App\Models\SampleRequest;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Facades\Storage;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_sample_request')]
#[Description('Returns one RND or marketing sample request. Requires monitoring all sample requests, view rnd sample requests, or view marketing sample requests.')]
#[IsReadOnly]
class GetSampleRequestTool extends Tool
{
    public function __construct(
        private readonly GlobalAccess $access,
        private readonly GlobalCompanyScope $companyScope,
    ) {
        //
    }

    public function shouldRegister(Request $request): bool
    {
        $user = $request->user();

        return $user !== null && $this->access->sampleRequestMode($user) !== null;
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $user = $request->user();
        $mode = $user ? $this->access->sampleRequestMode($user) : null;

        if (! $user || $mode === null) {
            return Response::error('You do not have permission to view sample requests.');
        }

        $validated = $request->validate([
            'sample_request_id' => ['required', 'integer', 'min:1'],
        ]);

        $query = SampleRequest::query()
            ->with(['customer.salesPic', 'brand', 'category', 'creator.employee.division', 'updater', 'nettoUom', 'appMech']);

        $query = $this->companyScope->applySampleRequests(
            $query,
            $user,
            $mode === 'rnd' && ! $user->hasRole('MARKETING'),
        );

        if ($mode === 'rnd') {
            $query->where(function ($query) {
                $query->where('status', '!=', 'new')
                    ->orWhere(function ($query) {
                        $query->where('status', 'new')
                            ->whereHas('creator.employee.division', function ($query) {
                                $query->whereIn('code_div', ['RND', 'R&D']);
                            });
                    });
            });
        }

        $sampleRequest = $query->find($validated['sample_request_id']);

        if (! $sampleRequest) {
            return Response::error('Sample request not found.');
        }

        return Response::structured([
            'id' => $sampleRequest->id,
            'no_request' => $sampleRequest->no_request,
            'status' => $sampleRequest->status,
            'status_label' => $this->statusLabel($sampleRequest->status),
            'customer_name' => $sampleRequest->customer?->full_name,
            'sales_name' => $sampleRequest->customer?->salesPic?->name,
            'brand_name' => $sampleRequest->brand?->brand_name,
            'category_name' => $sampleRequest->category?->category_name,
            'product_name' => $sampleRequest->product_name,
            'type_request' => $sampleRequest->type_request,
            'product_purpose' => $sampleRequest->product_purpose,
            'benchmark' => $sampleRequest->benchmark,
            'target_price' => $sampleRequest->target_price !== null ? (float) $sampleRequest->target_price : null,
            'distribution_channel' => $sampleRequest->distribution_channel,
            'launching_schedule' => $sampleRequest->launching_schedule?->format('Y-m-d'),
            'skin_type' => $sampleRequest->skin_type,
            'product_application' => $sampleRequest->product_application,
            'claim' => $sampleRequest->claim,
            'how_to_use' => $sampleRequest->how_to_use,
            'color' => $sampleRequest->color,
            'color_reference_file' => $sampleRequest->color_reference_file,
            'color_reference_url' => $sampleRequest->color_reference_file
                ? Storage::disk('public')->url($sampleRequest->color_reference_file)
                : null,
            'fragrance' => $sampleRequest->fragrance,
            'formulation' => $sampleRequest->formulation,
            'netto_value' => $sampleRequest->netto_value !== null ? (float) $sampleRequest->netto_value : null,
            'netto_uom' => $sampleRequest->nettoUom?->symbol,
            'active_ingredients' => $sampleRequest->active_ingredients_array,
            'primary_packaging_ids' => $sampleRequest->primary_packaging_array,
            'secondary_packaging_ids' => $sampleRequest->secondary_packaging_array,
            'primary_packaging' => $sampleRequest->primary_packaging->map(fn ($packaging) => [
                'id' => $packaging->id,
                'package_name' => $packaging->package_name,
                'type' => $packaging->type,
            ])->values()->all(),
            'secondary_packaging' => $sampleRequest->secondary_packaging->map(fn ($packaging) => [
                'id' => $packaging->id,
                'package_name' => $packaging->package_name,
                'type' => $packaging->type,
            ])->values()->all(),
            'application_mechanism' => $sampleRequest->appMech?->name,
            'note_marketing' => $sampleRequest->note_marketing,
            'note_rnd' => $sampleRequest->note_rnd,
            'request_source' => $sampleRequest->request_source,
            'is_innovation' => (bool) $sampleRequest->is_innovation,
            'creator_name' => $sampleRequest->creator?->name,
            'creator_division' => $sampleRequest->creator?->employee?->division?->division_name,
            'updater_name' => $sampleRequest->updater?->name,
            'created_at' => $sampleRequest->created_at?->toIso8601String(),
            'updated_at' => $sampleRequest->updated_at?->toIso8601String(),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'sample_request_id' => $schema->integer()
                ->required()
                ->description('The sample request ID returned by list_sample_requests.'),
        ];
    }

    private function statusLabel(?string $status): string
    {
        return match ($status) {
            'new' => 'Baru',
            'pending' => 'Menunggu Review',
            'release' => 'Disetujui',
            'reject' => 'Ditolak',
            'cancel' => 'Dibatalkan',
            'hold' => 'Hold',
            default => (string) $status,
        };
    }
}
