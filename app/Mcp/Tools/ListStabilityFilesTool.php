<?php

namespace App\Mcp\Tools;

use App\Mcp\Global\GlobalAccess;
use App\Mcp\Global\GlobalPagination;
use App\Mcp\Tools\Concerns\CountsRows;
use App\Models\StabilityDetailFile;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_stability_files')]
#[Description('Lists uploaded stability test attachments (photos and files) with week, observation point, header, formula, uploader, and public URL. Requires the view stability permission.')]
#[IsReadOnly]
class ListStabilityFilesTool extends Tool
{
    use CountsRows;

    public function __construct(
        private readonly GlobalAccess $access,
        private readonly GlobalPagination $pagination,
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

        $search = $request->get('search');
        $search = is_string($search) ? $search : null;
        $stabilityId = $request->get('stability_id');
        $stabilityId = $stabilityId !== null && $stabilityId !== '' ? (int) $stabilityId : null;
        $pointTypeWeeks = $request->get('point_type_weeks');
        $pointTypeWeeks = $pointTypeWeeks !== null && $pointTypeWeeks !== '' ? (int) $pointTypeWeeks : null;
        $isImage = $request->has('is_image') ? $request->boolean('is_image') : null;
        $printVisible = $request->has('print_visible') ? $request->boolean('print_visible') : null;
        $hasShareLink = $request->has('has_share_link') ? $request->boolean('has_share_link') : null;
        $window = $this->pagination->resolve($request);

        if ($window['error'] !== null) {
            return Response::error($window['error']);
        }

        $query = StabilityDetailFile::query()
            ->with([
                'stabilityHeader.formula.product.brand',
                'stabilityHeader.request',
                'uploadedBy',
            ])
            ->whereNotNull('t_stability_detail_files.file_path')
            ->orderByDesc('t_stability_detail_files.id');

        if ($stabilityId !== null) {
            $query->where('t_stability_detail_files.stability_header_id', $stabilityId);
        }

        if ($pointTypeWeeks !== null) {
            $query->where('t_stability_detail_files.point_type_weeks', $pointTypeWeeks);
        }

        if ($isImage !== null) {
            if ($isImage) {
                $query->where('t_stability_detail_files.mime_type', 'like', 'image/%');
            } else {
                $query->where(function ($query) {
                    $query->whereNull('t_stability_detail_files.mime_type')
                        ->orWhere('t_stability_detail_files.mime_type', 'not like', 'image/%');
                });
            }
        }

        if ($printVisible !== null) {
            $query->where('t_stability_detail_files.print_visible', $printVisible);
        }

        if ($hasShareLink !== null) {
            if ($hasShareLink) {
                $query->whereNotNull('t_stability_detail_files.share_token');
            } else {
                $query->whereNull('t_stability_detail_files.share_token');
            }
        }

        if ($search !== null && $search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('t_stability_detail_files.file_name', 'like', "%{$search}%")
                    ->orWhere('t_stability_detail_files.point_type', 'like', "%{$search}%")
                    ->orWhereHas('stabilityHeader', function ($headerQuery) use ($search) {
                        $headerQuery->where('data_no', 'like', "%{$search}%")
                            ->orWhere('overall_status', 'like', "%{$search}%")
                            ->orWhereHas('formula', function ($formulaQuery) use ($search) {
                                $formulaQuery->where('formula_no', 'like', "%{$search}%")
                                    ->orWhere('product_name', 'like', "%{$search}%")
                                    ->orWhereHas('product', function ($productQuery) use ($search) {
                                        $productQuery->where('name', 'like', "%{$search}%")
                                            ->orWhereHas('brand', function ($brandQuery) use ($search) {
                                                $brandQuery->where('brand_name', 'like', "%{$search}%");
                                            });
                                    });
                            })
                            ->orWhereHas('request', function ($requestQuery) use ($search) {
                                $requestQuery->where('no_request', 'like', "%{$search}%");
                            });
                    });
            });
        }

        if ($this->countOnlyRequested($request)) {
            return $this->countOnlyResponse($query);
        }

        $paginator = $query->paginate($window['per_page'], ['t_stability_detail_files.*'], 'page', $window['page']);

        return Response::structured([
            'data' => collect($paginator->items())
                ->values()
                ->map(fn (StabilityDetailFile $file) => $this->formatFile($file))
                ->all(),
            'meta' => [
                ...$this->pagination->meta($window, [
                    'search' => $search,
                    'stability_id' => $stabilityId,
                    'point_type_weeks' => $pointTypeWeeks,
                    'is_image' => $isImage,
                    'print_visible' => $printVisible,
                    'has_share_link' => $hasShareLink,
                ]),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()
                ->description('Searches file name, observation point, stability data number, status, formula number, product, brand, and request number.'),
            'stability_id' => $schema->integer()
                ->description('Filters by stability header ID.'),
            'point_type_weeks' => $schema->integer()
                ->description('Filters by observation week value, for example 1, 2, 4, 12, 24.'),
            'is_image' => $schema->boolean()
                ->description('Use true for image attachments only, false for non-image files.'),
            'print_visible' => $schema->boolean()
                ->description('Filters attachments by print visibility.'),
            'has_share_link' => $schema->boolean()
                ->description('Use true for attachments that have a public upload/share link, false otherwise.'),
            'count_only' => $schema->boolean()
                ->default(false)
                ->description('Return only the SQL COUNT for the current filters. No rows are scanned or returned.'),
            'page' => $schema->integer()
                ->default(1)
                ->description('Page number, starting at 1. Pages beyond the configured row window are rejected.'),
            'per_page' => $schema->integer()
                ->default(10)
                ->description('Rows per page. Capped at the configured maximum (25 by default).'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatFile(StabilityDetailFile $file): array
    {
        $header = $file->stabilityHeader;
        $formula = $header?->formula;
        $meta = $file->meta ?? [];

        return [
            'id' => $file->id,
            'stability_header_id' => $file->stability_header_id,
            'data_no' => $header?->data_no,
            'formula_id' => $formula?->id,
            'formula_no' => $formula?->formula_no,
            'product_name' => $formula?->product_name,
            'brand_name' => $formula?->product?->brand?->brand_name,
            'request_no' => $header?->request?->no_request,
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
