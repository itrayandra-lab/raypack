<?php

namespace App\Mcp\Tools\Concerns;

use App\Mcp\Global\GlobalAccess;
use App\Mcp\Global\MasterDataQuery;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;

/**
 * Base class for read-only master data detail tools (single row by ID).
 */
abstract class MasterDataShowTool extends Tool
{
    public function __construct(
        protected readonly GlobalAccess $access,
        protected readonly MasterDataQuery $lookup,
    ) {
        //
    }

    abstract protected function module(): string;

    abstract protected function permitted(User $user): bool;

    abstract protected function requestQuery(): Builder;

    /**
     * @return array<string, mixed>
     */
    abstract protected function formatRow(Model $row): array;

    abstract protected function idParameter(): string;

    /**
     * Optional module-specific row scope (for example company access for CRM).
     */
    protected function scopeForUser(Builder $query, User $user): void
    {
        //
    }

    public function shouldRegister(Request $request): bool
    {
        $user = $request->user();

        return $user !== null && $this->permitted($user);
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $user = $request->user();

        if (! $user || ! $this->permitted($user)) {
            return Response::error('You do not have permission to view '.$this->module().'.');
        }

        $id = $request->get($this->idParameter());

        if (! is_numeric($id)) {
            return Response::error('A numeric '.$this->idParameter().' is required.');
        }

        $row = $this->requestQuery();
        $this->scopeForUser($row, $user);
        $row = $row->find((int) $id);

        if ($row === null) {
            return Response::error(ucfirst($this->module()).' not found.');
        }

        return Response::structured([
            'data' => $this->formatRow($row),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            $this->idParameter() => $schema->integer()
                ->description('Record ID from the matching list tool.'),
        ];
    }
}
