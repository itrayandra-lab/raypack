<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\FormulasTool;
use App\Mcp\Tools\GetAttributeGroupTool;
use App\Mcp\Tools\GetAttributeTool;
use App\Mcp\Tools\GetBankAccountTool;
use App\Mcp\Tools\GetBankTool;
use App\Mcp\Tools\GetBpomTool;
use App\Mcp\Tools\GetBrandContactTool;
use App\Mcp\Tools\GetBrandTool;
use App\Mcp\Tools\GetCashFlowTool;
use App\Mcp\Tools\GetConverterTool;
use App\Mcp\Tools\GetCustomerAddressTool;
use App\Mcp\Tools\GetCustomerContactTool;
use App\Mcp\Tools\GetCustomerTool;
use App\Mcp\Tools\GetDeliveryNoteTool;
use App\Mcp\Tools\GetEmployeeInventoryTool;
use App\Mcp\Tools\GetEmployeeTool;
use App\Mcp\Tools\GetFormulaSpecificationTool;
use App\Mcp\Tools\GetFormulationVerificationTool;
use App\Mcp\Tools\GetFormulaVerificationLogTool;
use App\Mcp\Tools\GetGoodsReceiptTool;
use App\Mcp\Tools\GetGuidanceTool;
use App\Mcp\Tools\GetHkiTool;
use App\Mcp\Tools\GetIngredientMasterTool;
use App\Mcp\Tools\GetIngredientTechnicalTool;
use App\Mcp\Tools\GetInvoiceItemTool;
use App\Mcp\Tools\GetInvoiceTool;
use App\Mcp\Tools\GetMaterialTool;
use App\Mcp\Tools\GetMcpToolCatalogTool;
use App\Mcp\Tools\GetNotificationTool;
use App\Mcp\Tools\GetPackagingMasterTool;
use App\Mcp\Tools\GetPackagingTypeTool;
use App\Mcp\Tools\GetPoChangeRequestTool;
use App\Mcp\Tools\GetPpicMaterialCheckChainTool;
use App\Mcp\Tools\GetPpicMaterialCheckTool;
use App\Mcp\Tools\GetPpicPackagingCheckTool;
use App\Mcp\Tools\GetProcedureTool;
use App\Mcp\Tools\GetProcurementOrderAdditionalCostTool;
use App\Mcp\Tools\GetProcurementOrderItemTool;
use App\Mcp\Tools\GetProcurementOrderTool;
use App\Mcp\Tools\GetProductApprovalAttachmentTool;
use App\Mcp\Tools\GetProductApprovalSignoffTool;
use App\Mcp\Tools\GetProductApprovalTool;
use App\Mcp\Tools\GetProductCategoryTool;
use App\Mcp\Tools\GetProductHistoryTool;
use App\Mcp\Tools\GetProductionTool;
use App\Mcp\Tools\GetProductMonitoringTool;
use App\Mcp\Tools\GetProductTool;
use App\Mcp\Tools\GetProductVariantTool;
use App\Mcp\Tools\GetPrototypeRequestTool;
use App\Mcp\Tools\GetPurchaseRequestItemTool;
use App\Mcp\Tools\GetPurchaseRequestTool;
use App\Mcp\Tools\GetResourceMachineTool;
use App\Mcp\Tools\GetReturBarangItemTool;
use App\Mcp\Tools\GetReturBarangTool;
use App\Mcp\Tools\GetStabilityDetailFileTool;
use App\Mcp\Tools\GetStabilityDetailTool;
use App\Mcp\Tools\GetStabilityHeaderTool;
use App\Mcp\Tools\GetStabilitySignoffTool;
use App\Mcp\Tools\GetStockCoaTool;
use App\Mcp\Tools\GetStockMovementTool;
use App\Mcp\Tools\GetStockReserveTool;
use App\Mcp\Tools\GetStockTool;
use App\Mcp\Tools\GetTrackingNotificationTool;
use App\Mcp\Tools\GetUomTool;
use App\Mcp\Tools\GetUserTool;
use App\Mcp\Tools\GetWarehouseTool;
use App\Mcp\Tools\ListAttributeGroupTool;
use App\Mcp\Tools\ListAttributeTool;
use App\Mcp\Tools\ListBankAccountTool;
use App\Mcp\Tools\ListBankTool;
use App\Mcp\Tools\ListBpomProductNettoTool;
use App\Mcp\Tools\ListBpomProductTool;
use App\Mcp\Tools\ListBpomTool;
use App\Mcp\Tools\ListBrandContactTool;
use App\Mcp\Tools\ListBrandsTool;
use App\Mcp\Tools\ListCashFlowTool;
use App\Mcp\Tools\ListCompaniesTool;
use App\Mcp\Tools\ListConverterTool;
use App\Mcp\Tools\ListCustomerAddressTool;
use App\Mcp\Tools\ListCustomerContactsTool;
use App\Mcp\Tools\ListCustomersTool;
use App\Mcp\Tools\ListDeliveryNoteItemTool;
use App\Mcp\Tools\ListDeliveryNoteSignoffTool;
use App\Mcp\Tools\ListDeliveryNoteTool;
use App\Mcp\Tools\CheckPoInvoiceCoverageTool;
use App\Mcp\Tools\ListDivisionsTool;
use App\Mcp\Tools\ListEmployeeInventoryTool;
use App\Mcp\Tools\ListEmployeesTool;
use App\Mcp\Tools\ListExpiredProductsTool;
use App\Mcp\Tools\ListFeedbackRevisionTool;
use App\Mcp\Tools\ListFillingTool;
use App\Mcp\Tools\ListFormulaSpecificationsTool;
use App\Mcp\Tools\ListFormulationVerificationsTool;
use App\Mcp\Tools\ListFormulaVerificationLogTool;
use App\Mcp\Tools\ListGoodsReceiptTool;
use App\Mcp\Tools\ListGuidanceTool;
use App\Mcp\Tools\ListHkiClassTool;
use App\Mcp\Tools\ListHkiTool;
use App\Mcp\Tools\ListIngredientFunctionsTool;
use App\Mcp\Tools\ListIngredientInciMapsTool;
use App\Mcp\Tools\ListIngredientMastersTool;
use App\Mcp\Tools\ListIngredientsTechnicalTool;
use App\Mcp\Tools\ListInvoiceItemTool;
use App\Mcp\Tools\ListInvoiceTool;
use App\Mcp\Tools\ListKopBatchRecordTool;
use App\Mcp\Tools\ListMaterialTool;
use App\Mcp\Tools\ListMixingTool;
use App\Mcp\Tools\ListNotificationReadTool;
use App\Mcp\Tools\ListNotificationTool;
use App\Mcp\Tools\ListPackagingIssuesTool;
use App\Mcp\Tools\ListPackagingMasterTool;
use App\Mcp\Tools\ListPackagingPurchasesTool;
use App\Mcp\Tools\ListPackagingStockConditionsTool;
use App\Mcp\Tools\ListPackagingStocksTool;
use App\Mcp\Tools\ListPackagingTypeTool;
use App\Mcp\Tools\ListPendingFormulaRequestsTool;
use App\Mcp\Tools\ListPoChangeRequestTool;
use App\Mcp\Tools\ListPpicMaterialCheckDetailTool;
use App\Mcp\Tools\ListPpicMaterialCheckTool;
use App\Mcp\Tools\ListPpicPackagingCheckTool;
use App\Mcp\Tools\ListProceduresTool;
use App\Mcp\Tools\ListProcurementOrderAdditionalCostTool;
use App\Mcp\Tools\ListProcurementOrderItemTool;
use App\Mcp\Tools\ListProcurementOrderTool;
use App\Mcp\Tools\ListProductApprovalAttachmentTool;
use App\Mcp\Tools\ListProductApprovalSignoffTool;
use App\Mcp\Tools\ListProductApprovalTool;
use App\Mcp\Tools\ListProductCategoriesTool;
use App\Mcp\Tools\ListProductHistoryTool;
use App\Mcp\Tools\ListProductionItemTool;
use App\Mcp\Tools\ListProductionTool;
use App\Mcp\Tools\ListProductsTool;
use App\Mcp\Tools\ListProductVariantTool;
use App\Mcp\Tools\ListPrototypeRequestTool;
use App\Mcp\Tools\ListPurchaseRequestItemTool;
use App\Mcp\Tools\ListPurchaseRequestTool;
use App\Mcp\Tools\ListRawMaterialIssuesTool;
use App\Mcp\Tools\ListRawMaterialPurchasesTool;
use App\Mcp\Tools\ListRawMaterialStockConditionsTool;
use App\Mcp\Tools\ListRawMaterialStocksTool;
use App\Mcp\Tools\ListResourceMachineTool;
use App\Mcp\Tools\ListReturBarangItemTool;
use App\Mcp\Tools\ListReturBarangTool;
use App\Mcp\Tools\ListSekunderBoxTool;
use App\Mcp\Tools\ListSekunderJobTool;
use App\Mcp\Tools\ListStabilityDetailFileTool;
use App\Mcp\Tools\ListStabilityDetailTool;
use App\Mcp\Tools\ListStabilityFilesTool;
use App\Mcp\Tools\ListStabilityHeadersTool;
use App\Mcp\Tools\ListStabilitySignoffTool;
use App\Mcp\Tools\ListStockCoaTool;
use App\Mcp\Tools\ListStockMovementTool;
use App\Mcp\Tools\ListStockReserveTool;
use App\Mcp\Tools\ListStockTool;
use App\Mcp\Tools\ListSuppliersTool;
use App\Mcp\Tools\ListTrackingNotificationTool;
use App\Mcp\Tools\ListUomTool;
use App\Mcp\Tools\ListUsersTool;
use App\Mcp\Tools\ListWarehouseTool;
use App\Mcp\Tools\ManagementPricesTool;
use App\Mcp\Tools\PurchaseOrdersTool;
use App\Mcp\Tools\SampleDeliveriesTool;
use App\Mcp\Tools\SampleRequestsTool;
use App\Mcp\Tools\WhoAmITool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Global ERP Server')]
#[Version('1.0.0')]
#[Instructions('Read-only access to ERP data: formulas, formula specifications, procedures, formulation verification, expired products, stability tests with observation weeks and attachments/photos, pending formula requests, sample requests, HKI, BPOM, guidance, tracking notifications, sample deliveries (Surat Jalan Sampel) via the single sample_deliveries tool, management prices (Harga Produk, Perhitungan HPP, Quotation, Parameter Biaya) via the single management_prices tool, feedback revisions, and master data (companies, divisions, employees, users, suppliers, ingredients, products with monitoring, product categories, customers, customer contacts, brands, customer addresses, attribute groups, attributes, materials, packaging types, packaging masters, UOMs, banks, bank accounts, warehouses, resource machines, brand contacts). Each module follows the ERP permissions of the authenticated user; tools for modules the user cannot view are not registered. Formula data is not filtered by company. CRM data is limited to the user company access. Sample request modules are limited to the user company codes and module-specific request prefixes. Warehouse tools mirror the portal pages: list_raw_material_stocks, list_raw_material_stock_conditions, list_raw_material_purchases, list_raw_material_issues, list_packaging_stocks, list_packaging_stock_conditions, list_packaging_purchases, and list_packaging_issues. Raw-material tools require wh-ing.* permissions; packaging tools require wh-bk.* permissions. Stock lists hide exhausted batches by default; set include_exhausted=true to include them, or use the stock-condition tools for per-item aggregates. Pagination is capped to protect the ERP database. Use the single formulas tool for formula list, one-formula detail, formula detail rows, and formula counts; omit section for formulas, or set section=detail for composition rows. It has dedicated product_name, brand_name, customer_name, sales_name, sales_code, formulator_name, operator_name, creator_name, and updater_name filters with name_match (exact/prefix/contains) for both list and count modes; sales_name/sales_code filter the Sales (Marketing) company linked by sales_id. For "how many" questions use SQL aggregation instead of paging: formulas with group_by/count_only for formula counts, sample_requests with group_by for sample request counts/charts, or count_only/count_by on master-data list tools. Use sample_requests for sample request list, detail, total, grouped counts, and monthly charts; status_filter=pending means Menunggu Review/Sedang Ditinjau. For marketing questions like "what is the progress of request X?", use sample_requests with sample_request_id + tracking=true to get progress (formula, delivery, feedback, product approval, BPOM) and sections. Also supports filters: sales PIC, request_type (rnd/non_rnd/innovation), has_formula, delivery_status, feedback_status, product, category, customer, brand, date ranges. Person names on formulas use prefix matching.')]
class GlobalMcpServer extends Server
{
    protected array $tools = [
        WhoAmITool::class,
        GetMcpToolCatalogTool::class,

        FormulasTool::class,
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
        SampleRequestsTool::class,
        SampleDeliveriesTool::class,

        ListProductApprovalTool::class,
        GetProductApprovalTool::class,
        ListProductApprovalAttachmentTool::class,
        GetProductApprovalAttachmentTool::class,
        ListProductApprovalSignoffTool::class,
        GetProductApprovalSignoffTool::class,
        ListStabilityDetailTool::class,
        GetStabilityDetailTool::class,
        ListStabilityDetailFileTool::class,
        GetStabilityDetailFileTool::class,
        ListStabilitySignoffTool::class,
        GetStabilitySignoffTool::class,
        ListPrototypeRequestTool::class,
        GetPrototypeRequestTool::class,
        ListFormulaVerificationLogTool::class,
        GetFormulaVerificationLogTool::class,
        ListProductHistoryTool::class,
        GetProductHistoryTool::class,
        ListProductVariantTool::class,
        GetProductVariantTool::class,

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

        ListCustomerAddressTool::class,
        GetCustomerAddressTool::class,
        ListAttributeGroupTool::class,
        GetAttributeGroupTool::class,
        ListAttributeTool::class,
        GetAttributeTool::class,
        ListMaterialTool::class,
        GetMaterialTool::class,
        ListPackagingTypeTool::class,
        GetPackagingTypeTool::class,
        ListPackagingMasterTool::class,
        GetPackagingMasterTool::class,
        ListUomTool::class,
        GetUomTool::class,
        ListBankTool::class,
        GetBankTool::class,
        ListBankAccountTool::class,
        GetBankAccountTool::class,
        ListWarehouseTool::class,
        GetWarehouseTool::class,
        ListResourceMachineTool::class,
        GetResourceMachineTool::class,
        ListBrandContactTool::class,
        GetBrandContactTool::class,

        ListPurchaseRequestTool::class,
        GetPurchaseRequestTool::class,
        ListPurchaseRequestItemTool::class,
        GetPurchaseRequestItemTool::class,
        ListProcurementOrderTool::class,
        GetProcurementOrderTool::class,
        ListProcurementOrderItemTool::class,
        GetProcurementOrderItemTool::class,
        ListProcurementOrderAdditionalCostTool::class,
        GetProcurementOrderAdditionalCostTool::class,
        PurchaseOrdersTool::class,
        ListInvoiceTool::class,
        GetInvoiceTool::class,
        ListInvoiceItemTool::class,
        GetInvoiceItemTool::class,
        ListCashFlowTool::class,
        GetCashFlowTool::class,
        ListConverterTool::class,
        GetConverterTool::class,
        ManagementPricesTool::class,
        ListPoChangeRequestTool::class,
        GetPoChangeRequestTool::class,

        ListGoodsReceiptTool::class,
        GetGoodsReceiptTool::class,
        ListStockTool::class,
        GetStockTool::class,
        ListStockMovementTool::class,
        GetStockMovementTool::class,
        ListStockReserveTool::class,
        GetStockReserveTool::class,
        ListStockCoaTool::class,
        GetStockCoaTool::class,
        ListRawMaterialStocksTool::class,
        ListRawMaterialStockConditionsTool::class,
        ListRawMaterialPurchasesTool::class,
        ListRawMaterialIssuesTool::class,
        ListPackagingStocksTool::class,
        ListPackagingStockConditionsTool::class,
        ListPackagingPurchasesTool::class,
        ListPackagingIssuesTool::class,
        ListReturBarangTool::class,
        GetReturBarangTool::class,
        ListReturBarangItemTool::class,
        GetReturBarangItemTool::class,
        ListDeliveryNoteTool::class,
        GetDeliveryNoteTool::class,
        ListDeliveryNoteItemTool::class,
        ListDeliveryNoteSignoffTool::class,
        CheckPoInvoiceCoverageTool::class,
        ListSekunderJobTool::class,
        ListSekunderBoxTool::class,

        ListPpicMaterialCheckTool::class,
        GetPpicMaterialCheckTool::class,
        GetPpicMaterialCheckChainTool::class,
        ListPpicPackagingCheckTool::class,
        GetPpicPackagingCheckTool::class,
        ListPpicMaterialCheckDetailTool::class,
        ListProductionTool::class,
        GetProductionTool::class,
        ListProductionItemTool::class,
        ListMixingTool::class,
        ListFillingTool::class,
        ListKopBatchRecordTool::class,

        ListHkiTool::class,
        GetHkiTool::class,
        ListHkiClassTool::class,
        ListTrackingNotificationTool::class,
        GetTrackingNotificationTool::class,
        ListBpomTool::class,
        GetBpomTool::class,
        ListBpomProductTool::class,
        ListBpomProductNettoTool::class,
        ListGuidanceTool::class,
        GetGuidanceTool::class,
        ListEmployeeInventoryTool::class,
        GetEmployeeInventoryTool::class,
        ListNotificationTool::class,
        GetNotificationTool::class,
        ListNotificationReadTool::class,
        ListFeedbackRevisionTool::class,
    ];

    protected array $resources = [
        //
    ];

    protected array $prompts = [
        //
    ];
}
