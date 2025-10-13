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
            // Base price from service (for reference)
            $table->decimal('base_price', 10, 2)->nullable()->after('service_id');

            // Final price for this specific booking (may differ from base price)
            $table->decimal('final_price', 10, 2)->nullable()->after('base_price');

            // Discount amount applied (if any)
            $table->decimal('discount_amount', 10, 2)->default(0)->after('final_price');

            // Reason for price override (optional)
            $table->string('price_override_reason')->nullable()->after('discount_amount');

            // Price override approved by (admin/provider)
            $table->foreignId('price_override_by')->nullable()->constrained('users')->onDelete('set null')->after('price_override_reason');

            // Timestamp when price was overridden
            $table->timestamp('price_override_at')->nullable()->after('price_override_by');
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
            $table->dropColumn([
                'base_price',
                'final_price',
                'discount_amount',
                'price_override_reason',
                'price_override_by',
                'price_override_at'
            ]);
        });
    }
};
