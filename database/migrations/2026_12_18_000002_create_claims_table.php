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
        Schema::create('claims', function (Blueprint $table) {
            $table->id();
            // Unique: a QR code can be claimed exactly once, even under concurrent requests.
            $table->foreignId('qr_code_id')->unique()->constrained()->restrictOnDelete();
            $table->string('reference')->unique();
            $table->string('gift')->index();
            // The lucky draw form asks only for name and mobile number.
            $table->string('name');
            $table->string('phone');
            // Added by the team in the admin panel after contacting the winner.
            $table->string('email')->nullable();
            $table->string('nic')->nullable();
            $table->text('address')->nullable();
            $table->string('status')->default('pending')->index();
            $table->boolean('is_contacted')->default(false)->index();
            $table->timestamp('contacted_at')->nullable();
            $table->text('notes')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('claims');
    }
};
