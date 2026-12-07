import { afterEach, beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { loadComponent, mountBar } from './helpers.js'

let progressBarComponent

beforeAll(async () => {
    progressBarComponent = await loadComponent()
})

beforeEach(() => {
    document.body.innerHTML = ''
})

afterEach(() => {
    vi.restoreAllMocks()
})

const mount = (overrides) => mountBar(progressBarComponent, overrides)

/** Replaces the raw progressbar.js animate() so no real tween runs, and returns the spy. */
const spyOnAnimate = (component) => vi.spyOn(component.instance(), 'animate').mockImplementation(() => {})

describe('animate delay', () => {
    it('passes a per-call delay to progressbar.js', () => {
        const { component } = mount({ duration: 100 })
        const animate = spyOnAnimate(component)

        component.animate(50, { delay: 250 })

        expect(animate).toHaveBeenCalledWith(0.5, expect.objectContaining({ duration: 100, delay: 250 }), expect.any(Function))
    })

    it('uses the configured delay when the call gives none', () => {
        const { component } = mount({ duration: 100, delay: 300 })
        const animate = spyOnAnimate(component)

        component.animate(50)

        expect(animate).toHaveBeenCalledWith(0.5, expect.objectContaining({ delay: 300 }), expect.any(Function))
    })

    it('lets a call turn the configured delay off with 0', () => {
        const { component } = mount({ duration: 100, delay: 300 })
        const animate = spyOnAnimate(component)

        component.animate(50, { delay: 0 })

        expect(animate).toHaveBeenCalledWith(0.5, expect.objectContaining({ delay: 0 }), expect.any(Function))
    })

    it('takes the delay from a Livewire or dispatch action', () => {
        const { component } = mount({ duration: 100 })
        const animate = spyOnAnimate(component)

        component.runAction({ action: 'animate', value: 20, delay: 150 })

        expect(animate).toHaveBeenCalledWith(0.2, expect.objectContaining({ delay: 150 }), expect.any(Function))
    })

    it('applies the delay to the shortcut on FilamentProgressbar too', async () => {
        const { component } = mount({ id: 'delayed', duration: 100 })
        const animate = spyOnAnimate(component)

        await window.FilamentProgressbar.animate('delayed', 40, { delay: 90 })

        expect(animate).toHaveBeenCalledWith(0.4, expect.objectContaining({ delay: 90 }), expect.any(Function))
    })
})

/** The `step` progressbar.js calls on every frame, as the library holds it. */
const frameStep = (component) => component.instance()._progressPath._opts.step

describe('step event and tweened values', () => {
    it('sends every frame to step listeners with the whole state', () => {
        const { component } = mount({ duration: 100 })
        const listener = vi.fn()

        component.on('step', listener)
        frameStep(component)({ offset: 10, width: 5 }, component.instance())

        expect(listener).toHaveBeenCalledWith(expect.objectContaining({ id: 'bar', state: { offset: 10, width: 5 } }), component)
    })

    it('does nothing and costs nothing without listeners', () => {
        const { component } = mount({ duration: 100 })

        expect(() => frameStep(component)({ offset: 10 }, component.instance())).not.toThrow()
    })

    it('stays out of the DOM: step is not dispatched as an event', () => {
        const { component, el } = mount({ duration: 100 })
        const domListener = vi.fn()

        el.addEventListener('filament-progressbar:step', domListener)
        component.on('step', () => {})
        frameStep(component)({ offset: 10 }, component.instance())

        expect(domListener).not.toHaveBeenCalled()
    })

    it('applies a tweened width and colour to the stroke', () => {
        const { component } = mount({ duration: 100 })

        frameStep(component)({ offset: 10, width: 6, color: 'rgb(1,2,3)' }, component.instance())

        expect(component.instance().path.getAttribute('stroke-width')).toBe('6')
        expect(component.instance().path.getAttribute('stroke')).toBe('rgb(1,2,3)')
    })

    it('hands from and to to progressbar.js, next to the gradient colours', () => {
        const { component } = mount({
            colors: { from: '#000000', to: '#ffffff' },
            rawOptions: { from: { width: 2 }, to: { width: 9 } },
        })
        const options = component.instance()._progressPath._opts

        expect(options.from.width).toBe(2)
        expect(options.to.width).toBe(9)
        expect(options.from.color).toBeDefined()
        expect(options.to.color).toBeDefined()
    })

    it('runs a step function set in a configure hook after the built-in one', () => {
        const custom = vi.fn()
        const remove = window.FilamentProgressbar.configure((options) => {
            options.step = custom
        })
        const { component } = mount({ duration: 100 })
        const shape = component.instance()

        frameStep(component)({ offset: 10, width: 8 }, shape)
        remove()

        expect(custom).toHaveBeenCalledWith({ offset: 10, width: 8 }, shape, undefined)
        expect(shape.path.getAttribute('stroke-width')).toBe('8')
    })
})

describe('custom easing', () => {
    const removers = []

    afterEach(() => {
        removers.splice(0).forEach((remove) => remove())
    })

    const easingPassedTo = (animate) => animate.mock.calls[0][1].easing

    it('turns a registered name into its function when the bar animates', () => {
        const snap = (t) => t * t
        removers.push(window.FilamentProgressbar.easing('snap', snap))

        const { component } = mount({ duration: 100, easing: 'snap' })
        const animate = spyOnAnimate(component)

        component.animate(50)

        expect(easingPassedTo(animate)).toBe(snap)
    })

    it('resolves a name given to a single animate() call', () => {
        const snap = (t) => t * t
        removers.push(window.FilamentProgressbar.easing('snap', snap))

        const { component } = mount({ duration: 100 })
        const animate = spyOnAnimate(component)

        component.animate(50, { easing: 'snap' })

        expect(easingPassedTo(animate)).toBe(snap)
    })

    it('sees a name registered after the bar was built', () => {
        const { component } = mount({ duration: 100, easing: 'late' })
        const animate = spyOnAnimate(component)
        const late = (t) => t
        removers.push(window.FilamentProgressbar.easing('late', late))

        component.animate(50)

        expect(easingPassedTo(animate)).toBe(late)
    })

    it('leaves built-in names, cubic beziers and functions alone', () => {
        const { component } = mount({ duration: 100 })
        const animate = spyOnAnimate(component)
        const direct = (t) => t

        component.animate(10, { easing: 'bounce' })
        component.animate(20, { easing: [0.4, 0, 0.2, 1] })
        component.animate(30, { easing: direct })

        expect(animate.mock.calls.map((call) => call[1].easing)).toEqual(['bounce', [0.4, 0, 0.2, 1], direct])
    })

    it('forgets a name once removed', () => {
        const remove = window.FilamentProgressbar.easing('gone', (t) => t)
        const { component } = mount({ duration: 100, easing: 'gone' })
        const animate = spyOnAnimate(component)

        remove()
        component.animate(50)

        expect(easingPassedTo(animate)).toBe('gone')
    })

    it('refuses a missing name or function', () => {
        expect(() => window.FilamentProgressbar.easing('', () => 1)).toThrow(TypeError)
        expect(() => window.FilamentProgressbar.easing('x', 'not a function')).toThrow(TypeError)
    })
})
