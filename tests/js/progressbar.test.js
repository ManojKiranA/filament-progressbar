import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'

let progressBarComponent

beforeAll(async () => {
    // jsdom has no SVG geometry; progressbar.js measures paths with getTotalLength().
    window.SVGElement.prototype.getTotalLength = () => 100
    ;({ default: progressBarComponent } = await import('../../resources/js/progressbar.js'))
})

const baseConfig = (overrides = {}) => ({
    id: 'bar',
    shape: 'line',
    value: 0,
    min: 0,
    max: 100,
    from: null,
    color: '#ff0000',
    trailColor: null,
    fill: null,
    colors: null,
    strokeWidth: 4,
    trailWidth: 4,
    easing: 'linear',
    duration: 0, // no animation: every change is applied synchronously
    animateOnLoad: false,
    animateOnUpdate: true,
    animateOnVisible: false,
    svgStyle: null,
    text: {
        template: '{percent}%',
        precision: 0,
        className: 'bar-text',
        style: null,
        followColor: false,
        autoStyleContainer: true,
        alignToBottom: true,
    },
    path: null,
    ...overrides,
})

/** Mounts the component the way Alpine would: with $el, $refs and $watch. */
const mountBar = (overrides = {}) => {
    const el = document.createElement('div')
    const container = document.createElement('div')

    el.appendChild(container)
    document.body.appendChild(el)

    const component = progressBarComponent({ config: baseConfig(overrides) })

    Object.assign(component, { $el: el, $refs: { container }, $watch: () => {} })
    component.init()

    return { component, el, container }
}

beforeEach(() => {
    document.body.innerHTML = ''
})

describe('fluent API', () => {
    it('chains set, increment and reset', () => {
        const { component } = mountBar()

        expect(component.set(20).increment(30).decrement(10)).toBe(component)
        expect(component.value()).toBe(40)

        component.reset()
        expect(component.value()).toBe(0)
    })

    it('clamps increments to the range', () => {
        const { component } = mountBar()

        component.set(95).increment(50)
        expect(component.value()).toBe(100)
    })

    it('renders the text template and a literal override', () => {
        const { component, container } = mountBar()

        component.set(50)
        expect(container.textContent).toContain('50%')

        component.setText('Halfway')
        expect(container.textContent).toContain('Halfway')

        component.setText(null)
        expect(container.textContent).toContain('50%')
    })

    it('notifies change and complete listeners', () => {
        const { component } = mountBar()
        const changes = []
        const complete = vi.fn()

        component.on('change', (detail) => changes.push(detail.value)).on('complete', complete)
        component.set(30)
        expect(changes).toEqual([30])

        component.once('change', (detail) => changes.push(`once ${detail.value}`)).set(40)
        component.set(50)
        expect(changes).toEqual([30, 40, 'once 40', 50])
    })

    it('dispatches bubbling DOM events', () => {
        const { component } = mountBar()
        const seen = vi.fn()

        document.addEventListener('filament-progressbar:change', (event) => seen(event.detail.id))
        component.set(10)

        expect(seen).toHaveBeenCalledWith('bar')
    })

    it('rebuilds with new configuration on update()', () => {
        const { component, container } = mountBar()

        component.set(50).update({ max: 200 })

        expect(component.value()).toBe(50)
        expect(component.fraction()).toBe(0.25)
        expect(container.textContent).toContain('25%')
    })

    it('does not fire change on first render', () => {
        const el = document.createElement('div')
        const seen = vi.fn()

        el.addEventListener('filament-progressbar:change', seen)
        document.body.appendChild(el)

        const component = progressBarComponent({ config: baseConfig() })

        Object.assign(component, { $el: el, $refs: { container: el.appendChild(document.createElement('div')) }, $watch: () => {} })
        component.init()

        expect(seen).not.toHaveBeenCalled()
    })
})

describe('registry', () => {
    it('registers a bar and resolves whenReady', async () => {
        const waiting = window.FilamentProgressbar.whenReady('late')

        mountBar({ id: 'late' })

        expect((await waiting).id()).toBe('late')
        expect(window.FilamentProgressbar.get('late')).not.toBeNull()
    })

    it('keeps the newer bar when an older one with the same id is destroyed', () => {
        const older = mountBar({ id: 'same' })
        const newer = mountBar({ id: 'same' })

        older.component.destroy()

        // The old bar's destroy must not unregister the newer one.
        expect(window.FilamentProgressbar.get('same')).not.toBeNull()
        expect(window.FilamentProgressbar.get('same').id()).toBe('same')

        newer.component.destroy()
        expect(window.FilamentProgressbar.get('same')).toBeNull()
    })

    it('runs actions sent through dispatch()', () => {
        const { component } = mountBar({ id: 'remote' })

        window.FilamentProgressbar.dispatch({ id: 'remote', action: 'set', value: 60 })

        expect(component.value()).toBe(60)
    })
})
