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
        Schema::create("bank_accounts", function (Blueprint $table) {
            $table->id();
            $table->uuid("uuid")->unique();
            $table->string("account_number")->unique();
            $table->string("account_holder");
            $table->decimal("balance", 15, 2)->default(0);
            $table->string("status")->default("active");
            $table->unsignedBigInteger("version")->default(0);
            $table->timestamps();

            $table->index("account_number");
            $table->index("uuid");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bank_accounts');
    }
};
