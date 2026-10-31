<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\FeedbackRevision;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_feedback_revisions')]
#[Description('Lists ERP feedback revisions (read-only). Requires the view sample feedback permission. Look up by id; filter by feedback item, original formula, and revision formula.')]
#[IsReadOnly]
class ListFeedbackRevisionTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'sample_feedback';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->sampleFeedback($user);
    }

    protected function baseQuery(): Builder
    {
        return FeedbackRevision::query()
            ->select([
                'id',
                'feedback_item_id',
                'original_formula_id',
                'revision_formula_id',
                'created_by',
                'created_at',
                'updated_at',
            ])
            ->with([
                'feedbackItem:id,delivery_id,formula_id,status_item',
                'originalFormula:id,formula_no,product_name',
                'revisionFormula:id,formula_no,product_name',
                'creator:id,name',
            ]);
    }

    protected function nameColumn(): string
    {
        return 'id';
    }

    protected function codeColumn(): ?string
    {
        return null;
    }

    protected function orderByColumn(): string
    {
        return 'id';
    }

    protected function orderDirection(): string
    {
        return 'desc';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'feedback_item_id', 'feedback_item_id');
        $this->lookup->equal($query, $request, 'original_formula_id', 'original_formula_id');
        $this->lookup->equal($query, $request, 'revision_formula_id', 'revision_formula_id');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'feedback_item_id' => $row->feedback_item_id,
            'original_formula_id' => $row->original_formula_id,
            'original_formula_no' => $row->originalFormula?->formula_no,
            'original_formula_product_name' => $row->originalFormula?->product_name,
            'revision_formula_id' => $row->revision_formula_id,
            'revision_formula_no' => $row->revisionFormula?->formula_no,
            'revision_formula_product_name' => $row->revisionFormula?->product_name,
            'created_by' => $row->created_by,
            'creator_name' => $row->creator?->name,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'original_formula' => ['column' => 'original_formula_id', 'label_table' => 't_formula', 'label_column' => 'formula_no'],
            'revision_formula' => ['column' => 'revision_formula_id', 'label_table' => 't_formula', 'label_column' => 'formula_no'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'feedback_item_id' => $schema->integer()
                ->description('Filter by sample delivery item ID (from list_sample_delivery_items).'),
            'original_formula_id' => $schema->integer()
                ->description('Filter by original formula ID (from list_formulas).'),
            'revision_formula_id' => $schema->integer()
                ->description('Filter by revision formula ID (from list_formulas).'),
        ];
    }
}
