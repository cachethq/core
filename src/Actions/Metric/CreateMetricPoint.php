<?php

namespace Cachet\Actions\Metric;

use Cachet\Data\Requests\Metric\CreateMetricPointRequestData;
use Cachet\Models\Metric;
use Cachet\Models\MetricPoint;

class CreateMetricPoint
{
    /**
     * Handle the action.
     */
    public function handle(Metric $metric, ?CreateMetricPointRequestData $data = null): MetricPoint
    {
        return $metric->getConnection()->transaction(function () use ($metric, $data): MetricPoint {
            // SQLite ignores FOR UPDATE. Reserve the writer lock before reading, without changing any rows.
            if ($metric->getConnection()->getDriverName() === 'sqlite') {
                $metric->newQuery()->whereRaw('1 = 0')->toBase()->increment('threshold', 0);
            }

            // Serialize writers even when there is no point to lock yet.
            $metric = $metric->newQuery()->lockForUpdate()->findOrFail($metric->getKey());
            $lastPoint = $metric->metricPoints()->latest()->latest('id')->first();
            $value = round((float) ($data->value ?? $metric->default_value), 3);
            $timestamp = $data->timestamp ?? now();

            // Start a new point when the previous readings have no recorded total.
            if ($lastPoint?->sum_value !== null && $lastPoint->withinThreshold($metric->threshold, $timestamp)) {
                $lastPoint->sum_value = round($lastPoint->sum_value + $value, 3);
                $lastPoint->counter++;
                $lastPoint->save();

                return $lastPoint;
            }

            return $metric->metricPoints()->create([
                'value' => $value,
                'sum_value' => $value,
                'counter' => 1,
                'created_at' => $timestamp,
            ]);
        }, attempts: 3);
    }
}
