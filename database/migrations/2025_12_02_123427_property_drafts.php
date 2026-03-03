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
        Schema::create('property_drafts', function (Blueprint $table) {
            $table->id(); // primary key
            $table->string('property_name', 100)->nullable();

            // Foreign keys
            $table->foreignId('property_type_id')->nullable()->constrained('property_types')->nullOnDelete();
            $table->foreignId('star_rating_id')->nullable()->constrained('star_ratings')->nullOnDelete();
            $table->foreignId('country_id')->nullable()->constrained('countries')->nullOnDelete();
            $table->foreignId('currency_id')->nullable()->constrained('currencies')->nullOnDelete();
            $table->foreignId('cancellation_policy_id')->nullable()->constrained('cancellation_policies')->nullOnDelete();

            // Property details
            $table->text('description')->nullable();
            $table->text('street_address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state_or_province', 100)->nullable();
            $table->string('postal_code', 100)->nullable();
            $table->text('additional_directions')->nullable();
            $table->decimal('base_price_per_night', 38, 2)->nullable();
            $table->integer('minimum_stay_nights')->nullable();
            $table->integer('maximum_stay_nights')->nullable();
            $table->boolean('enable_instant_booking')->default(false);

            // Audit
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps(); // created_at & updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('property_drafts');
    }
};
