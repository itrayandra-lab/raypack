<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SampleRequest;
use App\Models\PackagingType;

class SampleRequestController extends Controller
{
    public function index()
    {
        $data = SampleRequest::with([
            'customer',
            'brand',
            'category',
            'nettoUom',
            'appMech',
            'creator.companies',
            'updater',
            'formulas',
        ])
        ->orderBy('created_at', 'desc')
        ->get()
        ->map(function ($sr) {
            return [
                'id'                   => $sr->id,
                'no_request'           => $sr->no_request,
                'product_name'         => $sr->product_name,
                'type_request'         => $sr->type_request,
                'request_source'       => $sr->request_source,
                'product_purpose'      => $sr->product_purpose,
                'benchmark'            => $sr->benchmark,
                'target_price'         => $sr->target_price,
                'distribution_channel' => $sr->distribution_channel,
                'launching_schedule'   => $sr->launching_schedule,
                'skin_type'            => $sr->skin_type,
                'product_application'  => $sr->product_application,
                'claim'                => $sr->claim,
                'how_to_use'           => $sr->how_to_use,
                'color'                => $sr->color,
                'fragrance'            => $sr->fragrance,
                'formulation'          => $sr->formulation,
                'netto_value'          => $sr->netto_value,
                'active_ingredients'   => $sr->active_ingredients_array,
                'note_marketing'       => $sr->note_marketing,
                'note_rnd'             => $sr->note_rnd,
                'status'               => $sr->status,
                'status_label'         => $sr->status_label,
                'customer'             => $sr->customer ? [
                    'id'            => $sr->customer->id,
                    'nama_customer' => $sr->customer->nama_customer,
                    'full_name'     => $sr->customer->full_name,
                    'code_cust'     => $sr->customer->code_cust,
                    'phone'         => $sr->customer->phone,
                    'email'         => $sr->customer->email,
                ] : null,
                'brand'                => $sr->brand ? [
                    'id'         => $sr->brand->id,
                    'brand_name' => $sr->brand->brand_name,
                ] : null,
                'category'             => $sr->category ? [
                    'id'            => $sr->category->id,
                    'category_name' => $sr->category->category_name ?? $sr->category->name ?? null,
                ] : null,
                'netto_uom'            => $sr->nettoUom ? [
                    'id'     => $sr->nettoUom->id,
                    'symbol' => $sr->nettoUom->symbol,
                    'name'   => $sr->nettoUom->name,
                ] : null,
                'app_mech'             => $sr->appMech ? [
                    'id'   => $sr->appMech->id,
                    'name' => $sr->appMech->name,
                ] : null,
                'primary_packaging'    => $sr->primary_packaging_names,
                'secondary_packaging'  => $sr->secondary_packaging_names,
                'formulas'             => $sr->formulas->map(fn($f) => [
                    'id'           => $f->id,
                    'formula_no'   => $f->formula_no,
                    'product_name' => $f->product_name,
                    'status'       => $f->status ?? null,
                ]),
                'creator'              => $sr->creator ? [
                    'id'               => $sr->creator->id,
                    'name'             => $sr->creator->name,
                    'companies_access'        => $sr->creator->companies->map(fn($c) => [
                        'id'   => $c->id,
                        'code' => $c->code,
                        'nama' => $c->nama,
                    ]),
                ] : null,
                'created_at'           => $sr->created_at,
                'updated_at'           => $sr->updated_at,
            ];
        });

        return response()->json([
            'success' => true,
            'total'   => $data->count(),
            'data'    => $data,
        ]);
    }
}
