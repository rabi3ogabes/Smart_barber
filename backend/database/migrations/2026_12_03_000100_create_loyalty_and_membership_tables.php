<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 7: loyalty (erd §9) and memberships (erd §10). Ledgers are append-only; balances are caches
 * derived from them (rule 4). Both modules are gated by salon_features.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loyalty_programs', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('salon_id')->constrained();
            $table->string('type', 16); // punch_card, points
            $table->json('name');
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->json('rules');
            $table->json('branch_ids')->nullable(); // null = every branch
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('loyalty_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('program_id')->constrained('loyalty_programs');
            $table->foreignId('customer_id')->constrained();
            $table->integer('points_balance')->default(0); // cache of the ledger
            $table->smallInteger('punches')->default(0); // cache of the ledger
            $table->timestamps();
            $table->unique(['program_id', 'customer_id']);
        });

        Schema::create('loyalty_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('program_id')->constrained('loyalty_programs');
            $table->foreignId('customer_id')->constrained();
            $table->string('type', 10); // earn, redeem, expire, adjust, reverse
            $table->integer('points')->default(0); // signed
            $table->smallInteger('punches')->default(0); // signed
            $table->string('source_type', 40);
            $table->unsignedBigInteger('source_id')->nullable(); // null only for manual adjustments
            $table->foreignId('reverses_id')->nullable()->constrained('loyalty_transactions');
            $table->timestamp('expires_at')->nullable();
            $table->string('reason', 190)->nullable();
            $table->string('actor_type', 32)->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->timestamp('created_at')->useCurrent();
            // Never earn (or redeem, or reverse) twice for the same source. Adjustments have no source id
            // (NULLs never collide), so several may be posted.
            $table->unique(['program_id', 'source_type', 'source_id', 'type'], 'loyalty_tx_source_unique');
            $table->index(['program_id', 'customer_id', 'created_at']);
        });

        Schema::create('loyalty_rewards', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('program_id')->constrained('loyalty_programs');
            $table->foreignId('customer_id')->constrained();
            $table->string('status', 10); // available, redeemed, expired, voided
            $table->foreignId('issued_transaction_id')->nullable()->constrained('loyalty_transactions'); // set in the same transaction
            $table->foreignId('redeemed_transaction_id')->nullable()->constrained('loyalty_transactions');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->index(['customer_id', 'status']);
        });

        Schema::create('membership_plans', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('salon_id')->constrained();
            $table->json('name');
            $table->json('description')->nullable();
            $table->bigInteger('price');
            $table->string('period', 10); // monthly, quarterly, yearly
            $table->unsignedSmallInteger('extras_discount_bp')->default(0);
            $table->unsignedTinyInteger('max_uses_per_day')->default(1);
            $table->unsignedTinyInteger('max_pauses_per_term')->default(1);
            $table->unsignedSmallInteger('max_pause_days')->default(14);
            $table->json('branch_ids')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('membership_plan_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('plan_id')->constrained('membership_plans')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained();
            $table->unsignedSmallInteger('quantity')->nullable(); // per term; null = unlimited
            $table->unsignedSmallInteger('fair_use_cap')->nullable(); // per term, for unlimited
            $table->timestamps();
            $table->unique(['plan_id', 'service_id']);
        });

        Schema::create('customer_memberships', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('customer_id')->constrained();
            $table->foreignId('plan_id')->constrained('membership_plans');
            $table->foreignId('home_branch_id')->nullable()->constrained('branches'); // where it was sold; renewal drafts open here
            $table->string('status', 10); // active, paused, cancelled, expired
            $table->date('starts_on');
            $table->date('period_starts_on'); // start of the current term (usage limits count from here)
            $table->date('ends_on');
            $table->date('renew_at');
            $table->boolean('auto_renew')->default(true);
            $table->string('gateway_subscription_ref', 190)->nullable();
            $table->date('paused_from')->nullable();
            $table->date('paused_until')->nullable();
            $table->unsignedTinyInteger('pauses_used')->default(0);
            $table->timestamp('cancelled_at')->nullable();
            $table->bigInteger('price_snapshot');
            $table->char('currency', 3);
            // At most one active (or paused) membership per plan per customer.
            $table->string('active_key', 64)->nullable()->storedAs("IF(status IN ('active','paused'), CONCAT(customer_id,'-',plan_id), NULL)");
            $table->unique('active_key');
            $table->timestamps();
            $table->index(['salon_id', 'status', 'renew_at']);
        });

        Schema::create('membership_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('customer_membership_id')->constrained();
            $table->foreignId('service_id')->constrained();
            $table->foreignId('booking_id')->nullable()->constrained();
            $table->foreignId('pos_order_item_id')->nullable()->constrained();
            $table->string('type', 8); // use, reverse
            $table->smallInteger('quantity'); // signed
            $table->foreignId('reverses_id')->nullable()->constrained('membership_usages');
            $table->timestamp('used_at');
            $table->string('actor_type', 32)->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['customer_membership_id', 'used_at']);
            $table->unique(['reverses_id'], 'membership_usage_reversed_once');
        });

        Schema::create('membership_charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('customer_membership_id')->nullable()->constrained();
            $table->foreignId('pos_order_id')->nullable()->constrained();
            $table->date('period_start');
            $table->date('period_end');
            $table->foreignId('payment_id')->nullable()->constrained();
            $table->string('status', 8); // pending, paid, failed, waived
            $table->string('kind', 8)->default('renewal'); // purchase, renewal
            $table->timestamps();
            $table->index(['customer_membership_id', 'status']);
            $table->index('pos_order_id');
            // One charge per membership term: a renewal is never billed twice.
            $table->unique(['customer_membership_id', 'period_start'], 'membership_charge_term_unique');
        });
    }

    public function down(): void
    {
        foreach (['membership_charges', 'membership_usages', 'customer_memberships', 'membership_plan_services', 'membership_plans', 'loyalty_rewards', 'loyalty_transactions', 'loyalty_accounts', 'loyalty_programs'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
