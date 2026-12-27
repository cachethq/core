import Alpine from 'alpinejs'

import Anchor from '@alpinejs/anchor'
import Collapse from '@alpinejs/collapse'
import Focus from '@alpinejs/focus'
import Ui from '@alpinejs/ui'
import './tooltips'

Alpine.plugin(Anchor)
Alpine.plugin(Collapse)
Alpine.plugin(Focus)
Alpine.plugin(Ui)

Alpine.data('statusHistory', (filtered) => ({
    filtered,
    loading: false,
    request: null,
    search: '',
    resultCount: '',

    init() {
        this.resultCount = this.$el.querySelector('[data-result-count]').textContent.trim()
    },

    get hasMatches() {
        return Array.from(this.$refs.form.querySelectorAll('input[type=checkbox]')).some(input => this.matches(input.dataset.name))
    },

    matches(name) {
        return name.toLocaleLowerCase().includes(this.search.trim().toLocaleLowerCase())
    },

    closeFilters() {
        this.$refs.filters.open = false
        this.$refs.filter.focus()
    },

    clear() {
        for (const input of this.$refs.form.elements) {
            if (input.type === 'checkbox') {
                input.checked = false
            }
        }

        this.search = ''
        this.$refs.filter.focus()
        this.filter()
    },

    async filter() {
        const form = this.$refs.form
        const params = new URLSearchParams(new FormData(form))
        const url = new URL(form.action)
        url.search = params

        // Rapid changes should only render the latest selection.
        this.request?.abort()
        const request = new AbortController()
        this.request = request
        this.loading = true

        try {
            const response = await fetch(url, { headers: { 'X-Cachet-History': '1' }, signal: request.signal })
            if (!response.ok || response.redirected) {
                throw new Error('Could not load status history')
            }

            const results = await response.text()
            if (!request.signal.aborted) {
                this.$refs.results.innerHTML = results
                this.filtered = params.size > 0
                this.$refs.selection.replaceChildren(...Array.from(form.querySelectorAll('input:checked'), input => {
                    const chip = document.createElement('span')
                    chip.className = 'rounded-md bg-zinc-900/5 px-2 py-1 wrap-anywhere dark:bg-white/10'
                    chip.textContent = input.dataset.name
                    return chip
                }))
                this.resultCount = this.$refs.results.querySelector('[data-result-count]').textContent.trim()
                this.$refs.announcement.textContent = this.resultCount
                window.history.replaceState(window.history.state, '', url)
            }
        } catch (error) {
            if (!request.signal.aborted) {
                window.location.assign(url)
            }
        } finally {
            if (!request.signal.aborted) {
                this.loading = false
            }
        }
    },
}))

const prefersDark = window.matchMedia('(prefers-color-scheme: dark)')

Alpine.store('theme', {
    mode: 'auto',
    forced: false,

    init() {
        this.forced = ['light', 'dark'].includes(document.documentElement.dataset.themeMode)

        if (this.forced) {
            return
        }

        let stored = null
        try {
            stored = localStorage.getItem('cachet.theme')
        } catch {}
        this.mode = ['light', 'dark', 'auto'].includes(stored) ? stored : 'auto'

        prefersDark.addEventListener('change', () => {
            if (this.mode === 'auto') {
                this.apply()
            }
        })

        this.apply()
    },

    get isDark() {
        return this.mode === 'dark' || (this.mode === 'auto' && prefersDark.matches)
    },

    select(mode) {
        if (this.forced) {
            return
        }

        this.mode = mode
        try {
            localStorage.setItem('cachet.theme', mode)
        } catch {}
        this.apply()
    },

    apply() {
        document.documentElement.classList.toggle('dark', this.isDark)
        document.documentElement.classList.toggle('light', !this.isDark)
        window.dispatchEvent(new CustomEvent('theme-changed', { detail: { dark: this.isDark } }))
    },
})

window.Alpine = Alpine

async function startAlpine() {
    if (document.querySelector('[data-cachet-metric]')) {
        await import('./metrics.js')
    }

    Alpine.start()
}

document.addEventListener('DOMContentLoaded', startAlpine, { once: true })
