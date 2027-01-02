<?php

namespace Cachet\Commands;

use Cachet\Plugins\PluginManager;
use Illuminate\Console\Command;

final class ListPluginsCommand extends Command
{
    protected $signature = 'cachet:plugins';

    public function handle(PluginManager $manager): void
    {
        $rows = [];
        foreach ($manager->listing() as $id => $plugin) {
            $rows[] = [
                $id,
                __('cachet::plugins.'.($plugin['enabled'] ? 'enabled' : 'disabled')).($plugin['managed'] ? ' ('.__('cachet::plugins.managed').')' : ''),
                implode(', ', array_map(fn (string $name): string => __('cachet::plugins.capabilities.'.$name), $plugin['capabilities'])),
                $plugin['blocker'] ? __('cachet::plugins.'.$plugin['blocker']) : '',
            ];
        }
        if (! $rows) {
            $this->info(__('cachet::plugins.empty'));

            return;
        }

        $this->table([__('cachet::plugins.plugin'), __('cachet::plugins.status'), __('cachet::plugins.allowed'), __('cachet::plugins.blocker')], $rows);
    }
}
