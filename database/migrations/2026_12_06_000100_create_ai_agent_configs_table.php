<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_agent_configs', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->string('role_type', 24)->default('pilot_pole'); // coordinator, pilot_pole, upcoming_pole, transverse
            $table->string('pole_code', 12)->nullable();
            $table->string('pole_label', 120);
            $table->string('color', 16)->default('#6C63FF');
            $table->string('catchphrase_fr', 255)->nullable();
            $table->string('catchphrase_en', 255)->nullable();
            $table->boolean('enabled')->default(false);
            $table->boolean('auto_send_simple')->default(false);
            $table->text('system_prompt');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_agent_configs');
    }
};
