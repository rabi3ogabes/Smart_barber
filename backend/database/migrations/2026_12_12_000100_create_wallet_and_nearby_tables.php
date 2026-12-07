<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Phase 16 — digital wallet stamp cards and nearby alerts (ADR-021).
 *
 * The wallet card is a view of the existing punch-card ledger: a pass row only names the card
 * (serial, links, desk code, device tokens). Stamps are never stored here.
 */
return new class extends Migration
{
    public function up(): void
    {
        // One wallet design per punch-card program.
        Schema::create('wallet_card_designs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('program_id')->constrained('loyalty_programs');
            $table->json('design');
            $table->json('terms')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->unique(['salon_id', 'program_id']);
        });

        // A customer's card for one program. Created when they first open or add it.
        Schema::create('wallet_passes', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('program_id')->constrained('loyalty_programs');
            $table->foreignId('customer_id')->constrained();
            $table->uuid('serial')->unique();
            $table->char('token', 40)->unique();        // public web card link
            $table->char('desk_code', 8);                // typed at the desk when a scan fails
            $table->char('auth_token', 40);              // PassKit authenticationToken
            $table->unsignedInteger('version')->default(1);
            $table->string('google_object_id', 160)->nullable();
            $table->timestamp('apple_added_at')->nullable();
            $table->timestamp('google_added_at')->nullable();
            $table->timestamp('last_viewed_at')->nullable();
            $table->timestamp('refreshed_at')->nullable();
            $table->timestamps();
            $table->unique(['program_id', 'customer_id']);
            $table->unique(['salon_id', 'desk_code']);
        });

        // Apple devices that installed a pass (PassKit web service).
        Schema::create('wallet_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('wallet_pass_id')->constrained()->cascadeOnDelete();
            $table->string('device_library_id', 128);
            $table->string('push_token', 200);
            $table->string('pass_type_id', 190);
            $table->timestamps();
            $table->unique(['device_library_id', 'pass_type_id', 'wallet_pass_id'], 'wallet_reg_device_pass');
            $table->index('push_token');
        });

        // Platform credentials (Super Admin). Secrets are encrypted by the model casts.
        Schema::create('wallet_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('apple_enabled')->default(false);
            $table->string('apple_pass_type_id', 190)->nullable();
            $table->string('apple_team_id', 20)->nullable();
            $table->text('apple_certificate')->nullable();
            $table->text('apple_certificate_password')->nullable();
            $table->text('apple_wwdr')->nullable();
            $table->boolean('google_enabled')->default(false);
            $table->string('google_issuer_id', 40)->nullable();
            $table->text('google_service_account')->nullable();
            $table->json('last_check')->nullable();
            $table->timestamps();
        });

        // Nearby alerts: one zone per branch, inside the platform caps.
        Schema::create('nearby_zones', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('branch_id')->constrained();
            $table->boolean('is_active')->default(true);
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->unsignedInteger('radius_m');
            $table->json('title');
            $table->json('body');
            $table->time('active_from')->default('09:00:00');   // branch local time
            $table->time('active_until')->default('21:00:00');
            $table->timestamps();
            $table->unique(['salon_id', 'branch_id']);
        });

        // The salon's own limits (never above the platform's).
        Schema::create('nearby_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->unique()->constrained();
            $table->boolean('enabled')->default(false);
            $table->unsignedTinyInteger('max_per_day')->default(1);
            $table->unsignedTinyInteger('max_per_week')->default(2);
            $table->unsignedSmallInteger('min_gap_hours')->default(24);
            $table->boolean('skip_if_booked_today')->default(true);
            $table->unsignedSmallInteger('skip_if_visited_days')->default(3);
            $table->timestamps();
        });

        // A customer's explicit opt-in (location "Always" + this salon's alerts).
        Schema::create('nearby_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('customer_id')->constrained();
            $table->boolean('granted')->default(false);
            $table->timestamp('granted_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->string('platform', 16)->nullable();
            $table->timestamps();
            $table->unique(['salon_id', 'customer_id']);
        });

        // Append-only log of every geofence entry and the server's decision.
        Schema::create('nearby_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('customer_id')->constrained();
            $table->foreignId('zone_id')->constrained('nearby_zones');
            $table->foreignId('branch_id')->constrained();
            $table->string('client_event_id', 64);
            $table->string('decision', 32);          // sent | skipped
            $table->string('reason', 48)->nullable(); // why it was skipped
            $table->foreignId('notification_log_id')->nullable();
            $table->timestamp('entered_at');
            $table->timestamp('opened_at')->nullable();
            $table->foreignId('booking_id')->nullable(); // first booking within 24h of a sent alert
            $table->timestamp('created_at')->nullable();
            $table->unique(['customer_id', 'client_event_id']);
            $table->index(['salon_id', 'customer_id', 'decision', 'entered_at']);
            $table->index(['salon_id', 'entered_at']);
        });

        // Add-ons (prices are placeholders; the Super Admin edits them in Plans & add-ons).
        if (Schema::hasTable('addons') && DB::table('addons')->exists()) {
            $sort = (int) DB::table('addons')->max('sort_order');
            foreach ([
                'wallet_cards' => [['en' => 'Digital wallet cards', 'ar' => 'بطاقات المحفظة الرقمية'], 4900],
                'nearby_alerts' => [['en' => 'Nearby alerts', 'ar' => 'تنبيهات القرب'], 5900],
            ] as $code => [$name, $monthly]) {
                if (DB::table('addons')->where('code', $code)->exists()) {
                    continue;
                }
                $prices = [];
                foreach ([1 => 0, 3 => 500, 6 => 1000, 12 => 1700] as $months => $bp) {
                    $exact = intdiv($monthly * $months * (10000 - $bp) + 5000, 10000);
                    $prices[$months] = intdiv($exact + 50, 100) * 100;
                }
                DB::table('addons')->insert([
                    'public_id' => (string) Str::ulid(), 'code' => $code, 'feature_key' => $code, 'name' => json_encode($name, JSON_UNESCAPED_UNICODE),
                    'currency' => 'QAR', 'prices' => json_encode($prices), 'limits' => null, 'is_active' => true,
                    'sort_order' => ++$sort, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('addons')) {
            DB::table('addons')->whereIn('code', ['wallet_cards', 'nearby_alerts'])
                ->whereNotExists(fn ($q) => $q->from('subscription_addons')->whereColumn('subscription_addons.addon_id', 'addons.id'))
                ->delete();
        }
        Schema::dropIfExists('nearby_events');
        Schema::dropIfExists('nearby_consents');
        Schema::dropIfExists('nearby_settings');
        Schema::dropIfExists('nearby_zones');
        Schema::dropIfExists('wallet_settings');
        Schema::dropIfExists('wallet_registrations');
        Schema::dropIfExists('wallet_passes');
        Schema::dropIfExists('wallet_card_designs');
    }
};
