<?php

namespace Cachet\Http\Resources;

use Cachet\Http\Resources\Concerns\SerializesDateTime;
use Cachet\Models\Incident as IncidentModel;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use TiMacDonald\JsonApi\JsonApiResource;

/**
 * @mixin \Cachet\Models\Update
 */
class Update extends JsonApiResource
{
    use SerializesDateTime;

    public function toAttributes(Request $request): array
    {
        return [
            'id' => $this->id,
            'updateable_id' => $this->updateable_id,
            'updateable_type' => $this->updateable_type,
            'message' => $this->message,
            'status' => $this->when($this->updateable_type === Relation::getMorphAlias(IncidentModel::class), [
                'human' => $this->status?->getLabel(),
                'value' => $this->status?->value,
            ]),
            'created' => $this->dateTime($this->created_at),
            'updated' => $this->dateTime($this->updated_at),
        ];
    }

    public function toRelationships(Request $request): array
    {
        return [
            'incident' => fn () => Incident::make($this->updateable),
            'schedule' => fn () => Schedule::make($this->updateable),
        ];
    }
}
