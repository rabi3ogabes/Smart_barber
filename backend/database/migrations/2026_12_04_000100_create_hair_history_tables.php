<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 8: haircut history (erd §11). Styles are salon-level or platform defaults (salon_id null);
 * a visit's record is one row per booking; photos need the customer's current photo consent for
 * that salon (an append-only consent ledger) and are private media served by signed URLs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('haircut_styles', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('salon_id')->nullable()->constrained(); // null = platform default
            $table->json('name');
            $table->string('kind', 8); // hair, beard
            $table->string('category', 16); // fade, crop, classic, textured, long, beard_trim, beard_shape, other
            $table->foreignId('image_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['salon_id', 'kind', 'is_active']);
        });

        Schema::create('customer_hair_history', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('customer_id')->constrained();
            $table->foreignId('booking_id')->nullable()->unique()->constrained();
            $table->foreignId('barber_id')->nullable()->constrained();
            $table->foreignId('hair_style_id')->nullable()->constrained('haircut_styles')->nullOnDelete();
            $table->foreignId('beard_style_id')->nullable()->constrained('haircut_styles')->nullOnDelete();
            $table->json('guard_numbers')->nullable(); // {"sides": 1, "top": 4}
            $table->string('length_notes', 190)->nullable();
            $table->json('products_used')->nullable(); // list of product names or ids
            $table->text('notes_private')->nullable(); // staff only
            $table->text('notes_visible')->nullable(); // shown to the customer
            $table->timestamps();
            $table->softDeletes();
            $table->index(['salon_id', 'customer_id', 'created_at']);
        });

        Schema::create('customer_photo_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('customer_id')->constrained();
            $table->string('action', 8); // granted, revoked
            $table->string('policy_version', 20);
            $table->string('channel', 16); // app, staff_device
            $table->string('actor_type', 32)->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['customer_id', 'id']);
        });

        Schema::create('hair_history_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('hair_history_id')->constrained('customer_hair_history')->cascadeOnDelete();
            $table->foreignId('media_id')->constrained('media');
            $table->string('angle', 8); // front, left, right, back, top
            $table->foreignId('consent_id')->constrained('customer_photo_consents');
            $table->timestamps();
        });

        Schema::create('customer_favourite_styles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('customer_id')->constrained();
            $table->foreignId('haircut_style_id')->constrained('haircut_styles')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['customer_id', 'haircut_style_id']);
        });

        $this->seedPlatformStyles();
    }

    public function down(): void
    {
        foreach (['customer_favourite_styles', 'hair_history_photos', 'customer_photo_consents', 'customer_hair_history', 'haircut_styles'] as $t) {
            Schema::dropIfExists($t);
        }
    }

    /** Platform defaults every salon starts with (salons add or hide their own). */
    private function seedPlatformStyles(): void
    {
        $styles = [
            ['hair', 'fade', 'Low fade', 'تدريج منخفض'],
            ['hair', 'fade', 'Mid fade', 'تدريج متوسط'],
            ['hair', 'fade', 'High fade', 'تدريج عالٍ'],
            ['hair', 'fade', 'Skin fade', 'تدريج على الجلد'],
            ['hair', 'crop', 'French crop', 'قصة فرنسية'],
            ['hair', 'crop', 'Buzz cut', 'قصة قصيرة جداً'],
            ['hair', 'classic', 'Classic side part', 'فرق جانبي كلاسيكي'],
            ['hair', 'classic', 'Slick back', 'تسريحة للخلف'],
            ['hair', 'classic', 'Pompadour', 'بومبادور'],
            ['hair', 'textured', 'Textured quiff', 'كويف بملمس'],
            ['hair', 'textured', 'Messy top', 'أعلى غير مرتّب'],
            ['hair', 'long', 'Long layered', 'طويل متدرّج'],
            ['beard', 'beard_trim', 'Short boxed beard', 'لحية قصيرة مربّعة'],
            ['beard', 'beard_trim', 'Stubble', 'لحية خفيفة'],
            ['beard', 'beard_shape', 'Full beard, shaped', 'لحية كاملة مهذّبة'],
            ['beard', 'beard_shape', 'Goatee', 'سكسوكة'],
            ['beard', 'other', 'Clean shave', 'حلاقة كاملة'],
        ];
        $now = now();
        foreach ($styles as $i => [$kind, $category, $en, $ar]) {
            DB::table('haircut_styles')->insert([
                'public_id' => (string) str()->ulid(),
                'salon_id' => null,
                'name' => json_encode(['ar' => $ar, 'en' => $en], JSON_UNESCAPED_UNICODE),
                'kind' => $kind,
                'category' => $category,
                'is_active' => true,
                'sort_order' => $i,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
};
