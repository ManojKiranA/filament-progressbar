import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { loadComponent, mountBar } from './helpers.js'

let progressBarComponent

beforeAll(async () => {
    progressBarComponent = await loadComponent()
})

beforeEach(() => {
    document.body.innerHTML = ''
})

const mount = (overrides) => mountBar(progressBarComponent, overrides)

describe('destroy()', () => {
    it('removes the bar, unregisters it and says so', () => {
        const { component, container } = mount({ id: 'doomed' })

        expect(container.querySelector('svg')).not.toBeNull()
        expect(window.FilamentProgressbar.get('doomed')).toBe(component)
        expect(component.isDestroyed()).toBe(false)

        expect(component.destroy()).toBe(component)

        expect(container.querySelector('svg')).toBeNull()
        expect(window.FilamentProgressbar.get('doomed')).toBeNull()
        expect(component.isDestroyed()).toBe(true)
    })

    it('fires the destroy event once, before the teardown', () => {
        const { component, el } = mount()
        const listener = vi.fn()
        const domListener = vi.fn()

        component.on('destroy', listener)
        el.addEventListener('filament-progressbar:destroy', domListener)

        component.destroy()
        component.destroy()

        expect(listener).toHaveBeenCalledTimes(1)
        expect(listener).toHaveBeenCalledWith({ id: 'bar' }, component)
        expect(domListener).toHaveBeenCalledTimes(1)
    })

    it('is safe to call twice, which Alpine does after you', () => {
        const { component } = mount()

        component.destroy()

        expect(() => component.destroy()).not.toThrow()
    })

    it('leaves every method a harmless no-op afterwards', () => {
        const { component, container } = mount()

        component.destroy()

        expect(() => {
            component.set(50).animate(80).increment(5).reset().update({ max: 10 })
        }).not.toThrow()
        expect(container.querySelector('svg')).toBeNull()
    })

    it('does not unregister a newer bar that took the same id', () => {
        const old = mount({ id: 'same' })
        const fresh = mount({ id: 'same' })

        old.component.destroy()

        expect(window.FilamentProgressbar.get('same')).toBe(fresh.component)
    })
})
