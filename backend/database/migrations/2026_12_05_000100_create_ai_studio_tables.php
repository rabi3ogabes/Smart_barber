<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 9: AI Hair Studio (erd §12). The original photo is stored once, already stripped of EXIF
 * and resized, and is never modified; generations are queued on the `ai` queue; recommendations
 * score the salon's own haircut styles (traits added here) and are kept for audit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_studio_sessions', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('customer_id')->constrained();
            $table->foreignId('original_media_id')->nullable()->constrained('media')->nullOnDelete(); // null once purged
            $table->string('status', 10)->default('active'); // active, deleted
            $table->timestamp('delete_after'); // the original is purged then (salon setting, days)
            $table->timestamp('original_deleted_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
            $table->index(['salon_id', 'customer_id', 'status']);
            $table->index(['status', 'delete_after']);
        });

        Schema::create('ai_generations', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('session_id')->constrained('ai_studio_sessions');
            $table->foreignId('customer_id')->constrained();
            $table->json('params'); // hairstyle, beard, length, fade, colour
            $table->foreignId('hair_style_id')->nullable()->constrained('haircut_styles')->nullOnDelete();
            $table->foreignId('result_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('provider', 40)->nullable();
            $table->string('model', 80)->nullable();
            $table->unsignedInteger('cost_units')->default(0);
            $table->unsignedInteger('latency_ms')->nullable();
            $table->string('status', 12)->default('queued'); // queued, processing, succeeded, failed
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->string('error_code', 64)->nullable();
            $table->string('error_message', 255)->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
            $table->index(['salon_id', 'created_at']);
            $table->index(['customer_id', 'created_at']);
        });

        Schema::create('ai_saved_styles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('customer_id')->constrained();
            $table->foreignId('generation_id')->constrained('ai_generations')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['customer_id', 'generation_id']);
        });

        Schema::create('ai_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained();
            $table->foreignId('customer_id')->constrained();
            $table->json('inputs');
            $table->json('outputs'); // style ids, scores, reasons
            $table->string('provider', 40);
            $table->string('model', 80)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['customer_id', 'created_at']);
        });

        // What the recommender matches on: length, maintenance and vibe of each style.
        Schema::table('haircut_styles', function (Blueprint $table) {
            $table->json('traits')->nullable()->after('category');
        });
        $defaults = [
            'Low fade' => ['short', 'medium', 'modern'],
            'Mid fade' => ['short', 'medium', 'modern'],
            'High fade' => ['short', 'high', 'bold'],
            'Skin fade' => ['short', 'high', 'bold'],
            'French crop' => ['short', 'low', 'modern'],
            'Buzz cut' => ['short', 'low', 'natural'],
            'Classic side part' => ['medium', 'medium', 'classic'],
            'Slick back' => ['medium', 'high', 'classic'],
            'Pompadour' => ['medium', 'high', 'bold'],
            'Textured quiff' => ['medium', 'medium', 'modern'],
            'Messy top' => ['medium', 'low', 'natural'],
            'Long layered' => ['long', 'medium', 'natural'],
        ];
        foreach ($defaults as $name => [$length, $maintenance, $vibe]) {
            DB::table('haircut_styles')->whereNull('salon_id')->where('name->en', $name)
                ->update(['traits' => json_encode(['length' => $length, 'maintenance' => $maintenance, 'vibe' => $vibe])]);
        }
    }

    public function down(): void
    {
        Schema::table('haircut_styles', fn (Blueprint $table) => $table->dropColumn('traits'));
        foreach (['ai_recommendations', 'ai_saved_styles', 'ai_generations', 'ai_studio_sessions'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
