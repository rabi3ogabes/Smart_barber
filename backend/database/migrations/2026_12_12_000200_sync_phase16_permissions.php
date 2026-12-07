<?php

use App\Core\Authorization\SyncRolesAndPermissions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/** Phase 16 adds `wallet.stamp` and `nearby.manage` to the role templates (idempotent). */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('permissions')) {
            app(SyncRolesAndPermissions::class)();
        }
    }

    public function down(): void {}
};
