<?php

namespace Cachet\Http\Resources;

use Cachet\Http\Resources\Concerns\SerializesDateTime;
use Illuminate\Http\Request;
use TiMacDonald\JsonApi\JsonApiResource;

/** @mixin \Cachet\Models\Metric */
class Metric extends JsonApiResource
{
    use SerializesDateTime;

    public function toAttributes(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'suffix' => $this->suffix,
            'description' => $this->description,
            'default_value' => $this->default_value,
            'calc_type' => $this->calc_type,
            'display_chart' => $this->display_chart,
            'places' => $this->places,
            'default_view' => $this->default_view,
            'threshold' => $this->threshold,
            'order' => $this->order,
            'visible' => $this->visible,
            'created' => $this->dateTime($this->created_at),
            'updated' => $this->dateTime($this->updated_at),
        ];
    }

    public function toRelationships(Request $request): array
    {
        return [
            'points' => fn () => MetricPoint::collection($this->metricPoints),
            'tags' => fn () => Tag::collection($this->tags),
        ];
    }
}
