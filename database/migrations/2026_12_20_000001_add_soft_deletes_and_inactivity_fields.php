<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('travel_requests', function (Blueprint $table) {
            $table->foreignId('deleted_by')->nullable()->after('archived_by')->constrained('users')->nullOnDelete();
            $table->softDeletes();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('mobile_last_activity_at')->nullable()->after('last_activity_at');
            $table->timestamp('cm_cleanup_guide_seen_at')->nullable()->after('booking_category_guide_seen_at');
        });
    }

    public function down(): void
    {
        Schema::table('travel_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('deleted_by');
            $table->dropSoftDeletes();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['mobile_last_activity_at', 'cm_cleanup_guide_seen_at']);
        });
    }
};
