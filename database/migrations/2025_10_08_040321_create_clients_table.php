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
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('preferred_contact_method')->default('email'); // email, phone, sms
            $table->text('notes')->nullable(); // Additional notes about the client
            $table->enum('status', ['active', 'inactive', 'suspended'])->default('active');
            $table->timestamp('last_booking_at')->nullable();
            $table->integer('total_bookings')->default(0);
            $table->decimal('total_spent', 10, 2)->default(0.00);
            $table->decimal('average_rating', 3, 2)->nullable(); // Average rating given by providers
            $table->timestamps();
            
            // Indexes for better performance
            $table->index(['status', 'last_booking_at']);
            $table->index('total_spent');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('clients');
    }
};