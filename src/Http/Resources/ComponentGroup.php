<?php

namespace Cachet\Http\Resources;

use Cachet\Http\Resources\Concerns\SerializesDateTime;
use Illuminate\Http\Request;
use TiMacDonald\JsonApi\JsonApiResource;

/** @mixin \Cachet\Models\ComponentGroup */
class ComponentGroup extends JsonApiResource
{
    use SerializesDateTime;

    public function toAttributes(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'order' => $this->order,
            'order_column' => $this->order_column,
            'order_direction' => $this->order_direction,
            'collapsed' => $this->collapsed,
            'visible' => $this->visible,
            'meta' => $this->when(
                $this->resource->relationLoaded('meta'),
                fn () => $this->meta->pluck('value', 'key'),
            ),
            'created' => $this->dateTime($this->created_at),
            'updated' => $this->dateTime($this->updated_at),
        ];
    }

    public function toRelationships(Request $request): array
    {
        return [
            'components' => fn () => Component::collection($this->components),
        ];
    }
}
