<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_families', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_available')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('service_modules', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('service_family_id')->constrained()->cascadeOnDelete();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_available')->default(true);
            $table->json('filter_config')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('service_components', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('service_module_id')->constrained()->cascadeOnDelete();
            $table->string('code');
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['service_module_id', 'code']);
        });

        Schema::create('service_offerings', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('service_module_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('service_component_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_available')->default(true);
            $table->boolean('is_other')->default(false);
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['service_module_id', 'is_available']);
        });

        Schema::create('norms', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('code')->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('norm_editions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('norm_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->unsignedSmallInteger('year')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['norm_id', 'label']);
        });

        Schema::create('norm_clauses', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('norm_edition_id')->constrained()->cascadeOnDelete();
            $table->string('code');
            $table->string('title');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['norm_edition_id', 'code']);
        });

        Schema::create('catalog_options', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('type');
            $table->string('code');
            $table->string('label');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['type', 'code']);
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_options');
        Schema::dropIfExists('norm_clauses');
        Schema::dropIfExists('norm_editions');
        Schema::dropIfExists('norms');
        Schema::dropIfExists('service_offerings');
        Schema::dropIfExists('service_components');
        Schema::dropIfExists('service_modules');
        Schema::dropIfExists('service_families');
    }
};
