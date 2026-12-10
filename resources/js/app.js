// Self-hosted fonts (no third-party font requests at runtime). Fontsource CSS uses
// unicode-range, so Kannada/Malayalam files download only when those scripts appear.
import '@fontsource/inter/400.css'
import '@fontsource/inter/500.css'
import '@fontsource/inter/600.css'
import '@fontsource/noto-sans-kannada/400.css'
import '@fontsource/noto-sans-kannada/600.css'
import '@fontsource/noto-sans-malayalam/400.css'
import '@fontsource/noto-sans-malayalam/600.css'

import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm'
import { registerChart } from './chart'

// --- Per-browser conveniences (never required for the page to work) ----------
const storage = {
    get(key, fallback = null) {
        try {
            const value = window.localStorage.getItem(key)
            return value === null ? fallback : JSON.parse(value)
        } catch {
            return fallback
        }
    },
    set(key, value) {
        try {
            window.localStorage.setItem(key, JSON.stringify(value))
        } catch {
            // Private mode / blocked storage: ignore.
        }
    },
}

// --- App shell: sidebar collapse (desktop) and drawer (mobile) ---------------
Alpine.data('appShell', () => ({
    collapsed: storage.get('masjid.sidebar.collapsed', false),
    drawerOpen: false,

    toggleCollapsed() {
        this.collapsed = !this.collapsed
        storage.set('masjid.sidebar.collapsed', this.collapsed)
    },
    openDrawer() {
        this.drawerOpen = true
    },
    closeDrawer() {
        this.drawerOpen = false
    },
}))

// The mobile drawer must never be left open (or half-open) in the page snapshot Livewire
// keeps for the Back button: close it, and hide it outright, before leaving a page and
// again whenever a page is shown (navigation, Back, or the browser's page cache).
const resetDrawer = () => {
    const shell = document.querySelector('[x-data="appShell"]')
    if (!shell) return
    try {
        Alpine.$data(shell).drawerOpen = false
    } catch {
        // Alpine not ready yet: the initial state is closed anyway.
    }
    shell.querySelectorAll('[role="dialog"]').forEach((el) => (el.style.display = 'none'))
}
document.addEventListener('livewire:navigate', resetDrawer)
document.addEventListener('livewire:navigating', resetDrawer)
document.addEventListener('livewire:navigated', resetDrawer)
window.addEventListener('pageshow', resetDrawer)

// --- Unsaved-changes guard ----------------------------------------------------
// Forms mark themselves dirty with x-data="dirtyForm" (on input); language
// switching and navigation warn before discarding typed data.
Alpine.store('unsaved', { dirty: false })

Alpine.data('dirtyForm', () => ({
    init() {
        this.$el.addEventListener('input', () => (Alpine.store('unsaved').dirty = true))
        this.$el.addEventListener('submit', () => (Alpine.store('unsaved').dirty = false))
    },
}))

window.addEventListener('beforeunload', (event) => {
    if (Alpine.store('unsaved').dirty) {
        event.preventDefault()
        event.returnValue = ''
    }
})

document.addEventListener('livewire:navigated', () => (Alpine.store('unsaved').dirty = false))

// --- Toasts --------------------------------------------------------------------
// Livewire: $this->dispatch('toast', type: 'success', message: '…')
// Redirects: session()->flash('toast', ['type' => 'success', 'message' => '…'])
Alpine.data('toastStack', (initial = []) => ({
    toasts: [],
    nextId: 1,

    init() {
        initial.forEach((t) => this.push(t))
    },
    push(detail) {
        const payload = Array.isArray(detail) ? detail[0] : detail
        if (!payload || !payload.message) return
        const id = this.nextId++
        this.toasts.push({ id, type: payload.type || 'success', message: payload.message })
        setTimeout(() => this.dismiss(id), payload.type === 'danger' ? 8000 : 4500)
    },
    dismiss(id) {
        this.toasts = this.toasts.filter((t) => t.id !== id)
    },
}))

// --- Copy-to-clipboard helper (temporary passwords) ----------------------------
Alpine.data('copyable', (text) => ({
    copied: false,
    async copy() {
        try {
            await navigator.clipboard.writeText(text)
            this.copied = true
            setTimeout(() => (this.copied = false), 2000)
        } catch {
            this.copied = false
        }
    },
}))

// --- Record picker (households, residents…) ---------------------------------------
// The component exposes a #[Json] method that returns [{id, label, sub}] for a search term.
Alpine.data('lookup', ({ method, model, label = '', extra = null }) => ({
    term: '',
    label,
    results: [],
    open: false,
    loading: false,
    active: -1,
    async search() {
        if (this.term.trim().length < 2) {
            this.results = []
            this.open = false
            return
        }
        this.loading = true
        try {
            this.results = (await this.$wire[method](this.term, extra)) ?? []
        } finally {
            this.loading = false
        }
        this.active = this.results.length ? 0 : -1
        this.open = true
    },
    pick(result) {
        this.$wire.set(model, result.id)
        this.label = result.label
        this.term = ''
        this.results = []
        this.open = false
    },
    clear() {
        this.$wire.set(model, null)
        this.label = ''
    },
    move(step) {
        if (!this.results.length) return
        this.active = (this.active + step + this.results.length) % this.results.length
    },
    choose() {
        if (this.active >= 0 && this.results[this.active]) this.pick(this.results[this.active])
    },
}))

registerChart(Alpine)

Livewire.start()
