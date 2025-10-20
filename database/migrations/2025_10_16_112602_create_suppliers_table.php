<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSuppliersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->enum('supplier_type', ['raw_material', 'packaging'])->comment('Type of supplier: raw_material or packaging');
            $table->string('name', 255)->comment('Supplier name');
            $table->enum('type', ['internal', 'external'])->comment('Supplier type: internal or external');
            $table->string('phone', 20)->nullable()->comment('Supplier phone number');
            $table->string('email', 255)->nullable()->comment('Supplier email address');
            $table->text('address')->nullable()->comment('Supplier address');
            $table->string('code', 50)->unique('suppliers_code_unique')->comment('Unique supplier code');
            $table->timestamps();

            // Additional index for name
            $table->index('name', 'suppliers_name_index');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('suppliers');
    }
}