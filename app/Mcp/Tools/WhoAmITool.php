<?php

namespace App\Mcp\Tools;

use App\Mcp\Global\FormulaListQuery;
use App\Mcp\Global\GlobalAccess;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('whoami')]
#[Description('Returns the authenticated ERP user, roles, permissions, formula access mode, allowed formula statuses, and module access.')]
#[IsReadOnly]
class WhoAmITool extends Tool
{
    public function __construct(
        private readonly FormulaListQuery $formulaListQuery,
        private readonly GlobalAccess $access,
    ) {
        //
    }

    public function shouldRegister(Request $request): bool
    {
        return $request->user() !== null;
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $user = $request->user();

        if (! $user) {
            return Response::error('Unauthenticated.');
        }

        return Response::structured([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'is_active' => (bool) $user->is_active,
            'roles' => $user->getRoleNames()->values()->all(),
            'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
            'formula_access' => $this->formulaListQuery->accessMode($user),
            'allowed_formula_statuses' => $this->formulaListQuery->allowedStatuses($user),
            'module_access' => $this->access->summary($user),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
