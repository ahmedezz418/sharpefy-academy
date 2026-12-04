<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bundle_memberships', fn (Blueprint $t) => $t->dateTime('ends_at')->nullable()->change());
        Schema::create('membership_inventory', function (Blueprint $t) {
            $t->string('plan_key', 20)->primary();
        });
        DB::table('membership_inventory')->insert(['plan_key' => 'pass_a_vie']);
        // Repair memberships sold before one-time duration was implemented.
        DB::table('bundle_memberships')->where('plan_key', 'pass_a_vie')->update(['ends_at' => null]);
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_inventory');
        // Preserve lifetime entitlements instead of converting them to expiring access.
    }
};
