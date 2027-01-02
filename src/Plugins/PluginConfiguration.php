<?php

namespace Cachet\Plugins;

use Cachet\Plugin\PluginConfig;
use Cachet\Plugin\UI\Field;
use Cachet\Plugin\UI\Form;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use SensitiveParameter;

final readonly class PluginConfiguration implements PluginConfig
{
    /** @var array<string, Field> */
    private array $fields;

    public function __construct(private string $id, public Form $form)
    {
        $this->fields = array_column($form->fields, null, 'name');
    }

    public function isLocked(string $key): bool
    {
        return array_key_exists($key, config('cachet.plugin_overrides', [])[$this->id] ?? []);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->values(($this->fields[$key]->type ?? null) === 'secret')[$key] ?? $default;
    }

    public function all(): array
    {
        return $this->values(false);
    }

    /** Distinguish an explicit choice from an identical inherited default. */
    public function isStored(string $key): bool
    {
        [$config] = app(PluginSettingsCache::class)->read($this->id, false);

        return isset($config[$key]);
    }

    public function set(string $key, #[SensitiveParameter] mixed $value): void
    {
        $this->save([$key => $value], 'plugin:'.$this->id);
    }

    public function forget(string $key): void
    {
        $this->set($key, null);
    }

    public function ensureReady(): void
    {
        $this->validate($this->values(true), true);
    }

    /** A deployment can change the form or its locked values without writing the row. */
    public function revision(): string
    {
        $revision = app(PluginSettingsCache::class)->revision($this->id);
        $overrides = config('cachet.plugin_overrides', [])[$this->id] ?? [];
        ksort($overrides);

        return hash_hmac('sha256', serialize([$this->id, $revision, $this->form, $overrides]), config('app.key'));
    }

    private function values(bool $includeSecrets): array
    {
        [$config, $secrets] = app(PluginSettingsCache::class)->read($this->id, $includeSecrets);

        return $this->effective($config, $secrets, $includeSecrets);
    }

    /** Read only the declared storage type, even if a later version reuses a field name. */
    private function effective(array $config, #[SensitiveParameter] array $secrets, bool $includeSecrets): array
    {
        $overrides = config('cachet.plugin_overrides', [])[$this->id] ?? [];
        $values = [];
        foreach ($this->fields as $key => $field) {
            $secret = $field->type === 'secret';
            if ($secret && ! $includeSecrets) {
                continue;
            }
            $source = $secret ? $secrets : $config;
            $value = array_key_exists($key, $overrides) ? $overrides[$key] : ($source[$key] ?? $this->form->defaults[$key] ?? null);
            if ($value !== null) {
                $values[$key] = $value;
            }
        }

        return $values;
    }

    /** Apply a patch under the same row lock as activation. Null restores the plugin default. */
    public function save(#[SensitiveParameter] array $changes, string $actor, ?string $expectedRevision = null): void
    {
        DB::transaction(function () use ($changes, $actor, $expectedRevision): void {
            DB::table('plugins')->insertOrIgnore(['plugin' => $this->id]);
            $query = DB::table('plugins')->where('plugin', $this->id);
            $row = $query->lockForUpdate()->firstOrFail();
            $cache = app(PluginSettingsCache::class);
            $cache->remember($this->id, $row);
            if ($expectedRevision !== null && $expectedRevision !== $this->revision()) {
                throw new PluginException('settings_conflict');
            }
            [$config, $secrets] = $cache->read($this->id, true);
            $changed = [];
            foreach ($changes as $key => $value) {
                if (! isset($this->fields[$key]) || $this->isLocked($key)) {
                    throw new PluginException('invalid');
                }
                $secret = $this->fields[$key]->type === 'secret';
                $current = $secret ? ($secrets[$key] ?? null) : ($config[$key] ?? null);
                // JSON reads whole-number floats back as integers.
                if ($this->fields[$key]->type === 'number' && is_float($value)
                    && $value >= PHP_INT_MIN && $value < PHP_INT_MAX && floor($value) === $value) {
                    $value = (int) $value;
                }
                if ($current === $value) {
                    continue;
                }
                $changed[] = $key;
                unset($config[$key], $secrets[$key]);
                if ($value === null) {
                    continue;
                }
                if ($secret) {
                    $secrets[$key] = $value;
                } else {
                    $config[$key] = $value;
                }
            }
            $this->validate($this->effective($config, $secrets, true), $row->activation !== null);
            if (! $changed) {
                return;
            }
            if ($row->authentication && ! app(PluginRecovery::class)->available()) {
                throw new PluginException('settings_recovery');
            }

            $query->update([
                'config_revision' => $row->config_revision + 1,
                'config' => $config ? json_encode($config, JSON_THROW_ON_ERROR) : null,
                'secrets' => $secrets ? Crypt::encryptString(json_encode($secrets, JSON_THROW_ON_ERROR)) : null,
            ]);
            DB::table('plugin_events')->insert([
                'plugin' => $this->id, 'actor' => $actor, 'changed_keys' => json_encode($changed, JSON_THROW_ON_ERROR), 'created_at' => now(),
            ]);
            $cache->forget($this->id);
        }, 3);
    }

    private function validate(#[SensitiveParameter] array $values, bool $requireComplete): void
    {
        foreach ($this->fields as $key => $field) {
            $value = $values[$key] ?? null;
            if ($field->required && ($requireComplete || $value !== null) && blank($value)) {
                throw new PluginException('missing_settings');
            }
            if ($value === null) {
                continue;
            }
            if (! $field->accepts($value) || ($field->type === 'select' && ! isset($this->form->options[$key][$value]))) {
                throw new PluginException('invalid');
            }
        }
    }
}
