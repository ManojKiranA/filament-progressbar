import ProgressBar from 'progressbar.js'

const EVENT_NAME = 'filament-progressbar'
const COMPLETE_EVENT = 'filament-progressbar:complete'
const CHANGE_EVENT = 'filament-progressbar:change'

const registry = new Map()

/**
 * One shared observer + one shared event listener for the whole page, no
 * matter how many bars are rendered (tables can hold dozens).
 */
const themeSubscribers = new Set()
let themeObserver = null

const subscribeToTheme = (callback) => {
    themeSubscribers.add(callback)

    if (themeObserver === null) {
        themeObserver = new MutationObserver(() => themeSubscribers.forEach((subscriber) => subscriber()))
        themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] })
    }

    return () => themeSubscribers.delete(callback)
}

const handleGlobalEvent = (event) => {
    const detail = event.detail ?? {}
    const target = Array.isArray(detail) ? detail[0] : detail

    if (target?.id) {
        registry.get(target.id)?.runAction(target)
    }
}

if (!window.__filamentProgressbarListening) {
    window.__filamentProgressbarListening = true
    window.addEventListener(EVENT_NAME, handleGlobalEvent)
}

const isDark = () => document.documentElement.classList.contains('dark')

const clamp = (number, min, max) => Math.min(Math.max(number, min), max)

const pickColor = (color) => {
    if (color && typeof color === 'object') {
        return (isDark() ? color.dark : color.light) ?? color.light ?? color.dark ?? null
    }

    return color ?? null
}

let colorCanvasContext = null

/**
 * Turns any CSS colour (hex, var(--x), oklch(), color-mix()...) into an `rgb()`
 * string. Shifty (progressbar.js' tween engine) can only interpolate hex / rgb.
 */
const resolveColor = (probeParent, color) => {
    if (color === null || color === undefined || color === '') {
        return null
    }

    const probe = document.createElement('span')
    probe.style.color = color
    probe.style.display = 'none'
    probeParent.appendChild(probe)

    const computed = getComputedStyle(probe).color

    probe.remove()

    if (/^rgb\(\s*\d+,/.test(computed)) {
        return computed
    }

    colorCanvasContext ??= document.createElement('canvas').getContext('2d', { willReadFrequently: true })
    colorCanvasContext.clearRect(0, 0, 1, 1)
    colorCanvasContext.fillStyle = '#000'
    colorCanvasContext.fillStyle = computed
    colorCanvasContext.fillRect(0, 0, 1, 1)

    const [r, g, b] = colorCanvasContext.getImageData(0, 0, 1, 1).data

    return `rgb(${r},${g},${b})`
}

const formatNumber = (number, precision) =>
    Number(number).toLocaleString(undefined, {
        minimumFractionDigits: precision,
        maximumFractionDigits: precision,
    })

const renderTemplate = (template, vars) =>
    template.replace(/\{(\w+)\}/g, (match, key) => (Object.hasOwn(vars, key) ? vars[key] : match))

const buildPathSvg = (container, config, options) => {
    const namespace = 'http://www.w3.org/2000/svg'
    const svg = document.createElementNS(namespace, 'svg')
    svg.setAttribute('viewBox', config.path.viewBox)
    svg.style.display = 'block'
    svg.style.width = '100%'

    const trail = document.createElementNS(namespace, 'path')
    trail.setAttribute('d', config.path.d)
    trail.setAttribute('fill-opacity', '0')
    trail.setAttribute('stroke', options.trailColor ?? 'transparent')
    trail.setAttribute('stroke-width', options.trailWidth ?? options.strokeWidth)

    const path = document.createElementNS(namespace, 'path')
    path.setAttribute('d', config.path.d)
    path.setAttribute('fill-opacity', '0')
    path.setAttribute('stroke', options.color)
    path.setAttribute('stroke-width', options.strokeWidth)
    path.setAttribute('stroke-linecap', config.path.lineCap ?? 'round')

    svg.append(trail, path)
    container.appendChild(svg)

    return { svg, trail, path }
}

/**
 * Alpine component behind every Filament Progressbar integration (entry,
 * column, form field, widget, blade component).
 *
 * @param {object} config  The array produced by PHP `ProgressBar::toArray()`.
 * @param {object} [bindings]  `state` is an optional (entangled) Livewire state.
 */
export default function progressBarComponent({ config, state = undefined }) {
    let bar = null
    let isDestroyed = false
    let attributeObserver = null
    let unsubscribeFromTheme = null
    let visibilityObserver = null
    let currentFraction = 0
    let currentValue = config.value
    let animating = false
    let registered = null

    const toFraction = (value) => {
        const span = config.max - config.min

        if (span === 0) {
            return 0
        }

        return clamp((Number(value) - config.min) / span, 0, 1)
    }

    const fromFraction = (fraction) => config.min + fraction * (config.max - config.min)

    return {
        state,

        init() {
            registered = this
            registry.set(config.id, registered)

            this.mount(config.animateOnLoad ? toFraction(config.from ?? config.min) : toFraction(this.readValue()))

            const target = toFraction(this.readValue())

            if (config.animateOnLoad && target !== currentFraction) {
                this.whenVisible(() => this.goTo(this.readValue(), { animate: true }))
            }

            if (state !== undefined) {
                this.$watch('state', (value) => this.goTo(value ?? config.min, { animate: config.animateOnUpdate }))
            }

            this.observeValueAttribute()
            this.observeTheme()
        },

        destroy() {
            isDestroyed = true

            // A re-render can register the new bar before the old one is destroyed:
            // only remove the entry if it is still ours.
            if (registry.get(config.id) === registered) {
                registry.delete(config.id)
            }

            attributeObserver?.disconnect()
            unsubscribeFromTheme?.()
            visibilityObserver?.disconnect()

            this.unmount()
        },

        readValue() {
            if (state !== undefined) {
                return this.state ?? config.min
            }

            const attribute = this.$el.dataset.progressbarValue

            return attribute === undefined || attribute === '' ? config.value : Number(attribute)
        },

        resolveOptions() {
            const probeParent = this.$refs.container
            const colors = config.colors

            const options = {
                color: resolveColor(probeParent, pickColor(config.color)) ?? '#555',
                trailColor: resolveColor(probeParent, pickColor(config.trailColor)),
                strokeWidth: config.strokeWidth,
                trailWidth: config.trailWidth,
                fill: resolveColor(probeParent, pickColor(config.fill)),
                easing: config.easing,
                duration: config.duration,
                warnings: false,
            }

            if (config.svgStyle !== null && config.svgStyle !== undefined) {
                options.svgStyle = config.svgStyle
            }

            if (config.text) {
                options.text = {
                    value: null,
                    className: config.text.className,
                    autoStyleContainer: config.text.autoStyleContainer,
                    alignToBottom: config.text.alignToBottom,
                }

                if (config.text.style) {
                    options.text.style = config.text.style
                }
            }

            if (colors) {
                options.from = { color: resolveColor(probeParent, pickColor(colors.from)) ?? options.color }
                options.to = { color: resolveColor(probeParent, pickColor(colors.to)) ?? options.color }
            }

            options.step = (stepState, shape) => this.onStep(stepState, shape, options)

            return options
        },

        onStep(stepState, shape, options) {
            if (isDestroyed) {
                return
            }

            const strokeTarget = shape?.path ?? shape

            if (options.from && stepState?.color && strokeTarget?.setAttribute) {
                strokeTarget.setAttribute('stroke', stepState.color)
            }

            if (config.text) {
                const fraction = typeof shape?.value === 'function' ? shape.value() : currentFraction

                this.renderText(fraction, config.text.followColor ? stepState?.color : null)
            }
        },

        mount(initialFraction) {
            const options = this.resolveOptions()
            const container = this.$refs.container

            if (config.shape === 'path') {
                const parts = buildPathSvg(container, config, options)

                bar = new ProgressBar.Path(parts.path, {
                    easing: options.easing,
                    duration: options.duration,
                    from: options.from,
                    to: options.to,
                    step: (stepState) => this.onStep(stepState, { path: parts.path, value: () => currentFraction }, options),
                })

                bar.svg = parts.svg
                bar.path = parts.path
                bar.destroy = () => parts.svg.remove()
                bar.text = null

                if (config.text) {
                    container.style.position = 'relative'

                    const text = document.createElement('div')
                    text.className = config.text.className
                    Object.assign(text.style, config.text.style ?? {
                        position: 'absolute',
                        left: '50%',
                        top: '50%',
                        transform: 'translate(-50%, -50%)',
                        margin: 0,
                        padding: 0,
                    })
                    container.appendChild(text)
                    bar.text = text
                }
            } else {
                const Shape = {
                    line: ProgressBar.Line,
                    circle: ProgressBar.Circle,
                    semicircle: ProgressBar.SemiCircle,
                    square: ProgressBar.Square,
                }[config.shape] ?? ProgressBar.Line

                bar = new Shape(container, options)
            }

            currentFraction = initialFraction
            bar.set(initialFraction)
            this.renderText(initialFraction, null)
        },

        unmount() {
            if (!bar) {
                return
            }

            try {
                bar.stop?.()
                bar.destroy()
            } catch (error) {
                // The bar was already torn down.
            }

            bar = null
        },

        renderText(fraction, color) {
            if (!bar || !config.text) {
                return
            }

            const value = fromFraction(fraction)
            const text = renderTemplate(config.text.template, {
                percent: formatNumber(fraction * 100, config.text.precision),
                value: formatNumber(value, config.text.precision),
                min: formatNumber(config.min, config.text.precision),
                max: formatNumber(config.max, config.text.precision),
                raw: String(value),
            })

            if (!bar.text && typeof bar.setText === 'function') {
                bar.setText(text)
            }

            if (!bar.text) {
                return
            }

            if (bar.text.textContent !== text) {
                bar.text.textContent = text
            }

            if (color) {
                bar.text.style.color = color
            }
        },

        /**
         * Move the bar to `value` (expressed in the min..max range).
         */
        goTo(value, { animate = true, duration = null, easing = null } = {}) {
            if (!bar || isDestroyed) {
                return
            }

            const fraction = toFraction(value)
            currentValue = value

            bar.stop?.()
            animating = false
            this.$el.setAttribute('aria-valuenow', value)

            if (!animate || (duration ?? config.duration) <= 0) {
                currentFraction = fraction
                bar.set(fraction)
                this.renderText(fraction, null)
                this.emitChange(value)

                return
            }

            animating = true

            const animationOptions = {
                duration: duration ?? config.duration,
                easing: easing ?? config.easing,
            }

            currentFraction = fraction

            bar.animate(fraction, animationOptions, () => {
                if (isDestroyed) {
                    return
                }

                animating = false
                this.emitChange(value)

                if (fraction >= 1) {
                    this.$el.dispatchEvent(
                        new CustomEvent(COMPLETE_EVENT, {
                            bubbles: true,
                            detail: { id: config.id, value },
                        }),
                    )
                }
            })
        },

        emitChange(value) {
            this.$el.dispatchEvent(
                new CustomEvent(CHANGE_EVENT, {
                    bubbles: true,
                    detail: { id: config.id, value, fraction: toFraction(value) },
                }),
            )
        },

        whenVisible(callback) {
            if (!config.animateOnVisible || typeof IntersectionObserver === 'undefined') {
                callback()

                return
            }

            visibilityObserver = new IntersectionObserver(
                (entries) => {
                    if (entries.some((entry) => entry.isIntersecting)) {
                        visibilityObserver.disconnect()
                        callback()
                    }
                },
                { threshold: 0.25 },
            )

            visibilityObserver.observe(this.$el)
        },

        observeValueAttribute() {
            if (state !== undefined) {
                return
            }

            attributeObserver = new MutationObserver(() => {
                const next = this.readValue()

                if (next !== currentValue) {
                    this.goTo(next, { animate: config.animateOnUpdate })
                }
            })

            attributeObserver.observe(this.$el, { attributes: true, attributeFilter: ['data-progressbar-value'] })
        },

        observeTheme() {
            unsubscribeFromTheme = subscribeToTheme(() => {
                if (isDestroyed) {
                    return
                }

                // Re-create the bar for the new colours where it is right now, and finish
                // an animation that was still running instead of jumping to its end.
                const wasAnimating = animating
                const fraction = wasAnimating && typeof bar?.value === 'function' ? bar.value() : currentFraction

                this.unmount()
                this.mount(fraction)

                if (wasAnimating) {
                    this.goTo(currentValue, { animate: true })
                }
            })
        },

        runAction({ action = 'animate', value, duration = null, easing = null, text = null }) {
            switch (action) {
                case 'set':
                    this.goTo(value, { animate: false })
                    break
                case 'animate':
                    this.goTo(value, { animate: true, duration, easing })
                    break
                case 'reset':
                    this.goTo(config.min, { animate: false })
                    break
                case 'stop':
                    bar?.stop?.()
                    break
                case 'pause':
                    bar?.pause?.()
                    break
                case 'resume':
                    bar?.resume?.()
                    break
                case 'text':
                    bar?.setText?.(text)
                    break
            }
        },

        /** Public JS API: `window.FilamentProgressbar.get('id').animate(75)` */
        animate(value, options = {}) {
            this.goTo(value, { animate: true, ...options })
        },

        set(value) {
            this.goTo(value, { animate: false })
        },

        value() {
            return fromFraction(currentFraction)
        },

        instance() {
            return bar
        },
    }
}

window.FilamentProgressbar = {
    get: (id) => registry.get(id) ?? null,
    all: () => Object.fromEntries(registry),
    dispatch: (detail) => window.dispatchEvent(new CustomEvent(EVENT_NAME, { detail })),
}
