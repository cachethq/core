<?php

namespace Cachet\Plugins;

use Cachet\Plugin\Definitions;
use Cachet\Plugin\HasSettings;
use Illuminate\Foundation\PackageManifest;
use Illuminate\Support\Arr;
use InvalidArgumentException;
use Throwable;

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

    public function config(string $id): ?PluginConfiguration
    {
        $entry = $this->all()[$id] ?? null;
        if (! is_array($entry) || strlen($id) > 255) {
            throw new PluginException('invalid');
        }

        // Multiple capabilities can share one settings definition.
        $classes = [];
        foreach (['dashboard', 'authentication', 'status_page', 'settings'] as $key) {
            $class = $entry[$key] ?? null;
            if (is_string($class) && is_subclass_of($class, HasSettings::class)) {
                $classes[$class] = $class;
            } elseif ($key === 'settings' && array_key_exists($key, $entry)) {
                throw new PluginException('invalid');
            }
        }
        if (! $classes) {
            return null;
        }

        try {
            $plugin = app(Arr::sole($classes));
            if ($plugin->id() !== $id) {
                throw new PluginException('invalid');
            }

            return new PluginConfiguration($id, Definitions::settings($plugin));
        } catch (Throwable $error) {
            throw new PluginException('invalid', previous: $error);
        }
    }

    public function all(): array
    {
        // Replace the entire declaration, never grant additional capabilities by merging it.
        return $this->required + config('cachet.plugins', []) + $this->discovered;
    }
}
