<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 11: the notification hub and WhatsApp (erd §14). Every send is a log row (queued → sent →
 * delivered → read, or failed / suppressed with a reason) processed by a queued job. Templates are
 * salon overrides of the platform defaults that live in lang/{ar,en}/notifications.php. Consent is
 * an append-only ledger; WhatsApp accounts keep their credentials encrypted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->string('event_key', 80);
            $table->string('channel', 12); // push, in_app, email, whatsapp, sms
            $table->char('locale', 2);
            $table->string('subject', 190)->nullable();
            $table->text('body');
            $table->string('whatsapp_template', 120)->nullable(); // approved template name for this event
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['salon_id', 'event_key', 'channel', 'locale']);
        });

        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->string('notifiable_type', 40);
            $table->unsignedBigInteger('notifiable_id');
            $table->string('event_key', 80);
            $table->string('channel', 12);
            $table->char('locale', 2);
            $table->unsignedBigInteger('campaign_id')->nullable();
            $table->string('status', 12); // queued, sent, delivered, read, failed, suppressed
            $table->string('reason', 40)->nullable(); // why it was suppressed
            $table->string('provider', 40)->nullable();
            $table->string('provider_message_id', 190)->nullable();
            $table->text('error')->nullable();
            $table->json('variables');
            $table->json('rendered')->nullable(); // title / body as sent
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();
            $table->index(['provider', 'provider_message_id']);
            $table->index(['salon_id', 'created_at']);
            $table->index(['notifiable_type', 'notifiable_id', 'event_key']);
            $table->index(['campaign_id', 'status']);
        });

        // The in-app centre (customers per salon, staff per salon).
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('salon_id')->constrained();
            $table->string('notifiable_type', 40);
            $table->unsignedBigInteger('notifiable_id');
            $table->string('event_key', 80);
            $table->string('title', 190);
            $table->text('body');
            $table->json('data'); // link, ids
            $table->foreignId('notification_log_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['notifiable_type', 'notifiable_id', 'read_at']);
        });

        Schema::create('communication_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('customer_id')->constrained();
            $table->string('channel', 12); // whatsapp, sms, email
            $table->string('scope', 12); // all (any message), marketing (offers only)
            $table->string('action', 8); // opt_in, opt_out
            $table->string('source', 16); // app, keyword, staff, import
            $table->string('actor_type', 40)->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['customer_id', 'channel', 'scope', 'id']);
        });

        Schema::create('whatsapp_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->unique()->constrained();
            $table->string('provider', 20)->default('cloud_api');
            $table->string('waba_id', 64);
            $table->string('phone_number_id', 64)->unique();
            $table->string('display_number', 32);
            $table->text('credentials'); // encrypted: access token
            $table->string('status', 10)->default('pending'); // pending, active, disabled
            $table->timestamp('templates_synced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('whatsapp_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('whatsapp_account_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('language', 10);
            $table->string('category', 16); // utility, marketing, authentication
            $table->string('status', 10); // approved, pending, rejected, paused
            $table->json('components');
            $table->unsignedTinyInteger('body_params')->default(0);
            $table->timestamp('synced_at');
            $table->timestamps();
            $table->unique(['whatsapp_account_id', 'name', 'language']);
        });

        Schema::create('whatsapp_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('customer_id')->constrained();
            $table->string('wa_id', 32);
            $table->timestamp('last_inbound_at')->nullable(); // opens the 24-hour service window
            $table->timestamps();
            $table->unique(['salon_id', 'customer_id']);
            $table->index(['salon_id', 'wa_id']);
        });

        // Webhook deliveries already handled (idempotency).
        Schema::create('whatsapp_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_key', 190)->unique();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['whatsapp_webhook_events', 'whatsapp_contacts', 'whatsapp_templates', 'whatsapp_accounts', 'communication_consents', 'notifications', 'notification_logs', 'notification_templates'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
