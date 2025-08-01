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
        Schema::create('arguses', function (Blueprint $table) {
            $table->id();
            $table->date('period')->nullable();
            $table->foreignId('area_id')->constrained('argus_areas')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('product_id')->constrained('argus_products')->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('value', 15, 4)->nullable();
            $table->string('code')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('arguses');
    }
};
