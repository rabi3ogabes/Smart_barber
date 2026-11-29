<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 14: API requests per salon and UTC day for the Super Admin overview (salon_id 0 = requests
 * not bound to one salon, e.g. the customer app). Incremented with one upsert per request.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_usage_daily', function (Blueprint $table) {
            $table->date('day');
            $table->unsignedBigInteger('salon_id')->default(0);
            $table->unsignedBigInteger('requests')->default(0);
            $table->primary(['day', 'salon_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_usage_daily');
    }
};
