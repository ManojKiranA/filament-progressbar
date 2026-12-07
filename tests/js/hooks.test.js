import { afterEach, beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { loadComponent, mountBar } from './helpers.js'

let progressBarComponent
const removers = []

beforeAll(async () => {
    progressBarComponent = await loadComponent()
})

beforeEach(() => {
    document.body.innerHTML = ''
})

afterEach(() => {
    removers.splice(0).forEach((remove) => remove())
})

const mount = (overrides) => mountBar(progressBarComponent, overrides)
const strokeWidth = (component) => component.instance().path.getAttribute('stroke-width')

describe('rawOptions (from PHP)', () => {
    it('is merged over the options handed to progressbar.js', () => {
        const { component } = mount({ rawOptions: { strokeWidth: 9 } })

        expect(strokeWidth(component)).toBe('9')
    })

    it('merges nested objects instead of replacing them', () => {
        const { container } = mount({ rawOptions: { text: { className: 'custom-text' } } })

        expect(container.querySelector('.custom-text')).not.toBeNull()
        expect(container.querySelector('.custom-text').textContent).toBe('0%')
    })

    it('ignores prototype-polluting keys', () => {
        const rawOptions = JSON.parse('{"__proto__": {"polluted": true}, "constructor": {"prototype": {"polluted": true}}}')

        expect(() => mount({ rawOptions })).not.toThrow()
        expect({}.polluted).toBeUndefined()
    })

    it('does nothing for null or an array', () => {
        expect(strokeWidth(mount({ rawOptions: null }).component)).toBe('4')
        expect(strokeWidth(mount({ rawOptions: [] }).component)).toBe('4')
    })
})

describe('FilamentProgressbar.configure()', () => {
    it('lets a callback change the options before the bar is built', () => {
        const seen = vi.fn()

        removers.push(
            window.FilamentProgressbar.configure((options, context) => {
                options.strokeWidth = 7
                seen(context.id, context.shape)
            }),
        )

        const { component } = mount()

        expect(strokeWidth(component)).toBe('7')
        expect(seen).toHaveBeenCalledWith('bar', 'line')
    })

    it('can return a new options object to replace the old one', () => {
        removers.push(window.FilamentProgressbar.configure((options) => ({ ...options, strokeWidth: 3 })))

        expect(strokeWidth(mount().component)).toBe('3')
    })

    it('only applies to the bar it was scoped to', () => {
        removers.push(window.FilamentProgressbar.configure((options) => { options.strokeWidth = 7 }, { id: 'other' }))

        expect(strokeWidth(mount({ id: 'bar' }).component)).toBe('4')
        expect(strokeWidth(mount({ id: 'other' }).component)).toBe('7')
    })

    it('stops applying once removed', () => {
        const remove = window.FilamentProgressbar.configure((options) => { options.strokeWidth = 7 })

        remove()

        expect(strokeWidth(mount().component)).toBe('4')
    })

    it('runs again when the bar is rebuilt with update()', () => {
        const callback = vi.fn()

        removers.push(window.FilamentProgressbar.configure(callback))

        const { component } = mount()

        component.update({ max: 200 })

        expect(callback).toHaveBeenCalledTimes(2)
    })
})

describe('FilamentProgressbar.mounted()', () => {
    it('hands over the bar once it is built, with the raw progressbar.js object', () => {
        const callback = vi.fn()

        removers.push(window.FilamentProgressbar.mounted(callback))

        const { component } = mount()

        expect(callback).toHaveBeenCalledWith(component)
        expect(component.instance().path).toBeDefined()
    })

    it('also runs for a bar that is already on the page', () => {
        const { component } = mount({ id: 'early' })
        const callback = vi.fn()

        removers.push(window.FilamentProgressbar.mounted(callback, { id: 'early' }))

        expect(callback).toHaveBeenCalledWith(component)
    })

    it('does not run for bars it was not scoped to', () => {
        const callback = vi.fn()

        removers.push(window.FilamentProgressbar.mounted(callback, { id: 'nope' }))
        mount({ id: 'other-bar' })

        expect(callback).not.toHaveBeenCalled()
    })
})
