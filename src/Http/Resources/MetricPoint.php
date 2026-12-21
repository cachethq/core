<?php

namespace Cachet\Http\Resources;

use Cachet\Http\Resources\Concerns\SerializesDateTime;
use Illuminate\Http\Request;
use TiMacDonald\JsonApi\JsonApiResource;

/** @mixin \Cachet\Models\MetricPoint */
class MetricPoint extends JsonApiResource
{
    use SerializesDateTime;

    public function toAttributes(Request $request): array
    {
        return [
            'id' => $this->id,
            'metric_id' => $this->metric_id,
            'calculated_value' => $this->calculated_value,
            'value' => $this->value,
            'counter' => $this->counter,
            'created' => $this->dateTime($this->created_at),
            'updated' => $this->dateTime($this->updated_at),
        ];
    }

    public function toRelationships(Request $request): array
    {
        return [
            'metric' => fn () => Metric::make($this->metric),
        ];
    }
}
