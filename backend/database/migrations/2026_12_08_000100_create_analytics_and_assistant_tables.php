<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 12 (ADR-017): daily aggregates the dashboards and the assistant read, and the assistant's
 * conversations. Aggregates are rebuilt from the ledgers; they are never edited by hand.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('metrics_daily', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->date('date'); // local day (the branch's time zone; the salon's for the salon grain)
            $table->string('grain', 8); // salon, branch, barber, service
            $table->unsignedBigInteger('grain_id')->default(0); // 0 for the salon grain
            $table->unsignedBigInteger('branch_key')->default(0); // 0 = all branches (not an FK)
            $table->bigInteger('revenue_amount')->default(0); // completed sales, excl. tips and balance-due lines
            $table->bigInteger('tips_amount')->default(0);
            $table->bigInteger('refunds_amount')->default(0); // refunds paid out that day (salon and branch grains)
            $table->unsignedInteger('items_sold')->default(0);
            $table->unsignedInteger('bookings_total')->default(0);
            $table->unsignedInteger('bookings_completed')->default(0);
            $table->unsignedInteger('bookings_cancelled')->default(0);
            $table->unsignedInteger('bookings_no_show')->default(0);
            $table->unsignedInteger('booked_minutes')->default(0);
            $table->unsignedInteger('available_minutes')->default(0);
            $table->unsignedInteger('customers_served')->default(0);
            $table->unsignedInteger('new_customers')->default(0);
            $table->unsignedInteger('returning_customers')->default(0);
            $table->bigInteger('loyalty_points_issued')->default(0);
            $table->bigInteger('loyalty_points_redeemed')->default(0);
            $table->integer('loyalty_punches_issued')->default(0);
            $table->unsignedInteger('loyalty_redemptions')->default(0);
            $table->unsignedInteger('active_members')->default(0);
            $table->bigInteger('membership_mrr_amount')->default(0);
            $table->char('currency', 3);
            $table->timestamp('computed_at');
            $table->unique(['salon_id', 'date', 'grain', 'grain_id', 'branch_key'], 'metrics_daily_unique');
            $table->index(['salon_id', 'grain', 'date']);
        });

        Schema::create('assistant_conversations', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->string('title', 120);
            $table->string('locale', 2);
            $table->timestamps();
            $table->index(['salon_id', 'user_id', 'updated_at']);
        });

        Schema::create('assistant_messages', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('conversation_id')->constrained('assistant_conversations')->cascadeOnDelete();
            $table->string('role', 10); // user, assistant
            $table->string('status', 10)->default('done'); // pending, done, failed (assistant replies)
            $table->text('content');
            $table->json('tool_calls')->nullable(); // [{tool, input, output}] behind this answer
            $table->json('sources')->nullable(); // metric chips: [{metric, from, to, branch}]
            $table->json('suggestions')->nullable(); // [{label, action, url}]
            $table->string('error', 40)->nullable(); // code shown when an answer could not be produced
            $table->string('provider', 40)->nullable();
            $table->string('model', 80)->nullable();
            $table->unsignedInteger('tokens_in')->default(0);
            $table->unsignedInteger('tokens_out')->default(0);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
            $table->index(['conversation_id', 'id']);
        });
    }

    public function down(): void
    {
        foreach (['assistant_messages', 'assistant_conversations', 'metrics_daily'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
