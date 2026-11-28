<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 6: payments (Payment module), a minimal product catalog (Inventory module; stock arrives in
 * Phase 13), POS orders, invoices and cash shifts (Pos module) — erd.md §7, §8, §17.
 * Money is signed BIGINT minor units + currency (ADR-003). Completed orders, succeeded payments,
 * invoices and cash movements are append-only: corrections are new rows.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->string('code', 40);
            $table->json('name');
            $table->string('type', 20); // cash, card_terminal, online, wallet, other
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['salon_id', 'code']);
        });

        Schema::create('product_categories', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('salon_id')->constrained();
            $table->json('name');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('category_id')->nullable()->constrained('product_categories');
            $table->string('sku', 64);
            $table->string('barcode', 64)->nullable();
            $table->json('name');
            $table->bigInteger('cost_amount')->default(0);
            $table->bigInteger('retail_price');
            $table->string('tax_class', 16)->default('standard');
            $table->string('usage', 16)->default('retail'); // retail, professional, both
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['salon_id', 'sku']);
            $table->index(['salon_id', 'barcode']);
        });

        Schema::create('cash_shifts', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('branch_id')->constrained();
            $table->string('status', 8); // open, closed
            $table->foreignId('opened_by')->constrained('users');
            $table->timestamp('opened_at');
            $table->bigInteger('opening_float');
            $table->foreignId('closed_by')->nullable()->constrained('users');
            $table->timestamp('closed_at')->nullable();
            $table->bigInteger('expected_cash')->nullable();
            $table->bigInteger('counted_cash')->nullable();
            $table->bigInteger('variance')->nullable();
            $table->char('currency', 3);
            $table->text('notes')->nullable();
            // At most one open shift per branch: the generated column is NULL once closed.
            $table->unsignedBigInteger('open_branch_key')->nullable()->storedAs("IF(status = 'open', branch_id, NULL)");
            $table->unique('open_branch_key');
            $table->timestamps();
            $table->index(['branch_id', 'status']);
        });

        Schema::create('cash_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('cash_shift_id')->constrained();
            $table->string('type', 10); // paid_in, paid_out
            $table->bigInteger('amount'); // positive; the type gives the direction
            $table->char('currency', 3);
            $table->string('reason', 190);
            $table->foreignId('actor_id')->constrained('users');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('pos_orders', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('branch_id')->constrained();
            $table->foreignId('customer_id')->nullable()->constrained();
            $table->foreignId('booking_id')->nullable()->unique()->constrained();
            $table->string('status', 20); // draft, completed, partially_refunded, refunded, void
            $table->bigInteger('subtotal_amount')->default(0);
            $table->bigInteger('discount_amount')->default(0);
            $table->bigInteger('tax_amount')->default(0);
            $table->bigInteger('tip_amount')->default(0);
            $table->bigInteger('total_amount')->default(0);
            $table->bigInteger('paid_amount')->default(0); // cache of succeeded payments
            $table->bigInteger('refunded_amount')->default(0); // cache of refunds (positive)
            $table->char('currency', 3);
            $table->foreignId('cash_shift_id')->nullable()->constrained();
            $table->foreignId('opened_by')->constrained('users');
            $table->foreignId('completed_by')->nullable()->constrained('users');
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['salon_id', 'branch_id', 'completed_at']);
            $table->index(['salon_id', 'customer_id']);
            $table->index(['salon_id', 'status']);
        });

        Schema::create('pos_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('pos_order_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10); // service, product, addon, tip, due
            $table->string('item_type', 32)->nullable();
            $table->unsignedBigInteger('item_id')->nullable();
            $table->json('name');
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->bigInteger('unit_price');
            $table->bigInteger('discount_amount')->default(0);
            $table->unsignedSmallInteger('tax_rate_bp')->default(0);
            $table->bigInteger('tax_amount')->default(0);
            $table->bigInteger('line_total');
            $table->foreignId('barber_id')->nullable()->constrained();
            $table->unsignedSmallInteger('refunded_quantity')->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('pos_order_discounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('pos_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pos_order_item_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('source', 16)->default('manual'); // manual, loyalty, membership, offer_code
            $table->string('source_ref_type', 32)->nullable();
            $table->unsignedBigInteger('source_ref_id')->nullable();
            $table->string('calc', 8); // fixed, percent
            $table->integer('value'); // minor units (fixed) or basis points (percent)
            $table->bigInteger('amount')->default(0); // resolved amount, recomputed while draft
            $table->string('reason', 190);
            $table->foreignId('applied_by')->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('branch_id')->nullable()->constrained();
            $table->string('payable_type', 40);
            $table->unsignedBigInteger('payable_id');
            $table->foreignId('customer_id')->nullable()->constrained();
            $table->foreignId('payment_method_id')->constrained();
            $table->string('kind', 8); // payment, refund
            $table->foreignId('refund_of_payment_id')->nullable()->constrained('payments');
            $table->bigInteger('amount'); // signed: refunds are negative
            $table->char('currency', 3);
            $table->string('status', 10); // pending, succeeded, failed, cancelled
            $table->string('provider', 40)->nullable();
            $table->string('provider_ref', 190)->nullable();
            $table->bigInteger('tendered_amount')->nullable();
            $table->bigInteger('change_amount')->nullable();
            $table->foreignId('cash_shift_id')->nullable()->constrained();
            $table->foreignId('received_by')->nullable()->constrained('users');
            $table->json('meta')->nullable();
            $table->timestamp('succeeded_at')->nullable();
            $table->timestamps();
            $table->unique(['provider', 'provider_ref']);
            $table->index(['salon_id', 'branch_id', 'succeeded_at']);
            $table->index(['payable_type', 'payable_id']);
        });

        Schema::create('gateway_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->nullable()->constrained();
            $table->string('provider', 40);
            $table->string('event_id', 190);
            $table->string('type', 80)->nullable();
            $table->boolean('signature_valid');
            $table->json('payload');
            $table->timestamp('processed_at')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
            $table->unique(['provider', 'event_id']);
        });

        Schema::create('invoice_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->string('kind', 12); // invoice, credit_note
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
            $table->unique(['salon_id', 'kind', 'year']);
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('branch_id')->constrained();
            $table->foreignId('pos_order_id')->constrained();
            $table->string('kind', 12); // invoice, credit_note
            $table->foreignId('credit_note_of_id')->nullable()->constrained('invoices');
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('sequence');
            $table->string('number', 40);
            $table->timestamp('issued_at');
            $table->json('seller_snapshot');
            $table->json('customer_snapshot')->nullable();
            $table->json('lines_snapshot');
            $table->bigInteger('subtotal_amount');
            $table->bigInteger('discount_amount')->default(0);
            $table->bigInteger('tax_amount');
            $table->bigInteger('tip_amount')->default(0);
            $table->bigInteger('total_amount');
            $table->char('currency', 3);
            $table->unsignedBigInteger('pdf_media_id')->nullable();
            $table->json('e_invoice_payload')->nullable();
            $table->timestamps();
            $table->unique(['salon_id', 'kind', 'year', 'sequence']);
            $table->index(['salon_id', 'issued_at']);
        });
    }

    public function down(): void
    {
        foreach (['invoices', 'invoice_sequences', 'gateway_webhook_events', 'payments', 'pos_order_discounts', 'pos_order_items', 'pos_orders', 'cash_movements', 'cash_shifts', 'products', 'product_categories', 'payment_methods'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
