<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every package without a gift carries the same "try again" QR code, so
 * there is no row per card to count scans on. Instead, each scan of the
 * shared card is one row here (no personal details are kept).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('try_again_scans', function (Blueprint $table) {
            $table->id();
            $table->timestamp('scanned_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('try_again_scans');
    }
};
