<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\DeliveryNoteSignoff;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_delivery_note_signoffs')]
#[Description('Lists ERP delivery note signoffs (read-only). Requires the view surat jalan permission. Look up by id; filter by delivery note, role, and sign status. Photo path is replaced with has_photo flag.')]
#[IsReadOnly]
class ListDeliveryNoteSignoffTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'delivery_notes';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->deliveryNotes($user);
    }

    protected function baseQuery(): Builder
    {
        return DeliveryNoteSignoff::query()
            ->select([
                'id',
                'delivery_note_id',
                'role',
                'sign_status',
                'signed_by',
                'signed_name',
                'employee_no',
                'verification_code',
                'signed_at',
                'photo',
                'sign_method',
                'note',
                'order',
                'created_at',
                'updated_at',
            ])
            ->with([
                'deliveryNote:id,sj_no,status',
                'signedBy:id,name',
            ]);
    }

    protected function nameColumn(): string
    {
        return 'role';
    }

    protected function codeColumn(): ?string
    {
        return null;
    }

    protected function orderByColumn(): string
    {
        return 'order';
    }

    protected function orderDirection(): string
    {
        return 'asc';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'delivery_note_id', 'delivery_note_id');
        $this->lookup->equal($query, $request, 'role', 'role');
        $this->lookup->equal($query, $request, 'sign_status', 'sign_status');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'delivery_note_id' => $row->delivery_note_id,
            'sj_no' => $row->deliveryNote?->sj_no,
            'role' => $row->role,
            'sign_status' => $row->sign_status,
            'signed_by' => $row->signed_by,
            'signed_name' => $row->signed_name,
            'employee_no' => $row->employee_no,
            'verification_code' => $row->verification_code,
            'signed_at' => $row->signed_at?->toIso8601String(),
            'has_photo' => $row->photo !== null,
            'sign_method' => $row->sign_method,
            'note' => $row->note,
            'order' => $row->order,
            'is_approved' => $row->isApproved(),
            'display_name' => $row->displayName(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'role' => ['column' => 'role'],
            'sign_status' => ['column' => 'sign_status'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'delivery_note_id' => $schema->integer()
                ->description('Filter by delivery note ID (from list_delivery_notes).'),
            'role' => $schema->string()
                ->description('Filter by exact signoff role.'),
            'sign_status' => $schema->string()
                ->description('Filter by exact sign status.'),
        ];
    }
}
