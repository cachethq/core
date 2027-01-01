<?php

namespace Cachet\View\Components\Dashboard;

use Cachet\Plugin\UI\Table as Definition;
use Cachet\Plugin\UI\Tone;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use InvalidArgumentException;

final class Table extends Component
{
    /**
     * @param  list<array<string, string|bool|list<string>|array{label: string, tone: Tone}>>  $rows
     * @param  array<string, array<string, string>>  $confirmations
     */
    public function __construct(
        public readonly Definition $definition,
        public readonly array $rows = [],
        public readonly array $confirmations = [],
    ) {}

    public function render(): View
    {
        $page = request()->attributes->get('cachet.plugin.page');
        if (($page->tables[$this->definition->id] ?? null) != $this->definition) {
            throw new InvalidArgumentException('Unknown plugin table.');
        }

        $seen = [];
        foreach ($this->rows as $row) {
            $id = $row['id'] ?? null;
            if (! is_string($id) || blank($id) || isset($seen[$id])) {
                throw new InvalidArgumentException('Plugin rows require unique string IDs.');
            }

            $seen[$id] = true;
        }

        return view('cachet::components.dashboard.table', [
            'actions' => request()->attributes->get('cachet.plugin.actions'),
            'reorder' => $this->definition->reorderAction !== null && count($this->rows) > 1,
        ]);
    }
}
