<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\CountFormulasTool;
use App\Mcp\Tools\GetBrandTool;
use App\Mcp\Tools\GetCustomerContactTool;
use App\Mcp\Tools\GetCustomerTool;
use App\Mcp\Tools\GetEmployeeTool;
use App\Mcp\Tools\GetFormulaSpecificationTool;
use App\Mcp\Tools\GetFormulationVerificationTool;
use App\Mcp\Tools\GetFormulaTool;
use App\Mcp\Tools\GetIngredientMasterTool;
use App\Mcp\Tools\GetIngredientTechnicalTool;
use App\Mcp\Tools\GetProcedureTool;
use App\Mcp\Tools\GetProductCategoryTool;
use App\Mcp\Tools\GetProductMonitoringTool;
use App\Mcp\Tools\GetProductTool;
use App\Mcp\Tools\GetSampleRequestTool;
use App\Mcp\Tools\GetStabilityHeaderTool;
use App\Mcp\Tools\GetUserTool;
use App\Mcp\Tools\ListBrandsTool;
use App\Mcp\Tools\ListCompaniesTool;
use App\Mcp\Tools\ListCustomerContactsTool;
use App\Mcp\Tools\ListCustomersTool;
use App\Mcp\Tools\ListDivisionsTool;
use App\Mcp\Tools\ListEmployeesTool;
use App\Mcp\Tools\ListExpiredProductsTool;
use App\Mcp\Tools\ListFormulaSpecificationsTool;
use App\Mcp\Tools\ListFormulasTool;
use App\Mcp\Tools\ListFormulationVerificationsTool;
use App\Mcp\Tools\ListIngredientFunctionsTool;
use App\Mcp\Tools\ListIngredientInciMapsTool;
use App\Mcp\Tools\ListIngredientMastersTool;
use App\Mcp\Tools\ListIngredientsTechnicalTool;
use App\Mcp\Tools\ListPendingFormulaRequestsTool;
use App\Mcp\Tools\ListProceduresTool;
use App\Mcp\Tools\ListProductCategoriesTool;
use App\Mcp\Tools\ListProductsTool;
use App\Mcp\Tools\ListSampleRequestsTool;
use App\Mcp\Tools\ListStabilityFilesTool;
use App\Mcp\Tools\ListStabilityHeadersTool;
use App\Mcp\Tools\ListSuppliersTool;
use App\Mcp\Tools\ListUsersTool;
use App\Mcp\Tools\WhoAmITool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Global ERP Server')]
#[Version('1.0.0')]
#[Instructions('Read-only access to ERP data: formulas, formula specifications, procedures, formulation verification, expired products, stability tests with observation weeks and attachments/photos, pending formula requests, sample requests, and master data (companies, divisions, employees, users, suppliers, ingredients, products with monitoring, product categories, customers, customer contacts, brands). Each module follows the ERP permissions of the authenticated user; tools for modules the user cannot view are not registered. Formula data is not filtered by company. CRM data is limited to the user company access. Sample request modules are limited to the user company codes and module-specific request prefixes. Pagination is capped to protect the ERP database. For "how many" questions use SQL aggregation instead of paging: count_formulas for formula counts, or count_only/count_by on master-data list tools. Person names on formulas use prefix matching.')]
class GlobalMcpServer extends Server
{
    protected array $tools = [
        WhoAmITool::class,
        ListFormulasTool::class,
        CountFormulasTool::class,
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

        ListCompaniesTool::class,
        ListDivisionsTool::class,
        ListEmployeesTool::class,
        GetEmployeeTool::class,
        ListUsersTool::class,
        GetUserTool::class,
        ListSuppliersTool::class,
        ListIngredientMastersTool::class,
        GetIngredientMasterTool::class,
        ListIngredientFunctionsTool::class,
        ListIngredientsTechnicalTool::class,
        GetIngredientTechnicalTool::class,
        ListIngredientInciMapsTool::class,
        ListProductsTool::class,
        GetProductTool::class,
        GetProductMonitoringTool::class,
        ListProductCategoriesTool::class,
        GetProductCategoryTool::class,
        ListCustomersTool::class,
        GetCustomerTool::class,
        ListCustomerContactsTool::class,
        GetCustomerContactTool::class,
        ListBrandsTool::class,
        GetBrandTool::class,
    ];

    protected array $resources = [
        //
    ];

    protected array $prompts = [
        //
    ];
}
