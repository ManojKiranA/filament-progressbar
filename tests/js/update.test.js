import { beforeAll, beforeEach, describe, expect, it } from 'vitest'
import { loadComponent, mountBar } from './helpers.js'

let progressBarComponent

beforeAll(async () => {
    progressBarComponent = await loadComponent()
})

beforeEach(() => {
    document.body.innerHTML = ''
})

const mount = (overrides) => mountBar(progressBarComponent, overrides)

describe('update()', () => {
    it('rebuilds the bar with a new stroke width', () => {
        const { component } = mount()

        expect(component.update({ strokeWidth: 8 })).toBe(component)
        expect(component.instance().path.getAttribute('stroke-width')).toBe('8')
    })

    it('keeps the current value when the range changes', () => {
        const { component } = mount({ value: 0 })

        component.set(50).update({ max: 200 })

        expect(component.value()).toBe(50)
        expect(component.fraction()).toBe(0.25)
    })

    it('moves the bar when given a value', () => {
        const { component } = mount()

        component.update({ value: 60 })

        expect(component.value()).toBe(60)
    })

    it('ignores an id, which is what the bar is registered under', () => {
        const { component } = mount({ id: 'steady' })

        component.update({ id: 'moved' })

        expect(component.id()).toBe('steady')
        expect(window.FilamentProgressbar.get('steady')).toBe(component)
        expect(window.FilamentProgressbar.get('moved')).toBeNull()
    })

    it('replaces the raw options instead of merging them with the old ones', () => {
        const { component } = mount({ rawOptions: { strokeWidth: 9 } })

        component.update({ rawOptions: { svgStyle: { display: 'block' } } })

        expect(component.instance().path.getAttribute('stroke-width')).toBe('4')
    })

    it('switches the shape and keeps one svg', () => {
        const { component, container } = mount()

        component.update({ shape: 'circle' })

        expect(container.querySelectorAll('svg')).toHaveLength(1)
        expect(component.instance().path).toBeDefined()
    })

    it('adds, changes and removes the text', () => {
        const { component, container } = mount({ text: null })

        expect(container.querySelector('.bar-text')).toBeNull()

        component.set(40).update({ text: { template: '{value} MB', className: 'bar-text' } })
        expect(container.querySelector('.bar-text').textContent).toBe('40 MB')

        component.update({ text: null })
        expect(container.querySelector('.bar-text')).toBeNull()
    })
})
