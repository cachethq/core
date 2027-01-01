<?php

namespace Cachet\Commands;

use Cachet\Plugins\PluginException;
use Cachet\Plugins\PluginManager;
use Illuminate\Console\Command;

final class DisablePluginCommand extends Command
{
    protected $signature = 'cachet:plugin:disable {id}';

    public function handle(PluginManager $manager): int
    {
        try {
            $manager->disable($this->argument('id'), 'cli');
        } catch (PluginException $error) {
            $this->error(__('cachet::plugins.'.$error->getMessage()));

            return self::FAILURE;
        }

        $this->info(__('cachet::plugins.disabled'));

        return self::SUCCESS;
    }
}
