<?php

namespace Cachet\Http\Controllers;

use Cachet\Plugin\Dashboard;
use Cachet\Plugin\Page;
use Cachet\Plugin\Resource;
use Cachet\Plugins\PluginDashboard;
use Filament\Facades\Filament;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class PluginDashboardController
{
    public function __construct(private readonly PluginDashboard $dashboard) {}

    public function show(Request $request, string $plugin, string $page): View
    {
        $entry = $this->dashboard->resolve($plugin, $page);
        $page = $entry instanceof Page ? $entry : $entry->page;
        $actions = [];
        foreach (array_keys($page->actions) as $action) {
            $actions[$action] = Filament::getCurrentOrDefaultPanel()->route('plugins.action', [$plugin, $page->id, $action]);
        }

        $request->attributes->set('cachet.plugin.page', $page);
        $request->attributes->set('cachet.plugin.actions', $actions);

        return view('cachet::filament.plugins.page', [
            'page' => $page,
            'actions' => $actions,
            'dashboard' => $entry instanceof Dashboard ? $entry : null,
            'resource' => $entry instanceof Resource ? $entry : null,
        ]);
    }

    public function action(Request $request, string $plugin, string $page, string $action): mixed
    {
        $entry = $this->dashboard->resolve($plugin, $page);
        $page = $entry instanceof Page ? $entry : $entry->page;
        $handler = $page->actions[$action] ?? abort(404);

        // Privacy follows the registered action, never an untrusted form ID.
        $transient = $page->isTransientAction($action);
        if ($transient) {
            $request->headers->set('Accept', 'application/json');
            if (! $request->isJson()) {
                return response()->json(['message' => __('cachet::plugin-dashboard.json_required')], 415);
            }
        }

        $form = $request->input('form');
        if (($transient || $request->has('form')) && (! is_string($form) || ! $page->formForAction($action, $form))) {
            $message = __('cachet::plugin-dashboard.invalid_form');

            return response()->json(['message' => $message, 'errors' => ['form' => [$message]]], 422);
        }

        try {
            return app($handler)($request);
        } catch (ValidationException $exception) {
            if (! $transient) {
                throw $exception;
            }

            // Middleware may have cached HTML content negotiation before dispatch.
            return response()->json(['message' => $exception->getMessage(), 'errors' => $exception->errors()], 422);
        }
    }
}
