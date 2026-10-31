<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\PrototypeRequest;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_prototype_requests')]
#[Description('Lists ERP prototype requests (read-only). Requires the view prototype requests permission. Look up by id, exact no_request/nama_produk, or q prefix; filter by status.')]
#[IsReadOnly]
class ListPrototypeRequestTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'prototype_requests';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->stability($user);
    }

    protected function baseQuery(): Builder
    {
        return PrototypeRequest::query()
            ->select([
                'id',
                'no_request',
                'no_formulasi',
                'nama_produk',
                'netto',
                'satuan_id',
                'quantity',
                'kemasan',
                'keterangan',
                'status',
                'reviewed_by',
                'review_note',
                'reviewed_at',
                'created_by',
                'updated_by',
                'created_at',
                'updated_at',
            ])
            ->with(['satuan:id,name,symbol', 'creator:id,name', 'reviewer:id,name']);
    }

    protected function nameColumn(): string
    {
        return 'nama_produk';
    }

    protected function codeColumn(): ?string
    {
        return 'no_request';
    }

    protected function orderByColumn(): string
    {
        return 'no_request';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'status', 'status');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'no_request' => $row->no_request,
            'no_formulasi' => $row->no_formulasi,
            'nama_produk' => $row->nama_produk,
            'netto' => $row->netto,
            'satuan_id' => $row->satuan_id,
            'satuan_name' => $row->satuan?->name,
            'satuan_symbol' => $row->satuan?->symbol,
            'quantity' => $row->quantity,
            'kemasan' => $row->kemasan,
            'keterangan' => $row->keterangan,
            'status' => $row->status,
            'reviewed_by' => $row->reviewed_by,
            'reviewer_name' => $row->reviewer?->name,
            'review_note' => $row->review_note,
            'reviewed_at' => $row->reviewed_at?->toIso8601String(),
            'created_by' => $row->created_by,
            'creator_name' => $row->creator?->name,
            'updated_by' => $row->updated_by,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'status' => ['column' => 'status'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'status' => $schema->string()
                ->description('Filter by exact prototype request status.'),
        ];
    }
}
