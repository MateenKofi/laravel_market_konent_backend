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
        Schema::create('rescheduling_requests', function (Blueprint $table) {
            $table->id();

            // Related booking
            $table->foreignId('booking_id')->constrained()->onDelete('cascade');

            // Who requested the rescheduling
            $table->foreignId('requested_by')->constrained('users')->onDelete('cascade');

            // Current booking details (for reference)
            $table->date('current_date');
            $table->time('current_start_time');
            $table->time('current_end_time');

            // Requested new details
            $table->date('requested_date');
            $table->time('requested_start_time');
            $table->time('requested_end_time');

            // Reason for rescheduling
            $table->text('reason')->nullable();

            // Request status
            $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending');

            // Who approved/rejected the request
            $table->foreignId('processed_by')->nullable()->constrained('users')->onDelete('set null');

            // Response message (optional)
            $table->text('response_message')->nullable();

            // Timestamps
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['booking_id', 'status']);
            $table->index(['requested_by', 'status']);
            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('rescheduling_requests');
    }
};
