<?php

use Cachet\Actions\Metric\CreateMetricPoint;
use Cachet\Data\Requests\Metric\CreateMetricPointRequestData;
use Cachet\Enums\MetricTypeEnum;
use Cachet\Models\Metric;
use Cachet\View\Components\Metrics;
use Illuminate\Support\Facades\Cache;

it('preserves historical API and chart values when readings resume inside the threshold', function (MetricTypeEnum $type, int $expected) {
    $this->travelTo(now()->startOfMinute());
    $migration = require __DIR__.'/../../../database/migrations/2026_12_31_112943_add_sum_value_to_metric_points_table.php';
    $migration->down();

    $metric = Metric::factory()->create(['calc_type' => $type, 'threshold' => 5]);
    $point = $metric->metricPoints()->create(['value' => 10, 'counter' => 3, 'created_at' => now()->subMinute()]);
    $original = $point->refresh()->getRawOriginal();
    $url = "/status/api/metrics/{$metric->id}/points";
    $chart = function () use ($metric) {
        Cache::forget('cachet::metrics.guests');

        return app(Metrics::class)->render()->getData()['metrics']->find($metric->id)->metricPoints->pluck('y')->all();
    };

    $this->getJson($url)->assertOk()->assertJsonPath('data.0.attributes.calculated_value', 30);
    expect($chart())->toBe([10.0]);

    $migration->up();

    foreach ([0, 8] as $value) {
        app(CreateMetricPoint::class)->handle($metric, CreateMetricPointRequestData::from(['value' => $value]));
    }

    expect($point->refresh()->getRawOriginal())->toMatchArray($original)->and($point->sum_value)->toBeNull();
    $this->getJson($url.'?sort=id')->assertOk()->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.attributes.calculated_value', 30)
        ->assertJsonPath('data.1.attributes.counter', 2)
        ->assertJsonPath('data.1.attributes.calculated_value', $expected);
    expect($chart())->toBe([10.0, (float) $expected]);
})->with([
    'sum' => [MetricTypeEnum::sum, 8],
    'average' => [MetricTypeEnum::average, 4],
]);
