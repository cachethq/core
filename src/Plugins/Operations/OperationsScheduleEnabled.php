<?php

declare(strict_types=1);

namespace Cachet\Plugins\Operations;

use Cachet\Plugin\Capability;
use Cachet\Plugin\PluginState;

/** Resolve live state when Laravel evaluates the schedule, not at registration. */
final readonly class OperationsScheduleEnabled
{
    public function __construct(private string $id) {}

    public function __invoke(PluginState $state): bool
    {
        return config('cachet.register_schedules', true)
            && $state->isEnabled($this->id, Capability::Operations);
    }
}
