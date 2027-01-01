@if (session('plugin-auth-error'))
    <x-filament::badge color="danger" role="alert">
        {{ __('cachet::plugin-auth.failed') }}
    </x-filament::badge>
@endif

@foreach ($methods as $plugin => $connections)
    @foreach ($connections as $method)
        <form method="POST" action="{{ $panel->route('auth.plugins.start', [$plugin, $method->id]) }}">
            @csrf
            @if ($method->interaction === \Cachet\Plugin\Auth\Interaction::Credentials)
                <x-filament::section :heading="$method->label" collapsible collapsed>
                    <label class="grid gap-2 text-sm font-medium">
                        {{ __('cachet::plugin-auth.username') }}
                        <x-filament::input.wrapper>
                            <x-filament::input name="username" autocomplete="username" required />
                        </x-filament::input.wrapper>
                    </label>
                    <label class="mt-4 grid gap-2 text-sm font-medium">
                        {{ __('filament-panels::auth/pages/login.form.password.label') }}
                        <x-filament::input.wrapper>
                            <x-filament::input type="password" name="password" autocomplete="current-password" required />
                        </x-filament::input.wrapper>
                    </label>
                    <x-slot name="footer">
                        <x-filament::button type="submit" class="w-full">
                            {{ __('cachet::plugin-auth.sign_in', ['method' => $method->label]) }}
                        </x-filament::button>
                    </x-slot>
                </x-filament::section>
            @else
                <x-filament::button type="submit" color="gray" class="w-full">
                    {{ __('cachet::plugin-auth.sign_in', ['method' => $method->label]) }}
                </x-filament::button>
            @endif
        </form>
    @endforeach
@endforeach
