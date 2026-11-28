<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 11: marketing (erd §15). Segments are typed rule trees evaluated at send time;
 * campaigns move draft → pending_approval → approved → sending → sent, and only someone with
 * campaign.approve can approve; recipients carry their message log, click and the booking the
 * campaign led to. Offer codes become POS discounts; redemptions are append-only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('segments', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('salon_id')->constrained();
            $table->string('name', 120);
            $table->json('rules');
            $table->unsignedInteger('cached_count')->default(0);
            $table->timestamp('counted_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('offer_codes', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('salon_id')->constrained();
            $table->string('code', 40);
            $table->string('calc', 8); // fixed (minor units), percent (basis points)
            $table->integer('value');
            $table->unsignedInteger('max_uses')->nullable();
            $table->unsignedSmallInteger('per_customer_limit')->default(1);
            $table->json('service_ids')->nullable(); // null = whole order
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['salon_id', 'code']);
        });

        Schema::create('automation_rules', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('salon_id')->constrained();
            $table->string('type', 20); // reactivation
            $table->string('name', 120);
            $table->json('config'); // inactive_days, repeat_days
            $table->json('blueprint'); // channel, content, whatsapp template, offer code
            $table->boolean('is_active')->default(false);
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('last_run_at')->nullable();
            $table->timestamps();
        });

        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('salon_id')->constrained();
            $table->string('name', 120);
            $table->string('channel', 12); // in_app, push, email, whatsapp, sms
            $table->json('content'); // {ar: {title, body}, en: {title, body}}
            $table->json('variant_b')->nullable(); // A/B: the second content; null = no test
            $table->string('whatsapp_template', 120)->nullable();
            $table->json('whatsapp_params')->nullable(); // variable names for {{1}}, {{2}} …
            $table->foreignId('segment_id')->nullable()->constrained()->nullOnDelete();
            $table->json('rules')->nullable(); // rules frozen at submission
            $table->foreignId('offer_code_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('automation_rule_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('scheduled_at')->nullable();
            $table->string('status', 20)->default('draft'); // draft, pending_approval, approved, sending, sent, cancelled
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->timestamp('approved_at')->nullable();
            $table->string('rejection_reason', 190)->nullable();
            $table->timestamp('sending_started_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->unsignedSmallInteger('frequency_cap_days')->default(7);
            $table->unsignedSmallInteger('attribution_days')->default(7);
            $table->timestamps();
            $table->index(['salon_id', 'status', 'scheduled_at']);
        });

        Schema::create('campaign_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained();
            $table->char('variant', 1)->default('A');
            $table->string('status', 12); // queued, sent, suppressed, capped, failed
            $table->string('reason', 40)->nullable();
            $table->foreignId('notification_log_id')->nullable()->constrained()->nullOnDelete();
            $table->char('token', 32)->unique(); // click tracking
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('clicked_at')->nullable();
            $table->foreignId('attributed_booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->timestamp('attributed_at')->nullable();
            $table->timestamps();
            $table->unique(['campaign_id', 'customer_id']);
            $table->index(['customer_id', 'status', 'sent_at']);
        });

        Schema::create('offer_code_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('offer_code_id')->constrained();
            $table->foreignId('customer_id')->nullable()->constrained();
            $table->foreignId('pos_order_id')->constrained();
            $table->foreignId('pos_order_discount_id')->unique()->constrained();
            $table->bigInteger('amount');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['offer_code_id', 'customer_id']);
        });
    }

    public function down(): void
    {
        foreach (['offer_code_redemptions', 'campaign_recipients', 'campaigns', 'automation_rules', 'offer_codes', 'segments'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
