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
