<?php

namespace Cachet\Plugins;

use Cachet\Plugin\Capability;
use Cachet\Plugin\Definitions;
use Closure;

final class PluginViews
{
    /** @var array<string, array<string, list<Closure>>> */
    public array $hooks = [];

    public function __construct(PluginManager $manager)
    {
        foreach ($manager->active(Capability::StatusPage) as $id => $plugin) {
            $extensions = rescue(fn () => Definitions::statusPage([$plugin])[$id], []);
            foreach ($extensions as $extension) {
                // Share the callback so overlapping scopes render the view only once.
                $render = static fn (): string => rescue(fn () => view($extension->view)->render(), '');
                foreach ($extension->scopes ?: [''] as $scope) {
                    $this->hooks[$extension->hook->value][$scope][] = $render;
                }
            }
        }
    }
}
