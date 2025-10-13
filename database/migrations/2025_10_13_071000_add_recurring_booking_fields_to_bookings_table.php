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
            // Link to recurring booking template
            $table->foreignId('recurring_booking_id')->nullable()->after('provider_id')->constrained()->onDelete('set null');

            // Position in the recurring series
            $table->integer('occurrence_number')->nullable()->after('recurring_booking_id'); // 1st, 2nd, 3rd, etc.

            // Whether this is part of a recurring series
            $table->boolean('is_recurring_instance')->default(false)->after('occurrence_number');

            // If this instance was modified from the original pattern
            $table->boolean('is_modified')->default(false)->after('is_recurring_instance');

            // Original scheduled date if this was rescheduled
            $table->date('original_date')->nullable()->after('is_modified');

            // Whether this instance should break the recurring pattern
            $table->boolean('breaks_recurring_pattern')->default(false)->after('original_date');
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
            $table->dropForeign(['recurring_booking_id']);
            $table->dropColumn([
                'recurring_booking_id',
                'occurrence_number',
                'is_recurring_instance',
                'is_modified',
                'original_date',
                'breaks_recurring_pattern'
            ]);
        });
    }
};
