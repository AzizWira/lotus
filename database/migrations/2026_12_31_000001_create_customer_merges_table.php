<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_merges', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // Keep the operation record after the legacy user is deleted.
            $table->unsignedBigInteger('source_id')->unique();
            $table->unsignedBigInteger('target_id');
            $table->unsignedBigInteger('requested_by');
            $table->string('target_email');
            $table->string('status', 12);
            $table->timestamp('run_at');
            $table->timestamps();
            $table->index(['status', 'run_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_merges');
    }
};
