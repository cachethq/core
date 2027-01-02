<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plugins', function (Blueprint $table): void {
            $table->string('plugin')->primary();
            $table->json('config')->nullable();
            $table->text('secrets')->nullable();
            $table->unsignedBigInteger('config_revision')->default(0);
            $table->uuid('activation')->nullable();
            $table->char('registration', 64)->nullable();
            $table->boolean('managed')->default(false);
            $table->boolean('authentication')->default(false);
        });

        Schema::create('plugin_events', function (Blueprint $table): void {
            $table->id();
            $table->string('plugin');
            $table->string('actor');
            $table->boolean('enabled')->nullable();
            $table->json('changed_keys')->nullable();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plugin_events');
        Schema::dropIfExists('plugins');
    }
};
