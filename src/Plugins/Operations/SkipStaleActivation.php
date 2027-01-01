<?php

declare(strict_types=1);

namespace Cachet\Plugins\Operations;

use Cachet\Plugin\Capability;
use Cachet\Plugin\PluginState;

final readonly class SkipStaleActivation
{
    public function __construct(private string $id, private string $activationId) {}

    public function handle(object $job, callable $next): mixed
    {
        // A normal short circuit lets Laravel delete stale work without retrying.
        if (app(PluginState::class)->activationId($this->id, Capability::Operations) !== $this->activationId) {
            return false;
        }

        return $next($job);
    }
}
