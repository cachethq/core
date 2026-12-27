<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $fresh = $this->migrator->exists('app.initialize_combined_layout');
        $this->migrator->add('app.active_incidents_only', $fresh);

        if ($fresh) {
            $this->migrator->update('app.display_system_status', fn () => true);
            $this->migrator->delete('app.initialize_combined_layout');
        }
    }

    public function down(): void
    {
        $this->migrator->delete('app.active_incidents_only');
    }
};
