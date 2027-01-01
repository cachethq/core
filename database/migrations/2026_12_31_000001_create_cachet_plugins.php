<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cachet_plugins', function (Blueprint $table): void {
            $table->string('plugin')->primary();
            $table->uuid('activation')->nullable();
            $table->char('registration', 64)->nullable();
            $table->boolean('managed')->default(false);
            $table->boolean('authentication')->default(false);
        });

        Schema::create('cachet_plugin_events', function (Blueprint $table): void {
            $table->id();
            $table->string('plugin');
            $table->string('actor');
            $table->boolean('enabled');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cachet_plugin_events');
        Schema::dropIfExists('cachet_plugins');
    }
};
