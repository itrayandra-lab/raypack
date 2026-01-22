<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('t_sample_acc_bpom_request', function (Blueprint $table) {
            // Add new columns
            $table->decimal('bpom_netto_value', 10, 2)->nullable()->after('bpom_product_name');
            $table->unsignedBigInteger('bpom_netto_uom_id')->nullable()->after('bpom_netto_value');
            
            // Add foreign key
            $table->foreign('bpom_netto_uom_id')->references('id')->on('m_uom')->onDelete('set null');
        });
        
        // Migrate existing data if any
        $existingRecords = DB::table('t_sample_acc_bpom_request')->whereNotNull('bpom_netto')->get();
        
        foreach ($existingRecords as $record) {
            // Try to parse existing netto format like "50ml", "100g", etc.
            $netto = $record->bpom_netto;
            $value = null;
            $uomId = null;
            
            if (preg_match('/^(\d+(?:\.\d+)?)\s*([a-zA-Z]+)$/', $netto, $matches)) {
                $value = (float) $matches[1];
                $uomSymbol = strtolower($matches[2]);
                
                // Try to find matching UOM
                $uom = DB::table('m_uom')->where('symbol', 'like', "%{$uomSymbol}%")->first();
                if ($uom) {
                    $uomId = $uom->id;
                }
            }
            
            // Update record with parsed data
            DB::table('t_sample_acc_bpom_request')
                ->where('id', $record->id)
                ->update([
                    'bpom_netto_value' => $value,
                    'bpom_netto_uom_id' => $uomId
                ]);
        }
    }

    public function down()
    {
        Schema::table('t_sample_acc_bpom_request', function (Blueprint $table) {
            $table->dropForeign(['bpom_netto_uom_id']);
            $table->dropColumn(['bpom_netto_value', 'bpom_netto_uom_id']);
        });
    }
};