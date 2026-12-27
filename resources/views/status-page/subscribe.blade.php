<x-cachet::cachet :title="__('cachet::subscriber.status_page.subscribe.title')" page="subscribe">
    <x-cachet::header />

    <main data-component="subscribe" data-slot="main" class="container mx-auto flex max-w-md flex-col px-4 py-10 sm:px-6">
        {{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_SUBSCRIBE_BEFORE) }}

        @php
            $state = match (session('cachet_subscriber_status')) {
                'subscribed' => 'subscribed',
                'unsubscribed' => 'unsubscribed',
                'verified' => 'verified',
                default => 'form',
            };
        @endphp

        <div data-slot="content" class="status-card flex flex-col gap-4 p-4 sm:p-5">
            <div data-slot="state" data-state="{{ $state }}" class="flex flex-col gap-1.5">
                <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100">
                    {{ __('cachet::subscriber.status_page.subscribe.'.($state === 'form' ? 'heading' : $state.'_heading')) }}
                </h1>
                <p class="text-sm leading-relaxed text-zinc-600 dark:text-zinc-300">
                    {{ __('cachet::subscriber.status_page.subscribe.'.($state === 'form' ? 'description' : $state.'_body')) }}
                </p>
            </div>

            @if ($state === 'form')
                <form data-slot="form" method="POST" action="{{ route('cachet.subscribers.store') }}" class="flex flex-col gap-4">
                    @csrf

                    <div class="flex flex-col gap-1.5">
                        <label for="subscriber-email" class="text-sm font-medium text-zinc-900 dark:text-zinc-100">
                            {{ __('cachet::subscriber.status_page.email_label') }}
                        </label>
                        <input
                            id="subscriber-email"
                            type="email"
                            name="email"
                            autocomplete="email"
                            required
                            aria-describedby="@error('email') subscriber-email-error @enderror subscriber-email-help"
                            @error('email') aria-invalid="true" @enderror
                            value="{{ old('email') }}"
                            placeholder="{{ __('cachet::subscriber.status_page.email_placeholder') }}"
                            class="min-h-10 w-full rounded-md border border-zinc-300 bg-transparent px-3 py-2 text-base text-zinc-900 placeholder:text-zinc-500 focus:border-accent focus:ring-accent dark:border-zinc-600 dark:text-zinc-100 dark:placeholder:text-zinc-400"
                        />
                        @error('email')
                            <p id="subscriber-email-error" class="text-sm text-red-700 dark:text-red-400">{{ $message }}</p>
                        @enderror
                        <p id="subscriber-email-help" class="text-xs leading-relaxed text-zinc-600 dark:text-zinc-400">
                            {{ __('cachet::subscriber.status_page.subscribe.consent') }}
                        </p>
                    </div>

                    <button type="submit" class="inline-flex min-h-10 cursor-pointer items-center justify-center self-start rounded-md bg-accent px-3 py-1.5 text-sm font-semibold text-accent-foreground ring-accent/30 transition-shadow hover:ring-3">
                        {{ __('cachet::subscriber.status_page.subscribe_button') }}
                    </button>
                </form>
            @endif
        </div>

        <a data-slot="navigation" href="{{ route('cachet.status-page') }}" class="status-page-link mt-4 self-center">
            <x-heroicon-m-arrow-left class="size-4" aria-hidden="true" />
            {{ __('cachet::subscriber.status_page.subscribe.back') }}
        </a>

        {{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_SUBSCRIBE_AFTER) }}
    </main>

    <x-cachet::footer />
</x-cachet::cachet>
