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
        Schema::create('recurring_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->onDelete('cascade');
            $table->foreignId('service_id')->constrained()->onDelete('cascade');
            $table->foreignId('provider_id')->constrained()->onDelete('cascade');

            // Recurring pattern
            $table->enum('frequency', ['daily', 'weekly', 'monthly', 'yearly'])->default('weekly');
            $table->integer('interval')->default(1); // Every X days/weeks/months/years
            $table->json('days_of_week')->nullable(); // For weekly: [1,3,5] for Mon, Wed, Fri
            $table->integer('day_of_month')->nullable(); // For monthly: 15th of each month

            // Schedule details
            $table->time('start_time');
            $table->time('end_time');
            $table->integer('duration_minutes'); // Calculated from start/end time

            // Recurring range
            $table->date('start_date');
            $table->date('end_date')->nullable(); // When to stop recurring
            $table->integer('max_occurrences')->nullable(); // Alternative to end_date

            // Template details
            $table->string('title')->nullable(); // "Weekly Cleaning", "Monthly Massage", etc.
            $table->text('notes')->nullable();

            // Status and control
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_generated_at')->nullable();
            $table->integer('generated_count')->default(0);

            // Pricing (can override service price)
            $table->decimal('base_price', 10, 2)->nullable(); // From service or custom
            $table->decimal('final_price', 10, 2)->nullable(); // Override price per session
            $table->decimal('discount_amount', 10, 2)->default(0);

            $table->timestamps();

            $table->index(['client_id', 'is_active']);
            $table->index(['service_id', 'is_active']);
            $table->index(['start_date', 'end_date']);
            $table->index(['frequency', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('recurring_bookings');
    }
};
