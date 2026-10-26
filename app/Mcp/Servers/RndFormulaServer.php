<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\GetFormulaTool;
use App\Mcp\Tools\ListFormulasTool;
use App\Mcp\Tools\WhoAmITool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('RND Formula Server')]
#[Version('0.1.0')]
#[Instructions('Read-only access to ERP Research & Development formula data. Formula data is not filtered by company. Access follows the ERP formula permissions of the authenticated user.')]
class RndFormulaServer extends Server
{
    protected array $tools = [
        WhoAmITool::class,
        ListFormulasTool::class,
        GetFormulaTool::class,
    ];

    protected array $resources = [
        //
    ];

    protected array $prompts = [
        //
    ];
}
