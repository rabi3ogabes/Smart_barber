<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 15 audit (docs/audit/report.md, PERF-02): indexes for the heaviest queries found with
 * EXPLAIN on a production-sized dataset. Additive only — safe to run online.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->index(['salon_id', 'starts_at'], 'bookings_salon_starts_index');                       // calendar / bookings list across branches
            $table->index(['salon_id', 'status', 'customer_id', 'starts_at'], 'bookings_salon_status_customer_index'); // last visit per customer (inactive KPI)
            $table->index(['salon_id', 'created_at'], 'bookings_salon_created_index');                     // bookings this month (plan meter)
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->index(['salon_id', 'succeeded_at'], 'payments_salon_succeeded_index');                 // sales report, all branches
        });
        Schema::table('pos_orders', function (Blueprint $table) {
            $table->index(['salon_id', 'completed_at'], 'pos_orders_salon_completed_index');               // sales report, all branches
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex('bookings_salon_starts_index');
            $table->dropIndex('bookings_salon_status_customer_index');
            $table->dropIndex('bookings_salon_created_index');
        });
        Schema::table('payments', fn (Blueprint $table) => $table->dropIndex('payments_salon_succeeded_index'));
        Schema::table('pos_orders', fn (Blueprint $table) => $table->dropIndex('pos_orders_salon_completed_index'));
    }
};
