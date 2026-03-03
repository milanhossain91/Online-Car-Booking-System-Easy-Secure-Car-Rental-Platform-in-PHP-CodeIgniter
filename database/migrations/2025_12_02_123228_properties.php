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
        Schema::create('properties', function (Blueprint $table) {
            $table->id(); // Primary key

            $table->string('property_name', 100)->nullable();
            $table->foreignId('property_type_id')->nullable()->constrained('property_types')->nullOnDelete();
            $table->foreignId('star_rating_id')->nullable()->constrained('star_ratings')->nullOnDelete();
            $table->text('description')->nullable();
            $table->text('street_address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state_or_province', 100)->nullable();
            $table->string('postal_code', 100)->nullable();
            $table->foreignId('country_id')->nullable()->constrained('countries')->nullOnDelete();
            $table->text('additional_directions')->nullable();
            $table->decimal('base_price_per_night', 38, 2)->nullable();
            $table->foreignId('currency_id')->nullable()->constrained('currencies')->nullOnDelete();
            $table->integer('minimum_stay_nights')->nullable();
            $table->integer('maximum_stay_nights')->nullable();
            $table->boolean('enable_instant_booking')->default(false);
            $table->foreignId('cancellation_policy_id')->nullable()->constrained('cancellation_policies')->nullOnDelete();
            $table->time('check_in_time')->nullable();
            $table->time('check_out_time')->nullable();

            // Audit fields
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();

            $table->integer('reviewed_status')->default(0);
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps(); // created_at & updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
