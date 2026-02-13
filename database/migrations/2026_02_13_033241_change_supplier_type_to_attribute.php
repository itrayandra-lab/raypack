<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration 
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('m_supplier', function (Blueprint $table) {
            $table->foreignId('supplier_type_id')->nullable()->after('supplier_type')->constrained('m_attribute');
        });

        // Migrate existing data
        $attributes = DB::table('m_attribute')
            ->whereIn('code', ['SPLY_RAW_MATERIAL', 'SPLY_PACKAGING', 'SPLY_PRODUCTION', 'SPLY_RAW_MAT_PKG'])
            ->get()
            ->keyBy('code');

        $suppliers = DB::table('m_supplier')->get();

        foreach ($suppliers as $supplier) {
            $code = null;
            switch ($supplier->supplier_type) {
                case 'Bahan baku':
                    $code = 'SPLY_RAW_MATERIAL';
                    break;
                case 'Kemasan':
                    $code = 'SPLY_PACKAGING';
                    break;
                case 'Kemasan & Bahan baku':
                    $code = 'SPLY_RAW_MAT_PKG';
                    break;
                case 'Produksi':
                case 'Produksi ':
                    $code = 'SPLY_PRODUCTION';
                    break;
            }

            if ($code && isset($attributes[$code])) {
                DB::table('m_supplier')
                    ->where('id', $supplier->id)
                    ->update(['supplier_type_id' => $attributes[$code]->id]);
            }
        }

        Schema::table('m_supplier', function (Blueprint $table) {
            $table->dropColumn('supplier_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('m_supplier', function (Blueprint $table) {
            $table->string('supplier_type')->nullable()->after('supplier_type_id');
        });

        // Migrate back
        $attributes = DB::table('m_attribute')->pluck('id', 'name');

        $suppliers = DB::table('m_supplier')->get();

        foreach ($suppliers as $supplier) {
            if ($supplier->supplier_type_id) {
                $attr = DB::table('m_attribute')->find($supplier->supplier_type_id);
                if ($attr) {
                    DB::table('m_supplier')
                        ->where('id', $supplier->id)
                        ->update(['supplier_type' => $attr->name]);
                }
            }
        }

        Schema::table('m_supplier', function (Blueprint $table) {
            $table->dropForeign(['supplier_type_id']);
            $table->dropColumn('supplier_type_id');
        });
    }
};
