<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->decimal('company_latitude', 10, 7)->nullable()->after('address');
            $table->decimal('company_longitude', 10, 7)->nullable()->after('company_latitude');
            $table->integer('company_location_radius')->nullable()->after('company_longitude')->comment('Allowed radius in meters');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['company_latitude', 'company_longitude', 'company_location_radius']);
        });
    }
};
