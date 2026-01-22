<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        // 1. Create detail table for netto values
        Schema::create('t_sample_acc_bpom_request_netto', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('bpom_request_id')->comment('FK to t_sample_acc_bpom_request');
            $table->decimal('netto_value', 10, 2)->comment('Netto value (e.g., 50.00)');
            $table->unsignedBigInteger('netto_uom_id')->comment('FK to m_uom');
            $table->timestamps();
            
            // Foreign key constraints
            $table->foreign('bpom_request_id')
                  ->references('id')
                  ->on('t_sample_acc_bpom_request')
                  ->onDelete('cascade')
                  ->onUpdate('cascade');
                  
            $table->foreign('netto_uom_id')
                  ->references('id')
                  ->on('m_uom')
                  ->onDelete('restrict')
                  ->onUpdate('cascade');
            
            // Indexes for performance
            $table->index('bpom_request_id', 'idx_bpom_request_netto_request_id');
            $table->index('netto_uom_id', 'idx_bpom_request_netto_uom_id');
            $table->index(['bpom_request_id', 'netto_uom_id'], 'idx_bpom_request_netto_composite');
        });
        
        // 2. Migrate existing data from main table to detail table
        $existingRecords = DB::table('t_sample_acc_bpom_request')
            ->whereNotNull('bpom_netto_value')
            ->whereNotNull('bpom_netto_uom_id')
            ->get();
        
        foreach ($existingRecords as $record) {
            DB::table('t_sample_acc_bpom_request_netto')->insert([
                'bpom_request_id' => $record->id,
                'netto_value' => $record->bpom_netto_value,
                'netto_uom_id' => $record->bpom_netto_uom_id,
                'created_at' => $record->created_at,
                'updated_at' => $record->updated_at
            ]);
        }
        
        // 3. Remove old columns from main table
        Schema::table('t_sample_acc_bpom_request', function (Blueprint $table) {
            $table->dropForeign(['bpom_netto_uom_id']);
            $table->dropColumn(['bpom_netto_value', 'bpom_netto_uom_id']);
        });
    }

    public function down()
    {
        // 1. Add back old columns to main table
        Schema::table('t_sample_acc_bpom_request', function (Blueprint $table) {
            $table->decimal('bpom_netto_value', 10, 2)->nullable()->after('bpom_product_name');
            $table->unsignedBigInteger('bpom_netto_uom_id')->nullable()->after('bpom_netto_value');
            
            $table->foreign('bpom_netto_uom_id')->references('id')->on('m_uom')->onDelete('set null');
        });
        
        // 2. Migrate data back (only first netto value per request)
        $nettoRecords = DB::table('t_sample_acc_bpom_request_netto')
            ->select('bpom_request_id', 'netto_value', 'netto_uom_id')
            ->whereIn('id', function($query) {
                $query->select(DB::raw('MIN(id)'))
                      ->from('t_sample_acc_bpom_request_netto')
                      ->groupBy('bpom_request_id');
            })
            ->get();
        
        foreach ($nettoRecords as $netto) {
            DB::table('t_sample_acc_bpom_request')
                ->where('id', $netto->bpom_request_id)
                ->update([
                    'bpom_netto_value' => $netto->netto_value,
                    'bpom_netto_uom_id' => $netto->netto_uom_id
                ]);
        }
        
        // 3. Drop detail table
        Schema::dropIfExists('t_sample_acc_bpom_request_netto');
    }
};