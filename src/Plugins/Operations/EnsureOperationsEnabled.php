<?php

declare(strict_types=1);

namespace Cachet\Plugins\Operations;

use Cachet\Plugin\Capability;
use Cachet\Plugin\PluginState;
use Cachet\Plugin\PluginStateUnavailable;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class EnsureOperationsEnabled
{
    public function __construct(private PluginState $state) {}

    public function handle(Request $request, Closure $next, string $id): Response
    {
        try {
            abort_if($this->state->activationId($id, Capability::Operations) === null, 404);
        } catch (PluginStateUnavailable $error) {
            report($error);
            abort(503);
        }

        return $next($request);
    }
}
