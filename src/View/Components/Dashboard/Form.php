<?php

namespace Cachet\View\Components\Dashboard;

use Cachet\Plugin\UI\Form as Definition;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use InvalidArgumentException;

final class Form extends Component
{
    /**
     * @param  array<string, string|int|float|bool|null>  $values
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

        // Normalize static option maps without replacing dynamic choices, even empty lists.
        $options = $this->options;
        foreach ($this->definition->options as $name => $choices) {
            if (array_key_exists($name, $options)) {
                continue;
            }

            $options[$name] = [];
            foreach ($choices as $value => $label) {
                $options[$name][] = ['value' => (string) $value, 'label' => $label];
            }
        }

        return view('cachet::components.dashboard.form', [
            'action' => $actions[$this->definition->action],
            'restore' => ! $this->definition->transient && old('form') === $this->definition->id && old('record') === $this->record,
            'fieldValues' => $this->values + $this->definition->defaults,
            'fieldOptions' => $options,
        ]);
    }
}
