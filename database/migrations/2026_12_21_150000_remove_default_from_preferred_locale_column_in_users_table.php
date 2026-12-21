<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * A new user has no preferred locale: the app falls back to the browser
     * language and the instance locale, which is what the "System default"
     * option in the user form already suggests. The 'en' default prevented
     * that fallback.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('preferred_locale')->nullable()->default(null)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('preferred_locale')->nullable()->default('en')->change();
        });
    }
};
