<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 10: smart features (erd §13). Rebooking insights are recomputed nightly from completed
 * visits; reminders are a log of what was sent and what happened next; the walk-in queue lives per
 * branch, with a position, a priority and a server-computed estimate. Services gain an optional
 * specialty so barber matching can compare it with barbers' specialties.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_insights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('customer_id')->unique()->constrained();
            $table->unsignedSmallInteger('visits_counted');
            $table->unsignedSmallInteger('typical_interval_days');
            $table->date('last_visit_on');
            $table->date('predicted_next_visit_on');
            $table->timestamp('last_reminded_at')->nullable();
            $table->date('snoozed_until')->nullable();
            $table->timestamp('computed_at');
            $table->timestamps();
            $table->index(['salon_id', 'predicted_next_visit_on']);
        });

        Schema::create('rebooking_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('customer_id')->constrained();
            $table->date('predicted_for');
            $table->timestamp('sent_at');
            $table->string('outcome', 10)->default('pending'); // pending, booked, snoozed, ignored
            $table->date('snoozed_until')->nullable();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['customer_id', 'predicted_for']);
            $table->index(['salon_id', 'sent_at']);
        });

        Schema::create('queue_entries', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('branch_id')->constrained();
            $table->foreignId('customer_id')->constrained();
            $table->string('guest_name', 120)->nullable();
            $table->json('service_ids');
            $table->foreignId('preferred_barber_id')->nullable()->constrained('barbers')->nullOnDelete();
            $table->foreignId('assigned_barber_id')->nullable()->constrained('barbers')->nullOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 12)->default('waiting'); // waiting, called, in_service, done, left
            $table->string('priority', 12)->default('normal'); // normal, vip, appointment
            $table->unsignedInteger('position');
            $table->unsignedSmallInteger('duration_minutes');
            $table->timestamp('estimated_start_at')->nullable();
            $table->timestamp('joined_at');
            $table->timestamp('called_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('left_at')->nullable();
            $table->timestamp('next_notified_at')->nullable();
            $table->string('source', 12); // app, reception, kiosk
            $table->string('reorder_reason', 190)->nullable();
            $table->timestamps();
            $table->index(['branch_id', 'status', 'position']);
            $table->index(['customer_id', 'status']);
        });

        Schema::table('services', function (Blueprint $table) {
            $table->string('specialty', 16)->nullable()->after('category_id'); // one of Barber::SPECIALTIES
        });
    }

    public function down(): void
    {
        Schema::table('services', fn (Blueprint $table) => $table->dropColumn('specialty'));
        foreach (['queue_entries', 'rebooking_reminders', 'customer_insights'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
