<x-filament::page>
    @forelse ($plugins as $id => $plugin)
        <x-filament::section wire:key="plugin-{{ $id }}" :heading="(string) $id" compact>
            <x-slot name="afterHeader">
                <x-filament::badge :color="$plugin['enabled'] ? 'success' : 'gray'">
                    {{ __($plugin['enabled'] ? 'cachet::plugins.enabled' : 'cachet::plugins.disabled') }}
                </x-filament::badge>
            </x-slot>

            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="grid gap-2 text-sm">
                    <p class="font-medium">{{ __('cachet::plugins.allowed') }}</p>
                    <div class="flex flex-wrap gap-2">
                        @forelse ($plugin['capabilities'] as $capability)
                            <x-filament::badge color="gray">
                                {{ __('cachet::plugins.capabilities.' . $capability) }}
                            </x-filament::badge>
                        @empty
                            —
                        @endforelse
                    </div>
                    @if ($plugin['blocker'])
                        <p class="text-amber-700 dark:text-amber-400">
                            {{ __('cachet::plugins.' . $plugin['blocker']) }}
                        </p>
                    @endif

                    @if (isset($this->settingsErrors[$id]))
                        <p role="alert" class="text-amber-700 dark:text-amber-400">
                            {{ __('cachet::plugins.' . $this->settingsErrors[$id]) }}
                        </p>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($plugin['configurable'])
                        {{ ($this->configureAction)(['id' => (string) $id]) }}
                    @endif

                    @if ($plugin['managed'])
                        <x-filament::badge color="gray">
                            {{ __('cachet::plugins.managed') }}
                        </x-filament::badge>
                    @elseif ($plugin['enabled'])
                        {{ ($this->disableAction)(['id' => (string) $id]) }}
                    @elseif (! $plugin['blocker'])
                        {{ ($this->enableAction)(['id' => (string) $id]) }}
                    @endif
                </div>
            </div>
        </x-filament::section>
    @empty
        <x-filament::section icon="heroicon-o-puzzle-piece" :heading="__('cachet::plugins.empty')" />
    @endforelse
</x-filament::page>
