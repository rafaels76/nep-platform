<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rate_parameters', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('code');
            $table->string('label');
            $table->string('version')->default('F4-Control045-Rev11');
            $table->decimal('honorario_usd_hh', 10, 2)->nullable();
            $table->decimal('tarifa_usd_hh', 10, 2)->nullable();
            $table->decimal('percentage', 6, 4)->nullable();
            $table->string('currency', 3)->default('USD');
            $table->string('source')->nullable();
            $table->string('status')->default('referencia');
            $table->date('effective_from')->nullable();
            $table->date('effective_until')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['version', 'code']);
            $table->index(['status', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rate_parameters');
    }
};
