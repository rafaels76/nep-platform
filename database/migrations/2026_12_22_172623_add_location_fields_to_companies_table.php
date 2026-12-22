<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('address')->nullable()->after('tax_id');
            $table->string('city')->nullable()->after('address');
            $table->foreignId('country_state_id')->nullable()->after('city')->constrained('country_states')->nullOnDelete();
            $table->foreignId('country_id')->nullable()->after('country_state_id')->constrained('countries')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropConstrainedForeignId('country_id');
            $table->dropConstrainedForeignId('country_state_id');
            $table->dropColumn(['address', 'city']);
        });
    }
};
