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
        Schema::table('qr_codes', function (Blueprint $table) {
            // The numbered house (drawer) at Yara House that holds this code's gift, from
            // Yara's gift list. Winners are told it on screen. One code per house.
            $table->unsignedSmallInteger('house_number')->nullable()->unique()->after('gift');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('qr_codes', function (Blueprint $table) {
            $table->dropUnique(['house_number']);
            $table->dropColumn('house_number');
        });
    }
};
