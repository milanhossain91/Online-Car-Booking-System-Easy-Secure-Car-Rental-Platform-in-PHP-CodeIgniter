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
        Schema::create('amenities_and_facilities', function (Blueprint $table) {
            $table->id();

            $table->string('name')->nullable();
            $table->boolean('status')->default(1);

            $table->unsignedBigInteger('amenity_and_facility_type_id')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Optional: foreign key (if related table exists)
            // $table->foreign('amenity_and_facility_type_id')
            //       ->references('id')->on('amenity_and_facility_types')
            //       ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('amenities_and_facilities');
    }
};
