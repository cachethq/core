<?php

use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Run after legacy settings are imported but before the initial defaults are inserted.
        if (DB::table('settings')->doesntExist()) {
            $this->migrator->add('app.initialize_combined_layout', true);
        }
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('app.initialize_combined_layout');
    }
};
