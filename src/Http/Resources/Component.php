<?php

namespace Cachet\Http\Resources;

use Cachet\Http\Resources\Concerns\SerializesDateTime;
use Cachet\Models\Component as ComponentModel;
use Illuminate\Http\Request;
use TiMacDonald\JsonApi\JsonApiResource;

/** @mixin ComponentModel */
class Component extends JsonApiResource
{
    use SerializesDateTime;

    public function toAttributes(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'link' => $this->link,
            'order' => $this->order,
            'status' => [
                'human' => $this->status->getLabel(),
                'value' => $this->status->value,
            ],
            'latest_status' => [
                'human' => $this->latest_status->getLabel(),
                'value' => $this->latest_status->value,
            ],
            'enabled' => $this->enabled,
            'meta' => $this->when(
                $this->resource->relationLoaded('meta'),
                fn () => $this->meta->pluck('value', 'key'),
            ),
            'created' => $this->dateTime($this->created_at),
            'updated' => $this->dateTime($this->updated_at),
            'pivot' => $this->when($this->pivot?->component_status !== null, function () {
                return [
                    'component_status' => [
                        'human' => $this->pivot->component_status?->getLabel(),
                        'value' => $this->pivot->component_status?->value,
                    ],
                ];
            }),
        ];
    }

    public function toRelationships(Request $request): array
    {
        return [
            'group' => fn () => ComponentGroup::make($this->group),
            'incidents' => fn () => Incident::collection($this->incidents),
            'tags' => fn () => Tag::collection($this->tags),
        ];
    }
}
