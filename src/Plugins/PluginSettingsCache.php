<?php

namespace Cachet\Plugins;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Request or job scoped. Never use a cached row to decide activation or authorize a write. */
final class PluginSettingsCache
{
    private array $rows = [];

    private array $secrets = [];

    public function remember(string $id, ?object $row): void
    {
        if ($row && $row->plugin !== $id) {
            throw new PluginException('invalid');
        }
        if (($this->rows[$id]->secrets ?? null) !== ($row->secrets ?? null)) {
            unset($this->secrets[$id]);
        }
        $this->rows[$id] = $row;
    }

    public function forget(string $id): void
    {
        unset($this->rows[$id], $this->secrets[$id]);
    }

    private function row(string $id): ?object
    {
        if (! array_key_exists($id, $this->rows)) {
            $this->remember($id, DB::table('plugins')->useWritePdo()->where('plugin', $id)->first());
        }

        return $this->rows[$id];
    }

    public function revision(string $id): int
    {
        return (int) ($this->row($id)->config_revision ?? 0);
    }

    public function read(string $id, bool $includeSecrets): array
    {
        $row = $this->row($id);
        try {
            $config = json_decode($row->config ?? '{}', true, flags: JSON_THROW_ON_ERROR);
            if (! $includeSecrets || ! isset($row->secrets)) {
                return [$config, []];
            }

            return [$config, $this->secrets[$id] ??= json_decode(Crypt::decryptString($row->secrets), true, flags: JSON_THROW_ON_ERROR)];
        } catch (Throwable) {
            throw new PluginException('unavailable');
        }
    }
}
