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
        Schema::create("stored_events", function (Blueprint $table) {
            $table->id();
            $table->uuid("aggregate_uuid");
            $table->string("aggregate_type");
            $table->unsignedBigInteger("aggregate_version");
            $table->string("event_type");
            $table->json("event_data");
            $table->json("metadata")->nullable();
            $table->timestamp("occurred_at");
            $table->timestamps();

            $table->index(["aggregate_uuid", "aggregate_version"]);
            $table->index("aggregate_type");
            $table->index("event_type");
            $table->unique(["aggregate_uuid", "aggregate_version"]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stored_events');
    }
};
