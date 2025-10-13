<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('bookings', function (Blueprint $table) {
            // Track if booking has been rescheduled
            $table->boolean('is_rescheduled')->default(false)->after('breaks_recurring_pattern');

            // Count of rescheduling attempts
            $table->integer('rescheduling_count')->default(0)->after('is_rescheduled');

            // Original booking details (before any rescheduling)
            $table->date('original_date')->nullable()->after('rescheduling_count');
            $table->time('original_start_time')->nullable()->after('original_date');
            $table->time('original_end_time')->nullable()->after('original_start_time');

            // Last rescheduling request ID (for easy access)
            $table->foreignId('last_rescheduling_request_id')->nullable()->after('original_end_time')->constrained('rescheduling_requests')->onDelete('set null');

            // Whether booking can be rescheduled (business rules)
            $table->boolean('can_be_rescheduled')->default(true)->after('last_rescheduling_request_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropForeign(['last_rescheduling_request_id']);
            $table->dropColumn([
                'is_rescheduled',
                'rescheduling_count',
                'original_date',
                'original_start_time',
                'original_end_time',
                'last_rescheduling_request_id',
                'can_be_rescheduled'
            ]);
        });
    }
};
