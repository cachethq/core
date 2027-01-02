@use('Cachet\Plugin\UI\Tone')

<div {{ $attributes->class(['fi-ta-ctn overflow-x-auto']) }} x-data="{
    move(index) {
        const form = this.$refs.order
        const inputs = form.querySelectorAll('[data-row]')
        inputs[index].before(inputs[index + 1])
        form.requestSubmit()
    },
}">
    @if ($reorder)
        <form x-ref="order" method="POST" action="{{ $actions[$definition->reorderAction] }}">
            @csrf
            @foreach ($rows as $row)
                <input type="hidden" name="values[order][]" value="{{ $row['id'] }}" data-row />
            @endforeach
        </form>
    @endif

    <table class="w-full divide-y divide-gray-200 text-start text-sm dark:divide-white/10">
        <thead class="bg-gray-50 dark:bg-white/5">
            <tr>
                @foreach ($definition->columns as $column)
                    <th scope="col" class="px-4 py-3 text-start font-semibold">{{ __($column->label) }}</th>
                @endforeach

                @if ($definition->editForm || $reorder)
                    <th scope="col" class="px-4 py-3 text-end font-semibold">{{ __('cachet::plugin-controls.actions') }}</th>
                @endif
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 dark:divide-white/10">
            @forelse ($rows as $row)
                <tr class="fi-ta-row">
                    @foreach ($definition->columns as $column)
                        @php
                            $value = $row[$column->name];
                        @endphp

                        <td class="px-4 py-3">
                            @if ($column->type === 'tags')
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($value as $tag)
                                        <x-filament::badge color="gray">{{ $tag }}</x-filament::badge>
                                    @endforeach
                                </div>
                            @elseif ($column->type === 'badge')
                                <x-filament::badge :color="$value['tone'] === Tone::Neutral ? 'gray' : $value['tone']->value">{{ $value['label'] }}</x-filament::badge>
                            @elseif ($column->type === 'toggle')
                                @php
                                    $prompt = __($column->confirm);
                                    $detail = $confirmations[$row['id']][$column->name] ?? '';
                                @endphp

                                <form method="POST" action="{{ $actions[$column->action] }}" data-prompt="{{ $prompt . ($detail !== '' ? "\n\n" . $detail : '') }}">
                                    @csrf
                                    <input type="hidden" name="record" value="{{ $row['id'] }}" />
                                    <input type="hidden" name="values[{{ $column->name }}]" value="{{ $value ? '0' : '1' }}" />
                                    <x-filament::button type="button" size="sm" :color="$value ? 'success' : 'gray'" role="switch" :aria-checked="$value ? 'true' : 'false'" :aria-label="__($column->label)" x-on:click="window.confirm($el.form.dataset.prompt) && $el.form.requestSubmit()">
                                        {{ __('cachet::plugin-controls.' . ($value ? 'on' : 'off')) }}
                                    </x-filament::button>
                                </form>
                            @else
                                {{ $value }}
                            @endif
                        </td>
                    @endforeach

                    @if ($definition->editForm || $reorder)
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-2">
                                @if ($definition->editForm)
                                    <x-filament::link :href="request()->fullUrlWithQuery(['form' => $definition->editForm, 'record' => $row['id']])">
                                        {{ __('cachet::plugin-controls.edit') }}
                                    </x-filament::link>
                                @endif

                                @if ($reorder)
                                    <x-filament::icon-button icon="heroicon-m-arrow-up" color="gray" :label="__('cachet::plugin-controls.up')" :disabled="$loop->first" x-on:click="move({{ $loop->index - 1 }})" />
                                    <x-filament::icon-button icon="heroicon-m-arrow-down" color="gray" :label="__('cachet::plugin-controls.down')" :disabled="$loop->last" x-on:click="move({{ $loop->index }})" />
                                @endif
                            </div>
                        </td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($definition->columns) + (int) (bool) $definition->editForm }}" class="px-4 py-6 text-center text-gray-600 dark:text-gray-400">{{ __('cachet::plugin-controls.empty') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
