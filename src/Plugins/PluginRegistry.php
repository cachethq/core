<?php

namespace Cachet\Plugins;

use Illuminate\Foundation\PackageManifest;
use InvalidArgumentException;

/** Host registrations take precedence over configuration and optional Composer declarations. */
final class PluginRegistry
{
    private array $required = [];

    private array $generations = [];

    private array $discovered = [];

    public function __construct(PackageManifest $manifest)
    {
        // Use a list so Laravel's manifest cannot overwrite a duplicate ID during its flatMap.
        foreach ($manifest->config('cachet-plugins') as $entry) {
            if (! is_array($entry) || ! is_string($entry['id'] ?? null)) {
                continue;
            }
            $id = $entry['id'];
            unset($entry['id']);
            $this->discovered[$id] = isset($this->discovered[$id]) ? [] : $entry;
        }
    }

    /** Change the generation when reintroducing a previously removed host capability. */
    public function always(string $id, array $capabilities, string $generation): void
    {
        if (isset($this->required[$id]) || blank($generation)) {
            throw new InvalidArgumentException('Expected a unique host plugin and a nonblank generation.');
        }

        $this->required[$id] = $capabilities;
        $this->generations[$id] = $generation;
    }

    public function generation(string $id): ?string
    {
        return $this->generations[$id] ?? null;
    }

    public function all(): array
    {
        // Replace the entire declaration, never grant additional capabilities by merging it.
        return $this->required + config('cachet.plugins', []) + $this->discovered;
    }
}
