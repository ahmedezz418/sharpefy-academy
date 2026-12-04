<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::table('cohorts',fn(Blueprint $t)=>$t->boolean('junior_only')->default(false)); }
    public function down(): void { Schema::table('cohorts',fn(Blueprint $t)=>$t->dropColumn('junior_only')); }
};
