<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The single-column index created by the 2017 migration.
     */
    private const INDEX = 'incident_components_incident_id_index';

    /**
     * Run the migrations.
     *
     * The composite unique on `(incident_id, component_id)` added by the
     * pivot constraints migration makes the single-column index on
     * `incident_id` redundant: both MySQL and PostgreSQL can answer a
     * query filtering on `incident_id` alone from the left prefix of the
     * composite. Drop it so it is no longer maintained on every write.
     * Installs created after the 2017 migration was corrected never had
     * this index, so the drop is guarded.
     */
    public function up(): void
    {
        if ($this->indexExists()) {
            $index = self::INDEX;

            Schema::table('incident_components', function (Blueprint $table) use ($index) {
                $table->dropIndex($index);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! $this->indexExists()) {
            Schema::table('incident_components', function (Blueprint $table) {
                $table->index('incident_id');
            });
        }
    }

    /**
     * Whether the redundant single-column index currently exists.
     */
    private function indexExists(): bool
    {
        return collect(Schema::getIndexes('incident_components'))
            ->contains('name', self::INDEX);
    }
};
