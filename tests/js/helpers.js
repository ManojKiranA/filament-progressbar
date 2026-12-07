/** Shared set-up for the JavaScript tests: a config like PHP's `ProgressBar::toArray()`, and a mounted bar. */

export const loadComponent = async () => {
    // jsdom has no SVG geometry; progressbar.js measures paths with getTotalLength().
    window.SVGElement.prototype.getTotalLength = () => 100

    return (await import('../../resources/js/progressbar.js')).default
}

export const baseConfig = (overrides = {}) => ({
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
    delay: 0,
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
    rawOptions: null,
    ...overrides,
})

/** Mounts the component the way Alpine would: with $el, $refs and $watch. */
export const mountBar = (progressBarComponent, overrides = {}) => {
    const el = document.createElement('div')
    const container = document.createElement('div')

    el.appendChild(container)
    document.body.appendChild(el)

    const component = progressBarComponent({ config: baseConfig(overrides) })

    Object.assign(component, { $el: el, $refs: { container }, $watch: () => {} })
    component.init()

    return { component, el, container }
}
