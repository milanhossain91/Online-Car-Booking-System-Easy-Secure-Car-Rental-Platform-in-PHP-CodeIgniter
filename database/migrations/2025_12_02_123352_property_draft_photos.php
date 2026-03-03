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
        Schema::create('property_draft_photos', function (Blueprint $table) {
            $table->id(); // Primary key

            $table->foreignId('property_draft_id')->nullable()->constrained('property_drafts')->nullOnDelete();
            $table->string('path', 255)->nullable();
            $table->boolean('cover')->default(false); // cover can be boolean 0 or 1

            $table->timestamps(); // created_at & updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('property_draft_photos');
    }
};
