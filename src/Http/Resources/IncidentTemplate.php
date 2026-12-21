<?php

namespace Cachet\Http\Resources;

use Cachet\Http\Resources\Concerns\SerializesDateTime;
use Illuminate\Http\Request;
use TiMacDonald\JsonApi\JsonApiResource;

/** @mixin \Cachet\Models\IncidentTemplate */
class IncidentTemplate extends JsonApiResource
{
    use SerializesDateTime;

    public function toAttributes(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'template' => $this->template,
            'engine' => $this->engine,
            'created' => $this->dateTime($this->created_at),
            'updated' => $this->dateTime($this->updated_at),
        ];
    }
}
