<?php

use Cachet\Enums\IncidentStatusEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incidents', function (Blueprint $table): void {
            $table->timestamp('status_changed_at')->nullable();
        });

        // Freeze the previous estimate only for reports already in the 90-day chart.
        $start = now()->subDays(89)->startOfDay();
        DB::table('incidents')->where('status', IncidentStatusEnum::fixed->value)
            ->where(fn ($query) => $query->where('occurred_at', '>=', $start)->orWhere('created_at', '>=', $start))
            ->update(['status_changed_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('incidents', function (Blueprint $table): void {
            $table->dropColumn('status_changed_at');
        });
    }
};
