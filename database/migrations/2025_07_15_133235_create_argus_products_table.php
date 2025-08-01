<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('argus_products', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('product_code')->nullable()->unique();
            $table->integer('code_id_argus')->nullable()->unique(); // ID del código en Odoo
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('argus_products');
    }
};
