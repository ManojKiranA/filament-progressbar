import ProgressBar from 'progressbar.js'

const EVENT_NAME = 'filament-progressbar'
const COMPLETE_EVENT = 'filament-progressbar:complete'
const CHANGE_EVENT = 'filament-progressbar:change'

const registry = new Map()

/**
 * Hooks for full control: `configure` callbacks see (and may change) the progressbar.js options just
 * before a bar is built; `mounted` callbacks get the bar right after. Registered through
 * `FilamentProgressbar.configure()` / `.mounted()`.
 */
const hooks = { configure: [], mounted: [] }

const hookApplies = (hook, id) => hook.id === null || hook.id === id

const addHook = (type, callback, id) => {
    const hook = { callback, id: id ?? null }

    hooks[type].push(hook)

    return () => {
        hooks[type] = hooks[type].filter((existing) => existing !== hook)
    }
}

/** Easing functions registered with `FilamentProgressbar.easing(name, fn)`; they win over built-in names. */
const customEasings = new Map()

/** A registered name becomes its function; a built-in name, a cubic-bezier array or a function pass through. */
const resolveEasing = (easing) => (typeof easing === 'string' && customEasings.has(easing) ? customEasings.get(easing) : easing)

const isPlainObject = (value) => value !== null && typeof value === 'object' && !Array.isArray(value)

const UNSAFE_KEYS = new Set(['__proto__', 'constructor', 'prototype'])

/** Deep-merges plain objects into `target` (arrays and other values replace). Never touches prototypes. */
const mergeOptions = (target, source) => {
    if (!isPlainObject(source)) {
        return target
    }

    for (const [key, value] of Object.entries(source)) {
        if (UNSAFE_KEYS.has(key)) {
            continue
        }

        if (isPlainObject(value)) {
            target[key] = mergeOptions(isPlainObject(target[key]) ? target[key] : {}, value)
        } else {
            target[key] = value
        }
    }

    return target
}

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

/** Mirrors the defaults of PHP `ProgressBar::text()`, for `update({ text: {...} })` on a bar that had none. */
const defaultTextConfig = {
    template: '{percent}%',
    precision: 0,
    className: 'fi-progressbar-text',
    style: null,
    followColor: false,
    autoStyleContainer: true,
    alignToBottom: true,
}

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
    let textOverride = null
    const listeners = {}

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
            waiting.get(config.id)?.forEach((resolve) => resolve(registered))
            waiting.delete(config.id)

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

        /**
         * Removes the bar: Alpine calls this when the element goes away, and you may call it yourself
         * (`FilamentProgressbar.get('id').destroy()`). Safe to call twice. Fires `destroy` once, first.
         */
        destroy() {
            if (isDestroyed) {
                return this
            }

            this.emit('destroy', { id: config.id })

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

            Object.keys(listeners).forEach((name) => delete listeners[name])

            return this
        },

        /** True once the bar was destroyed; every method is then a no-op. */
        isDestroyed() {
            return isDestroyed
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
                easing: resolveEasing(config.easing),
                duration: config.duration,
                delay: config.delay ?? 0,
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

            const ownStep = (stepState, shape) => this.onStep(stepState, shape)

            options.step = ownStep

            // PHP `rawOptions()`: plain JSON merged over everything above.
            mergeOptions(options, config.rawOptions)

            const result = this.applyConfigureHooks(options)

            // A `configure` hook may set its own `step`: it runs after ours, so colours and text keep working.
            if (typeof result.step === 'function' && result.step !== ownStep) {
                const custom = result.step

                result.step = (stepState, shape, attachment) => {
                    ownStep(stepState, shape)
                    custom(stepState, shape, attachment)
                }
            } else {
                result.step = ownStep
            }

            return result
        },

        /** Lets `FilamentProgressbar.configure()` callbacks change the final options (or return new ones). */
        applyConfigureHooks(options) {
            let result = options

            for (const hook of hooks.configure) {
                if (!hookApplies(hook, config.id)) {
                    continue
                }

                const returned = hook.callback(result, {
                    id: config.id,
                    shape: config.shape,
                    config,
                    container: this.$refs.container,
                })

                if (isPlainObject(returned)) {
                    result = returned
                }
            }

            return result
        },

        /**
         * One animation frame. progressbar.js tweens `from` to `to` and reports the state of the moment:
         * `color` and `width` (the library's own convention) are applied to the stroke here, and every
         * frame goes to `.on('step')` listeners with the whole state.
         */
        onStep(stepState, shape) {
            if (isDestroyed) {
                return
            }

            const strokeTarget = shape?.path ?? shape
            const fraction = typeof shape?.value === 'function' ? shape.value() : currentFraction

            if (stepState?.color && strokeTarget?.setAttribute) {
                strokeTarget.setAttribute('stroke', stepState.color)
            }

            if (typeof stepState?.width === 'number' && strokeTarget?.setAttribute) {
                strokeTarget.setAttribute('stroke-width', stepState.width)
            }

            if (config.text) {
                this.renderText(fraction, config.text.followColor ? stepState?.color : null)
            }

            if (listeners.step?.size) {
                this.emit('step', { id: config.id, value: fromFraction(fraction), fraction, state: stepState }, { dom: false })
            }
        },

        mount(initialFraction) {
            const options = this.resolveOptions()
            const container = this.$refs.container

            if (config.shape === 'path') {
                const parts = buildPathSvg(container, config, options)
                const pathShape = { path: parts.path, value: () => currentFraction }

                bar = new ProgressBar.Path(parts.path, {
                    easing: options.easing,
                    duration: options.duration,
                    delay: options.delay,
                    from: options.from,
                    to: options.to,
                    step: (stepState) => options.step(stepState, pathShape, options.attachment),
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

            hooks.mounted.forEach((hook) => hookApplies(hook, config.id) && hook.callback(this))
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
            const text =
                textOverride ??
                renderTemplate(config.text.template, {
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
        goTo(value, { animate = true, duration = null, easing = null, delay = null } = {}) {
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
                easing: resolveEasing(easing ?? config.easing),
                delay: delay ?? config.delay ?? 0,
            }

            currentFraction = fraction

            bar.animate(fraction, animationOptions, () => {
                if (isDestroyed) {
                    return
                }

                animating = false
                this.emitChange(value)

                if (fraction >= 1) {
                    this.emit('complete', { id: config.id, value })
                }
            })
        },

        emitChange(value) {
            this.emit('change', { id: config.id, value, fraction: toFraction(value) })
        },

        /**
         * Notifies `.on()` listeners and dispatches the bubbling DOM event
         * (`filament-progressbar:change` / `filament-progressbar:complete`).
         */
        emit(name, detail, { dom = true } = {}) {
            listeners[name]?.forEach((callback) => callback(detail, this))

            if (dom) {
                this.$el.dispatchEvent(new CustomEvent(`filament-progressbar:${name}`, { bubbles: true, detail }))
            }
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

        /** Runs one action sent from PHP (`ProgressBarControl`) or `FilamentProgressbar.dispatch()`. */
        runAction({ action = 'animate', value, duration = null, easing = null, delay = null, text = null }) {
            switch (action) {
                case 'set':
                    this.set(value)
                    break
                case 'animate':
                    this.animate(value, { duration, easing, delay })
                    break
                case 'reset':
                    this.reset()
                    break
                case 'stop':
                    this.stop()
                    break
                case 'pause':
                    this.pause()
                    break
                case 'resume':
                    this.resume()
                    break
                case 'text':
                    this.setText(text)
                    break
            }
        },

        /*
         * Public fluent API: `FilamentProgressbar.get('id').set(0).animate(80).on('complete', done)`.
         * Every method that changes the bar returns the bar, so calls chain.
         */

        /** Animate to `value` (in the min..max range). Options: `duration`, `easing`, `delay` (all in ms except easing). */
        animate(value, options = {}) {
            this.goTo(value, {
                animate: true,
                duration: options.duration ?? null,
                easing: options.easing ?? null,
                delay: options.delay ?? null,
            })

            return this
        },

        /** Jump to `value` without animating. */
        set(value) {
            this.goTo(value, { animate: false })

            return this
        },

        /** Animate up or down by `amount` from where the bar is heading. */
        increment(amount = 1, options = {}) {
            return this.animate(clamp(currentValue + amount, config.min, config.max), options)
        },

        decrement(amount = 1, options = {}) {
            return this.increment(-amount, options)
        },

        /** Back to the minimum, without animation. */
        reset() {
            return this.set(config.min)
        },

        stop() {
            bar?.stop?.()
            animating = false

            return this
        },

        pause() {
            bar?.pause?.()

            return this
        },

        resume() {
            bar?.resume?.()

            return this
        },

        /** Show a literal label until `setText(null)`; pass nothing to go back to the template. */
        setText(text = null) {
            textOverride = text
            this.renderText(currentFraction, null)

            return this
        },

        /**
         * Change the bar's configuration after it was rendered, e.g.
         * `.update({ max: 500, color: 'danger', text: { template: '{value} MB' } })`.
         * Colours accept Filament colour names only if PHP resolved them; use CSS colours or
         * `var(--danger-500)` here. The bar is rebuilt where it currently is.
         */
        update(changes = {}) {
            if (isDestroyed) {
                return this
            }

            // `id` is what the bar is registered under, so it cannot change; `value` moves the bar (without animation).
            const { text, value, id, ...rest } = changes

            if (value !== undefined) {
                currentValue = value
            }

            Object.assign(config, rest)

            if (text === null || text === false) {
                config.text = null
            } else if (text) {
                config.text = { ...(config.text ?? defaultTextConfig), ...text }
            }

            const fraction = toFraction(currentValue)

            this.unmount()
            this.mount(fraction)

            return this
        },

        setColor(color) {
            return this.update({ color })
        },

        /**
         * Listen to `change` (every move), `complete` (reached the maximum) or `step` (every animation
         * frame, with `{ value, fraction, state }`; JavaScript only, no DOM event, and free until used).
         */
        on(name, callback) {
            ;(listeners[name] ??= new Set()).add(callback)

            return this
        },

        off(name, callback) {
            listeners[name]?.delete(callback)

            return this
        },

        once(name, callback) {
            const wrapper = (...args) => {
                this.off(name, wrapper)
                callback(...args)
            }

            return this.on(name, wrapper)
        },

        /** A Promise that resolves with the event detail the next time `name` fires. */
        when(name = 'complete') {
            return new Promise((resolve) => this.once(name, resolve))
        },

        /** The current value in the min..max range (where an animation is heading). */
        value() {
            return fromFraction(currentFraction)
        },

        /** The current fraction, 0..1. */
        fraction() {
            return currentFraction
        },

        id() {
            return config.id
        },

        /** The underlying progressbar.js instance, for anything not covered here. */
        instance() {
            return bar
        },
    }
}

/**
 * Bars load lazily (Filament's `x-load`), so a bar may not exist yet when your
 * script runs. `whenReady` waits for it.
 */
const waiting = new Map()

const whenReady = (id) =>
    registry.has(id)
        ? Promise.resolve(registry.get(id))
        : new Promise((resolve) => {
              const queue = waiting.get(id) ?? []

              queue.push(resolve)
              waiting.set(id, queue)
          })

window.FilamentProgressbar = {
    /** The bar with this id, or null when it is not on the page (yet). */
    get: (id) => registry.get(id) ?? null,

    /** Resolves with the bar as soon as it exists. */
    whenReady,

    all: () => Object.fromEntries(registry),

    /** Shortcuts that wait for the bar: `FilamentProgressbar.animate('upload', 80)`. */
    animate: (id, value, options) => whenReady(id).then((bar) => bar.animate(value, options)),
    set: (id, value) => whenReady(id).then((bar) => bar.set(value)),
    reset: (id) => whenReady(id).then((bar) => bar.reset()),

    dispatch: (detail) => window.dispatchEvent(new CustomEvent(EVENT_NAME, { detail })),

    /**
     * Register your own easing under a name, then use the name from PHP (`->easing('snap')`) or JS:
     * `FilamentProgressbar.easing('snap', (t) => t * t * (3 - 2 * t))`. `fn` gets the progress of the animation
     * (0 to 1) and returns the eased progress. A name that matches a built-in one replaces it.
     * Returns a function that removes it. (A function can also be passed straight to `animate({ easing })`.)
     */
    easing: (name, fn) => {
        if (typeof name !== 'string' || name === '' || typeof fn !== 'function') {
            throw new TypeError('FilamentProgressbar.easing() needs a name and a function.')
        }

        customEasings.set(name, fn)

        return () => {
            if (customEasings.get(name) === fn) {
                customEasings.delete(name)
            }
        }
    },

    /**
     * Change the progressbar.js options of every bar (or of one: `{ id: 'upload' }`) just before it is built:
     * `FilamentProgressbar.configure((options, { id, shape }) => { options.warnings = true })`.
     * Mutate `options`, or return a new object to replace it. Runs again whenever a bar is rebuilt
     * (theme switch, `update()`). Returns a function that removes the hook.
     */
    configure: (callback, { id = null } = {}) => addHook('configure', callback, id),

    /**
     * Run `callback(bar)` after a bar was built; `bar.instance()` is the raw progressbar.js object. Also runs
     * at once for matching bars already on the page, and again when a bar is rebuilt. Returns a remover.
     */
    mounted: (callback, { id = null } = {}) => {
        const remove = addHook('mounted', callback, id)

        registry.forEach((existing, existingId) => {
            if (hookApplies({ id }, existingId) && existing.instance()) {
                callback(existing)
            }
        })

        return remove
    },
}

/**
 * `$progressbar('upload')` (or `$progressbar()` inside a bar) in any Alpine expression.
 */
const registerMagic = () => {
    window.Alpine?.magic('progressbar', (el) => (id) => {
        const target = id ?? el.closest('[data-progressbar-id]')?.dataset.progressbarId

        return registry.get(target) ?? null
    })
}

if (window.Alpine) {
    registerMagic()
} else {
    document.addEventListener('alpine:init', registerMagic)
}
