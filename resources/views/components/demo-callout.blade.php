@use('Cachet\Database\Seeders\DatabaseSeeder')

<aside data-component="demo-callout" aria-labelledby="demo-title" class="rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm text-slate-900 sm:p-6 dark:border-blue-400/25 dark:bg-blue-400/10 dark:text-slate-50">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 id="demo-title" class="flex items-center gap-2 text-base font-semibold tracking-tight sm:text-lg">
            <x-cachet::logomark class="size-5" aria-hidden="true" />
            {{ __('cachet::cachet.demo.title') }}
        </h2>
        <a href="https://github.com/sponsors/cachethq" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-xs font-medium text-blue-700 hover:underline sm:text-sm dark:text-blue-300">
            <x-heroicon-o-heart class="size-4" aria-hidden="true" />
            {{ __('cachet::cachet.demo.sponsor') }}
        </a>
    </div>
    <p class="mt-2 text-pretty text-slate-600 dark:text-slate-300">{{ __('cachet::cachet.demo.description') }}</p>
    <p class="mt-2 mb-4 font-medium">{{ __('cachet::cachet.demo.reset') }}</p>
    <div class="flex flex-col gap-2 md:flex-row md:gap-3">
        @foreach (['email' => DatabaseSeeder::DEMO_EMAIL, 'password' => DatabaseSeeder::DEMO_PASSWORD] as $field => $value)
            @php($label = __('cachet::cachet.demo.'.$field))
            <div x-data="demoCredential" class="relative md:flex-1">
                <button type="button" @click="copy" aria-label="{{ __('cachet::cachet.demo.copy', ['field' => $label]) }}" aria-describedby="demo-{{ $field }}"
                    class="flex min-h-11 w-full items-center gap-2 rounded-md border border-blue-200 bg-white px-3 hover:border-blue-500 dark:border-blue-400/25 dark:bg-slate-900 dark:hover:border-blue-300">
                    <span class="text-slate-600 dark:text-slate-300">{{ $label }}</span>
                    <code x-ref="value" id="demo-{{ $field }}" class="select-all font-medium">{{ $value }}</code>
                    <x-heroicon-o-square-2-stack x-show="!copied" class="ms-auto size-4 text-slate-600 dark:text-slate-300" aria-hidden="true" />
                    <x-heroicon-o-check x-cloak x-show="copied" class="ms-auto size-4 text-green-700 dark:text-green-400" aria-hidden="true" />
                </button>
                <span role="status" class="text-xs" :class="{ 'sr-only': !manual }">
                    <span x-cloak x-show="copied">{{ __('cachet::cachet.demo.copied') }}</span>
                    <span x-cloak x-show="manual">{{ __('cachet::cachet.demo.manual_copy') }}</span>
                </span>
            </div>
        @endforeach
        <a href="{{ \Cachet\Cachet::dashboardPath() }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center justify-center gap-2 self-stretch rounded-md bg-blue-700 px-4 font-semibold text-white hover:bg-blue-800 md:self-start dark:bg-blue-300 dark:text-slate-950 dark:hover:bg-blue-200">
            {{ __('cachet::cachet.demo.dashboard') }}
            <x-heroicon-o-arrow-right class="size-4 rtl:rotate-180" aria-hidden="true" />
        </a>
    </div>
</aside>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('demoCredential', () => ({
            copied: false,
            manual: false,
            timer: null,

            async copy() {
                const value = this.$refs.value
                try {
                    await navigator.clipboard.writeText(value.textContent)
                    this.manual = false
                    this.copied = true
                    clearTimeout(this.timer)
                    this.timer = setTimeout(() => {
                        this.copied = false
                    }, 1500)
                } catch {
                    // Clipboard access can be blocked on embedded or non-HTTPS demos.
                    this.copied = false
                    window.getSelection().selectAllChildren(value)
                    this.manual = true
                }
            },
        }))
    })
</script>
