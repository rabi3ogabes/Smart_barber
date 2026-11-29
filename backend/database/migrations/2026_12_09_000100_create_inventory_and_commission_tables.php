<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 13 (ADR-018): stock is the sum of an append-only movement ledger (branch_stock is its
 * cache); purchase orders and stocktakes; commissions as an append-only ledger with statements
 * that lock on approval.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('salon_id')->constrained();
            $table->string('name', 120);
            $table->string('contact_name', 120)->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('email', 190)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('branch_stock', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('branch_id')->constrained();
            $table->foreignId('product_id')->constrained();
            $table->integer('on_hand')->default(0); // cache of SUM(inventory_movements.quantity)
            $table->unsignedInteger('low_stock_threshold')->nullable();
            $table->timestamp('low_alerted_at')->nullable(); // set when an alert went out; cleared when stock is back above
            $table->timestamps();
            $table->unique(['branch_id', 'product_id']);
        });

        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('branch_id')->constrained();
            $table->foreignId('product_id')->constrained();
            $table->string('type', 16); // purchase, sale, service_use, adjustment, transfer_out, transfer_in, return, stocktake
            $table->integer('quantity'); // signed
            $table->bigInteger('unit_cost')->default(0); // minor units, at the time of the movement
            $table->string('source_type', 40)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->char('transfer_group', 26)->nullable();
            $table->string('reason', 190)->nullable();
            $table->string('actor_type', 32)->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['branch_id', 'product_id', 'id']);
            $table->index(['salon_id', 'created_at']);
            $table->index(['source_type', 'source_id']);
            $table->index('transfer_group');
        });

        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('branch_id')->constrained();
            $table->foreignId('supplier_id')->constrained();
            $table->string('reference', 40); // PO-2026-0001
            $table->string('status', 20)->default('draft'); // draft, ordered, partially_received, received, cancelled
            $table->date('expected_on')->nullable();
            $table->bigInteger('total_amount')->default(0);
            $table->char('currency', 3);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('ordered_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->unique(['salon_id', 'reference']);
            $table->index(['salon_id', 'status']);
        });

        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained();
            $table->unsignedInteger('qty_ordered');
            $table->unsignedInteger('qty_received')->default(0);
            $table->bigInteger('unit_cost');
            $table->timestamps();
            $table->unique(['purchase_order_id', 'product_id']);
        });

        Schema::create('stocktakes', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('branch_id')->constrained();
            $table->string('status', 12)->default('counting'); // counting, completed, cancelled
            $table->foreignId('started_by')->constrained('users');
            $table->foreignId('completed_by')->nullable()->constrained('users');
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('stocktake_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('stocktake_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained();
            $table->integer('expected_qty'); // on hand when the count started
            $table->integer('counted_qty')->nullable();
            $table->integer('variance')->nullable(); // counted − expected, set on completion
            $table->bigInteger('unit_cost')->default(0);
            $table->timestamps();
            $table->unique(['stocktake_id', 'product_id']);
        });

        Schema::create('commission_rules', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('barber_id')->nullable()->constrained(); // null = every barber
            $table->string('applies_to', 8); // service (incl. add-ons), product
            $table->string('target_type', 20)->nullable(); // null = all; service, product, service_category, product_category
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('calc', 8); // percent (basis points), fixed (minor units per unit sold)
            $table->integer('value');
            $table->json('tiers')->nullable(); // [{from_amount, value}] by the barber's month-to-date sales of this kind
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->index(['salon_id', 'applies_to', 'is_active']);
        });

        Schema::create('commission_statements', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('barber_id')->constrained();
            $table->date('period_start');
            $table->date('period_end');
            $table->string('status', 10)->default('draft'); // draft, approved (locked)
            $table->bigInteger('services_amount')->default(0);
            $table->bigInteger('products_amount')->default(0);
            $table->bigInteger('tips_amount')->default(0);
            $table->bigInteger('deductions_amount')->default(0);
            $table->bigInteger('total_amount')->default(0);
            $table->char('currency', 3);
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['barber_id', 'period_start', 'period_end']);
            $table->index(['salon_id', 'period_start']);
        });

        Schema::create('barber_commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('barber_id')->constrained();
            $table->foreignId('branch_id')->constrained();
            $table->foreignId('pos_order_id')->constrained();
            $table->foreignId('pos_order_item_id')->constrained();
            $table->foreignId('rule_id')->nullable()->constrained('commission_rules');
            $table->string('kind', 8); // service, product, tip
            $table->string('type', 8); // earn, reverse
            $table->integer('quantity'); // signed with type
            $table->bigInteger('base_amount'); // signed: line amount before tax
            $table->string('calc', 8)->nullable(); // snapshot of the rule as applied
            $table->integer('rate')->nullable();
            $table->bigInteger('commission_amount'); // signed
            $table->foreignId('reverses_id')->nullable()->constrained('barber_commissions');
            $table->foreignId('statement_id')->nullable()->constrained('commission_statements');
            $table->timestamp('occurred_at');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['barber_id', 'occurred_at']);
            $table->index(['salon_id', 'statement_id']);
        });

        Schema::create('commission_deductions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('statement_id')->constrained('commission_statements')->cascadeOnDelete();
            $table->bigInteger('amount'); // positive; subtracted from the total
            $table->string('reason', 190);
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['commission_deductions', 'barber_commissions', 'commission_statements', 'commission_rules', 'stocktake_lines', 'stocktakes',
            'purchase_order_items', 'purchase_orders', 'inventory_movements', 'branch_stock', 'suppliers'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
