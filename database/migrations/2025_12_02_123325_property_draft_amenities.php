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
        Schema::create('property_draft_amenities', function (Blueprint $table) {
            $table->id(); // Primary key

            $table->foreignId('property_draft_id')->nullable()->constrained('property_drafts')->nullOnDelete();
            $table->foreignId('amenity_and_facility_id')->nullable()->constrained('amenities_and_facilities')->nullOnDelete();

            $table->timestamps(); // created_at & updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('property_draft_amenities');
    }
};
