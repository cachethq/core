<?php

namespace Cachet\View\Components\Dashboard;

use Cachet\Plugin\UI\Form as Definition;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use InvalidArgumentException;

final class Form extends Component
{
    /**
     * @param  array<string, string|bool|null>  $values
     * @param  array<string, list<array{value: string, label: string}>>  $options
     */
    public function __construct(
        public readonly Definition $definition,
        public readonly array $values = [],
        public readonly array $options = [],
        public readonly ?string $record = null,
    ) {}

    public function render(): View
    {
        $page = request()->attributes->get('cachet.plugin.page');
        $actions = request()->attributes->get('cachet.plugin.actions');
        if (($page->forms[$this->definition->id] ?? null) != $this->definition) {
            throw new InvalidArgumentException('Unknown plugin form.');
        }

        return view('cachet::components.dashboard.form', [
            'action' => $actions[$this->definition->action],
            'restore' => ! $this->definition->transient && old('form') === $this->definition->id && old('record') === $this->record,
        ]);
    }
}
