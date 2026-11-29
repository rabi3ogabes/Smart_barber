<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 14 (ADR-019): the platform sells plans and add-ons to salons. These tables are platform
 * data (no tenant scope) except where a salon_id says whose row it is. Money is integer minor units;
 * issued invoices and the credit ledger are never edited.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('code', 32)->unique(); // starter, professional, enterprise
            $table->json('name');
            $table->json('description')->nullable();
            $table->char('currency', 3);
            $table->json('prices'); // {"1": minor, "3": minor, "6": minor, "12": minor} — total per billing period
            $table->json('limits'); // branches, staff_seats, bookings_per_month, ai_generations_per_month, whatsapp_messages_per_month, storage_gb (null = unlimited)
            $table->unsignedSmallInteger('trial_days')->default(14);
            $table->boolean('is_public')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('plan_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('subscription_plans')->cascadeOnDelete();
            $table->string('feature_key', 64);
            $table->json('limits')->nullable(); // feature-specific limits (e.g. ai_studio generations_per_month)
            $table->unique(['plan_id', 'feature_key']);
        });

        Schema::create('addons', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('code', 32)->unique();
            $table->string('feature_key', 64);
            $table->json('name');
            $table->json('description')->nullable();
            $table->char('currency', 3);
            $table->json('prices'); // per billing period, like plans
            $table->json('limits')->nullable(); // extra allowance it brings (added to the plan's)
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('code', 40)->unique();
            $table->string('calc', 8); // percent (basis points), fixed (minor units)
            $table->integer('value');
            $table->char('currency', 3)->nullable(); // fixed coupons only
            $table->string('duration', 10); // once, repeating, forever
            $table->unsignedSmallInteger('duration_months')->nullable(); // repeating
            $table->unsignedInteger('max_redemptions')->nullable();
            $table->json('plan_codes')->nullable(); // null = any plan
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('salon_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('plan_id')->constrained('subscription_plans');
            $table->unsignedTinyInteger('period_months'); // 1, 3, 6, 12
            $table->string('status', 12); // trialing, active, past_due, grace, suspended, cancelled
            $table->bigInteger('price_amount'); // plan price for the period, snapshot
            $table->char('currency', 3);
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('current_period_start');
            $table->timestamp('current_period_end');
            $table->boolean('cancel_at_period_end')->default(false);
            $table->foreignId('coupon_id')->nullable()->constrained();
            $table->timestamp('coupon_ends_at')->nullable(); // repeating coupons
            $table->timestamp('past_due_since')->nullable();
            $table->timestamp('grace_ends_at')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->json('limit_overrides')->nullable(); // Super Admin: per-salon limits that win over the plan's
            $table->timestamps();
            $table->index(['status', 'current_period_end']);
        });

        Schema::create('subscription_addons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained('salon_subscriptions')->cascadeOnDelete();
            $table->foreignId('addon_id')->constrained();
            $table->bigInteger('price_amount'); // per period, snapshot
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
            $table->index(['subscription_id', 'ended_at']);
        });

        Schema::create('coupon_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupon_id')->constrained();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('subscription_id')->constrained('salon_subscriptions');
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['coupon_id', 'salon_id']);
        });

        Schema::create('platform_invoices', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('number', 24)->unique(); // SB-2026-000001, gapless platform-wide
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('subscription_id')->nullable()->constrained('salon_subscriptions');
            $table->string('reason', 16); // subscription, renewal, change, addon
            $table->string('status', 12); // open, paid, void
            $table->json('lines'); // [{description: {ar,en}, amount}] — frozen when issued
            $table->bigInteger('subtotal_amount');
            $table->bigInteger('discount_amount')->default(0);
            $table->bigInteger('credit_applied_amount')->default(0);
            $table->unsignedSmallInteger('tax_rate_bp')->default(0);
            $table->bigInteger('tax_amount')->default(0);
            $table->bigInteger('total_amount');
            $table->char('currency', 3);
            $table->timestamp('period_start')->nullable();
            $table->timestamp('period_end')->nullable();
            $table->timestamp('issued_at');
            $table->timestamp('due_at');
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->string('void_reason', 190)->nullable();
            $table->unsignedTinyInteger('reminders_sent')->default(0);
            $table->timestamp('last_reminded_at')->nullable();
            $table->timestamps();
            $table->index(['salon_id', 'status']);
            $table->index(['status', 'due_at']);
        });

        Schema::create('platform_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('platform_invoices');
            $table->foreignId('salon_id')->constrained();
            $table->string('method', 16); // gateway, bank_transfer, credit
            $table->string('provider', 40)->nullable();
            $table->string('provider_ref', 190)->nullable();
            $table->string('checkout_url', 500)->nullable();
            $table->bigInteger('amount');
            $table->char('currency', 3);
            $table->string('status', 10); // pending, succeeded, failed
            $table->string('note', 190)->nullable();
            $table->unsignedBigInteger('recorded_by')->nullable(); // platform admin for manual payments
            $table->timestamp('succeeded_at')->nullable();
            $table->timestamps();
            $table->unique(['provider', 'provider_ref']);
        });

        Schema::create('billing_credits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->bigInteger('amount'); // + credit granted (e.g. a downgrade's unused time), − credit used on an invoice
            $table->char('currency', 3);
            $table->string('reason', 32); // proration, applied, manual
            $table->foreignId('invoice_id')->nullable()->constrained('platform_invoices');
            $table->string('note', 190)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['salon_id', 'id']);
        });

        Schema::create('usage_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->string('meter', 32);
            $table->string('period', 7); // YYYY-MM, or 'current' for non-monthly meters
            $table->unsignedTinyInteger('level'); // 80, 100
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['salon_id', 'meter', 'period', 'level']);
        });

        Schema::create('impersonations', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('platform_admin_id')->constrained();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('user_id')->constrained(); // who the admin acts as (the owner)
            $table->string('reason', 500);
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at'); // the link, not the session
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
            $table->index(['salon_id', 'created_at']);
        });

        Schema::create('support_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('platform_admin_id')->constrained();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('platform_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 64)->unique();
            $table->json('value');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['platform_settings', 'support_notes', 'impersonations', 'usage_alerts', 'billing_credits', 'platform_payments', 'platform_invoices',
            'coupon_redemptions', 'subscription_addons', 'salon_subscriptions', 'coupons', 'addons', 'plan_features', 'subscription_plans'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
