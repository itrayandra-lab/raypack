<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\PrototypeRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_prototype_request')]
#[Description('Returns one ERP prototype request by ID (read-only). Requires the view prototype requests permission. Includes satuan, creator, and reviewer info.')]
#[IsReadOnly]
class GetPrototypeRequestTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'prototype_request';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->stability($user);
    }

    protected function idParameter(): string
    {
        return 'prototype_request_id';
    }

    protected function requestQuery(): Builder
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
}
