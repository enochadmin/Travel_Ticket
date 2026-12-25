<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('travel_requests', function (Blueprint $table) {
            $table->boolean('is_on_behalf')->default(false)->after('user_id');
            $table->string('traveler_name')->nullable()->after('is_on_behalf');
            $table->string('traveler_department')->nullable()->after('traveler_name');
        });
    }

    public function down(): void
    {
        Schema::table('travel_requests', function (Blueprint $table) {
            $table->dropColumn(['is_on_behalf', 'traveler_name', 'traveler_department']);
        });
    }
};
