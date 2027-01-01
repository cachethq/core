<?php

namespace Cachet\Commands;

use Cachet\Plugins\PluginException;
use Cachet\Plugins\PluginManager;
use Illuminate\Console\Command;

final class SyncPluginsCommand extends Command
{
    protected $signature = 'cachet:plugins:sync';

    public function handle(PluginManager $manager): int
    {
        try {
            $manager->sync();
        } catch (PluginException $error) {
            $this->error(__('cachet::plugins.'.$error->getMessage()));

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
