<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCustomerIdAndCodeToBrandsTable extends Migration
{
   
    public function up()
    {
        Schema::table('brands', function (Blueprint $table) {
            $table->string('code')->unique()->nullable()->after('name');
            $table->unsignedBigInteger('customer_id')->nullable()->after('code');

            $table->foreign('customer_id')
                ->references('id')
                ->on('customers')
                ->onUpdate('cascade')
                ->onDelete('set null');
        });
    }

    
    public function down()
    {
        Schema::table('brands', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->dropColumn(['customer_id', 'code']);
        });
    }
}
