<?php

namespace Cachet\Http\Resources\Concerns;

use Carbon\CarbonInterface;

trait SerializesDateTime
{
    /**
     * Serialize a date time as its human readable, string and Unix timestamp forms.
     *
     * @return array{human: string|null, string: string|null, timestamp: int|null}
     */
    protected function dateTime(?CarbonInterface $dateTime): array
    {
        return [
            'human' => $dateTime?->diffForHumans(),
            'string' => $dateTime?->toDateTimeString(),
            'timestamp' => $dateTime?->getTimestamp(),
        ];
    }
}
