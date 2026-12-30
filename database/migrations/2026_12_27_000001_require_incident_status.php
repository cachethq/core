<?php

use Cachet\Enums\IncidentStatusEnum;
use Cachet\Models\Incident;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Recover legacy states without overwriting explicit decisions or touching timestamps.
        $latest = DB::table('updates')->select('status')
            ->where('updateable_type', Relation::getMorphAlias(Incident::class))
            ->whereColumn('updateable_id', 'incidents.id')
            ->whereNotNull('status')
            ->latest()->orderByDesc('id')->limit(1);

        DB::table('incidents')->whereNull('status')->update(['status' => $latest]);
        DB::table('incidents')->whereNull('status')->update(['status' => IncidentStatusEnum::unknown->value]);

        Schema::table('incidents', function (Blueprint $table): void {
            $table->unsignedInteger('status')->change();
        });
    }

    public function down(): void
    {
        // Keep recovered statuses on rollback.
        Schema::table('incidents', function (Blueprint $table): void {
            $table->unsignedInteger('status')->nullable()->change();
        });
    }
};
