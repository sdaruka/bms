<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->enum('map_provider', ['openstreetmap', 'google'])->default('openstreetmap')->after('company_location_radius');
            $table->string('google_maps_api_key')->nullable()->after('map_provider');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['map_provider', 'google_maps_api_key']);
        });
    }
};
