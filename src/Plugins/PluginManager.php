<?php

namespace Cachet\Plugins;

use Cachet\Plugin\AuthenticationPlugin;
use Cachet\Plugin\Capability;
use Cachet\Plugin\DashboardPlugin;
use Cachet\Plugin\Definitions;
use Cachet\Plugin\PluginState;
use Cachet\Plugin\PluginStateUnavailable;
use Cachet\Plugin\StatusPagePlugin;
use Closure;
use Filament\Auth\MultiFactor\MultiFactorChallenge;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

final class PluginManager implements PluginState
{
    public function __construct(private readonly PluginRegistry $registry) {}

    public function isEnabled(string $id, Capability $capability): bool
    {
        try {
            return $this->activationId($id, $capability) !== null;
        } catch (PluginStateUnavailable $error) {
            report($error);

            return false;
        }
    }

    public function activationId(string $id, Capability $capability): ?string
    {
        try {
            $config = $this->registry->all()[$id] ?? [];

            $row = isset($config[$capability->value]) ? $this->activation($id, $config) : null;
            if (! $row) {
                return null;
            }

            // An override can disappear between deployments without changing registration.
            if ($row->managed) {
                $settings = $this->validate($id, $config);
            } else {
                $settings = $this->registry->config($id);
                $settings?->ensureReady();
            }

            if ($capability !== Capability::Authentication) {
                return $row->activation;
            }

            // Include effective defaults and host secrets, independent of field order.
            $values = (config('cachet.plugin_overrides', [])[$id] ?? []) + ($settings?->all() ?? []);
            ksort($values);

            return hash_hmac('sha256', json_encode([$row->activation, $row->config_revision, $values], JSON_THROW_ON_ERROR), config('app.key'));
        } catch (Throwable $error) {
            throw new PluginStateUnavailable(previous: $error);
        }
    }

    /** @return array<string, DashboardPlugin|AuthenticationPlugin|StatusPagePlugin> */
    public function active(Capability $capability): array
    {
        $plugins = [];
        foreach ($this->registry->all() as $id => $config) {
            if ($capability === Capability::Operations || ! isset($config[$capability->value]) || ! $this->isEnabled($id, $capability)) {
                continue;
            }

            try {
                $plugins[$id] = $this->resolve($id, $capability, $config[$capability->value]);
            } catch (Throwable $error) {
                report($error);
            }
        }

        return $plugins;
    }

    /** @return array<string, array{enabled: bool, managed: bool, configurable: bool, capabilities: list<string>, blocker: ?string}> */
    public function listing(): array
    {
        $plugins = [];
        foreach ($this->registry->all() as $id => $config) {
            $managed = $this->registry->generation($id) !== null;
            $config = is_array($config) ? $config : [];
            $capabilities = array_values(array_intersect(array_column(Capability::cases(), 'value'), array_keys($config)));
            $enabled = false;
            $configurable = false;
            $blocker = null;
            try {
                // A broken definition must not prevent disabling an optional plugin.
                $enabled = $this->activation($id, $config) !== null;
                $configurable = $this->registry->config($id) !== null;
                $this->validate($id, $config);
            } catch (PluginException $error) {
                $blocker = $error->getMessage();
            } catch (Throwable $error) {
                report($error);
                $blocker = 'unavailable';
            }

            $enabled = $enabled && (! $managed || $blocker === null);
            $plugins[$id] = compact('enabled', 'managed', 'configurable', 'capabilities', 'blocker');
        }

        return $plugins;
    }

    public function enable(string $id, string $actor): void
    {
        $this->write(fn () => $this->transition($id, $actor, true));
    }

    public function disable(string $id, string $actor): void
    {
        $this->write(fn () => $this->transition($id, $actor, false));
    }

    /** Reconcile the whole deployment atomically, including removed packages. */
    public function sync(): void
    {
        $this->write(function (): void {
            $ids = DB::table('plugins')->whereNotNull('activation')->pluck('plugin')->all();
            foreach (array_keys($this->registry->all()) as $id) {
                if ($this->registry->generation($id) !== null) {
                    $ids[] = $id;
                }
            }
            sort($ids);
            foreach (array_unique($ids) as $id) {
                $this->transition($id, 'sync', null);
            }
        });
    }

    private function write(Closure $change): void
    {
        try {
            DB::transaction($change, 3);
        } catch (PluginException $error) {
            throw $error;
        } catch (Throwable $error) {
            report($error);
            throw new PluginException('unavailable');
        }
    }

    /** A null request reconciles ownership without approving optional capabilities. */
    private function transition(string $id, string $actor, ?bool $enable): void
    {
        $managed = $this->registry->generation($id) !== null;
        if ($managed && $enable !== null) {
            throw new PluginException('managed');
        }
        $config = $this->registry->all()[$id] ?? null;
        if ($config === null && $enable !== null) {
            throw new PluginException('unknown');
        }
        $config ??= [];
        if (! preg_match('/\A[a-zA-Z][a-zA-Z0-9_-]{0,254}\z/', $id) || ! is_array($config)) {
            throw new PluginException('invalid');
        }

        // Serialize the first activation too, even when no state row exists yet.
        DB::table('plugins')->insertOrIgnore(['plugin' => $id]);
        $query = DB::table('plugins')->where('plugin', $id);
        $row = $query->lockForUpdate()->first();
        if ($row->plugin !== $id) {
            throw new PluginException('invalid');
        }
        if ($enable !== null && $row->managed) {
            throw new PluginException('managed');
        }

        $fingerprint = $enable === false ? null : $this->fingerprint($id, $config);
        if ($enable === null && ! $managed && $row->registration === $fingerprint) {
            return;
        }
        $enable ??= $managed;
        if ($enable) {
            app(PluginSettingsCache::class)->remember($id, $row);
            $this->validate($id, $config);
        }

        $registration = $enable ? $fingerprint : null;
        if ($row->registration === $registration) {
            return;
        }
        if ($row->authentication && ! app(PluginRecovery::class)->available()) {
            throw new PluginException('recovery');
        }

        $query->update([
            'activation' => $enable ? (string) Str::uuid() : null,
            'registration' => $registration,
            'managed' => $managed,
            'authentication' => $enable && isset($config['authentication']),
        ]);
        $this->record($id, $actor, $enable);
    }

    private function activation(string $id, array $config): ?object
    {
        // A stale worker must never write its own view of configuration back to shared storage.
        $row = DB::table('plugins')->useWritePdo()->where('plugin', $id)->first();
        app(PluginSettingsCache::class)->remember($id, $row);
        if ($row?->activation === null || $row->registration !== $this->fingerprint($id, $config)) {
            return null;
        }

        return $row;
    }

    private function record(string $id, string $actor, bool $enabled): void
    {
        DB::table('plugin_events')->insert([
            'plugin' => $id, 'actor' => $actor, 'enabled' => $enabled, 'created_at' => now(),
        ]);
        app()->forgetInstance(PluginViews::class);
    }

    private function fingerprint(string $id, array $config): string
    {
        unset($config['settings']);
        ksort($config);

        return hash('sha256', json_encode([$this->registry->generation($id), $config], JSON_THROW_ON_ERROR));
    }

    private function validate(string $id, array $config): ?PluginConfiguration
    {
        $settings = $this->registry->config($id);
        $settings?->ensureReady();
        unset($config['settings']);

        try {
            if (array_key_exists('check', $config)) {
                if (! is_string($config['check']) || app($config['check'])() !== true) {
                    throw new PluginException('invalid');
                }
                unset($config['check']);
            }
            if (! $config || ! preg_match('/\A[a-zA-Z][a-zA-Z0-9_-]{0,254}\z/', $id)) {
                throw new PluginException('invalid');
            }
            foreach ($config as $key => $value) {
                $capability = Capability::from($key);
                if ($capability === Capability::Operations && $value === true) {
                    continue;
                }
                $this->resolve($id, $capability, $value);
            }

            return $settings;
        } catch (Throwable $error) {
            report($error);
            throw new PluginException('invalid');
        }
    }

    private function resolve(string $id, Capability $capability, mixed $class): DashboardPlugin|AuthenticationPlugin|StatusPagePlugin
    {
        // Early Filament 5 releases only support MFA inside the built-in login flow.
        if ($capability === Capability::Authentication && ! class_exists(MultiFactorChallenge::class)) {
            throw new PluginException('invalid');
        }

        if (! is_string($class) || ! class_exists($class)) {
            throw new PluginException('invalid');
        }
        $plugin = app($class);
        $definitions = match ($capability) {
            Capability::Dashboard => Definitions::dashboard([$plugin]),
            Capability::StatusPage => Definitions::statusPage([$plugin]),
            Capability::Authentication => Definitions::authentication([$plugin]),
            Capability::Operations => throw new PluginException('invalid'),
        };
        if (! isset($definitions[$id])) {
            throw new PluginException('invalid');
        }
        if ($capability === Capability::Dashboard) {
            Definitions::homeWidgets([$plugin]);
        }

        return $plugin;
    }
}
