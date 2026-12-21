<?php

namespace Cachet\Http\Resources;

use Cachet\Http\Resources\Concerns\SerializesDateTime;
use Illuminate\Http\Request;
use TiMacDonald\JsonApi\JsonApiResource;

/**
 * @mixin \Cachet\Models\Incident
 */
class Incident extends JsonApiResource
{
    use SerializesDateTime;

    public function toAttributes(Request $request): array
    {
        return [
            'id' => $this->id,
            'guid' => $this->guid,
            'name' => $this->name,
            'message' => $this->message,
            'visible' => $this->visible,
            'stickied' => $this->stickied,
            'notifications' => $this->notifications,
            'meta' => $this->when(
                $this->resource->relationLoaded('meta'),
                fn () => $this->meta->pluck('value', 'key'),
            ),
            'components_count' => $this->whenCounted('components', function () {
                return $this->components_count;
            }),
            'status' => [
                'human' => $this->latestStatus?->getLabel(),
                'value' => $this->latestStatus?->value,
            ],
            'occurred' => $this->dateTime($this->occurred_at),
            'published' => $this->dateTime($this->published_at),
            'created' => $this->dateTime($this->created_at),
            'updated' => $this->dateTime($this->updated_at),
        ];
    }

    public function toRelationships(Request $request): array
    {
        return [
            'components' => fn () => Component::collection($this->components),
            'updates' => fn () => Update::collection($this->updates),
            'user' => fn () => User::make($this->user),
            'tags' => fn () => Tag::collection($this->tags),
        ];
    }
}
