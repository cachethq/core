import Alpine from 'alpinejs'

// Share ownership so switching rows also dismisses a pinned or pending tooltip.
let owner = null
let timer
let closedAt = -Infinity

function dismiss() {
    clearTimeout(timer)
    if (owner && owner.shown !== null) {
        closedAt = performance.now()
        owner.shown = null
    }
    owner = null
}

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') dismiss()
}, true)

document.addEventListener('pointerdown', (event) => {
    if (owner && !owner.container.contains(event.target)) dismiss()
}, true)

function statusTooltip() {
    return {
        shown: null,
        pinned: false,

        init() {
            // Individual days have their own Alpine roots inside the chart.
            this.container = this.$el
        },

        show(value = true, hover = false) {
            dismiss()
            owner = this
            this.pinned = !hover
            if (hover && performance.now() - closedAt > 300) {
                timer = setTimeout(() => { this.shown = value }, 300)
            } else {
                this.shown = value
            }
        },

        hide() {
            if (owner?.container === this.container) dismiss()
        },

        leave() {
            if (!this.pinned) this.hide()
        },

        destroy() {
            this.hide()
        },

        trigger: {
            '@pointerenter'(event) {
                if (event.pointerType === 'mouse') this.show(true, true)
            },
            '@pointerleave'() { this.leave() },
            '@focusin'() { this.show() },
            '@focusout'() { this.hide() },
            '@click'() { this.show() },
        },
    }
}

Alpine.data('statusTooltip', statusTooltip)

Alpine.data('uptimeDays', (last) => ({
    ...statusTooltip(),
    current: last,

    select(index) {
        this.current = index
        this.show(index)
    },

    firstDay() {
        return Array.from(this.$root.children).findIndex(day => day.offsetWidth > 0)
    },

    resize() {
        this.hide()
        if (!this.$root.children[this.current].offsetWidth) this.current = last
    },

    startScrub(event) {
        if (event.button !== 0 || !event.isPrimary) return
        this.$root.setPointerCapture(event.pointerId)
        this.scrub(event)
    },

    scrub(event) {
        if (!this.$root.hasPointerCapture(event.pointerId)) return

        const first = this.firstDay()
        const { left, width } = this.$root.getBoundingClientRect()
        const index = first + Math.floor(((event.clientX - left) / width) * (last - first + 1))
        this.select(Math.min(last, Math.max(first, index)))
    },

    navigate(event) {
        const first = this.firstDay()
        const target = { ArrowLeft: this.current - 1, ArrowRight: this.current + 1, Home: first, End: last }[event.key]
        if (target === undefined) return

        event.preventDefault()
        this.select(Math.min(last, Math.max(first, target)))
        this.$root.children[this.current].querySelector('button').focus()
    },
}))
