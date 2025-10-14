<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->integer('slot_duration_minutes')->default(60)->after('rating');
            $table->integer('buffer_before_minutes')->default(15)->after('slot_duration_minutes');
            $table->integer('buffer_after_minutes')->default(15)->after('buffer_before_minutes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn(['slot_duration_minutes', 'buffer_before_minutes', 'buffer_after_minutes']);
        });
    }
};
