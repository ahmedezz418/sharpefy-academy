<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::table('programs',fn(Blueprint $t)=>$t->foreignId('host_request_id')->nullable()->constrained('organization_requests')->restrictOnDelete()); }
    public function down(): void { Schema::table('programs',fn(Blueprint $t)=>$t->dropConstrainedForeignId('host_request_id')); }
};
