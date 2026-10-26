<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\GetFormulaSpecificationTool;
use App\Mcp\Tools\GetFormulationVerificationTool;
use App\Mcp\Tools\GetFormulaTool;
use App\Mcp\Tools\GetProcedureTool;
use App\Mcp\Tools\GetSampleRequestTool;
use App\Mcp\Tools\GetStabilityHeaderTool;
use App\Mcp\Tools\ListExpiredProductsTool;
use App\Mcp\Tools\ListFormulaSpecificationsTool;
use App\Mcp\Tools\ListFormulasTool;
use App\Mcp\Tools\ListFormulationVerificationsTool;
use App\Mcp\Tools\ListPendingFormulaRequestsTool;
use App\Mcp\Tools\ListProceduresTool;
use App\Mcp\Tools\ListSampleRequestsTool;
use App\Mcp\Tools\ListStabilityFilesTool;
use App\Mcp\Tools\ListStabilityHeadersTool;
use App\Mcp\Tools\WhoAmITool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('RND ERP Server')]
#[Version('0.3.0')]
#[Instructions('Read-only access to ERP Research & Development data: formulas, formula specifications, procedures, formulation verification, expired products, stability tests with observation weeks and attachments/photos, pending formula requests, and sample requests. Each module follows the ERP permissions of the authenticated user; tools for modules the user cannot view are not registered. Formula data is not filtered by company. Sample request modules are limited to the user company codes, and RND scope may additionally include RND-prefixed requests. Pagination is capped to protect the ERP database.')]
class RndFormulaServer extends Server
{
    protected array $tools = [
        WhoAmITool::class,
        ListFormulasTool::class,
        GetFormulaTool::class,
        ListFormulaSpecificationsTool::class,
        GetFormulaSpecificationTool::class,
        ListProceduresTool::class,
        GetProcedureTool::class,
        ListFormulationVerificationsTool::class,
        GetFormulationVerificationTool::class,
        ListExpiredProductsTool::class,
        ListStabilityHeadersTool::class,
        ListStabilityFilesTool::class,
        GetStabilityHeaderTool::class,
        ListPendingFormulaRequestsTool::class,
        ListSampleRequestsTool::class,
        GetSampleRequestTool::class,
    ];

    protected array $resources = [
        //
    ];

    protected array $prompts = [
        //
    ];
}
