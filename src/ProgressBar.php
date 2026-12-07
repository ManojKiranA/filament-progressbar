<?php

namespace ManojKiran\FilamentProgressbar;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Str;
use InvalidArgumentException;
use ManojKiran\FilamentProgressbar\Enums\ProgressBarEasing;
use ManojKiran\FilamentProgressbar\Enums\ProgressBarShape;
use ManojKiran\FilamentProgressbar\Support\ColorResolver;
use ManojKiran\FilamentProgressbar\Support\ProgressBarDefaults;

/**
 * Framework-agnostic description of a progress bar.
 *
 * Every Filament integration (entry, column, field, widget, blade component)
 * ends up building one of these and serialising it with {@see self::toArray()}
 * for the Alpine component.
 *
 * @phpstan-type ColorValue string|array{light: string|null, dark: string|null}|null
 */
class ProgressBar implements Htmlable
{
    protected string $id;

    protected ProgressBarShape $shape = ProgressBarShape::Line;

    protected float|int $value = 0;

    protected float|int|null $min = null;

    protected float|int|null $max = null;

    protected float|int|null $startFrom = null;

    /** @var array{light: string|null, dark: string|null}|string|null */
    protected array|string|null $color = null;

    /** @var array{light: string|null, dark: string|null}|string|null */
    protected array|string|null $trailColor = null;

    /** @var array{light: string|null, dark: string|null}|string|null */
    protected array|string|null $fill = null;

    /** @var array{from: array{light: string|null, dark: string|null}|string, to: array{light: string|null, dark: string|null}|string}|null */
    protected ?array $gradient = null;

    protected int|float|null $strokeWidth = null;

    protected int|float|null $trailWidth = null;

    /** @var ProgressBarEasing|string|array{0: float|int, 1: float|int, 2: float|int, 3: float|int}|null */
    protected ProgressBarEasing|string|array|null $easing = null;

    protected ?int $duration = null;

    protected ?int $delay = null;

    protected ?bool $animateOnLoad = null;

    protected ?bool $animateOnUpdate = null;

    protected ?bool $animateOnVisible = null;

    /** Master switch. `false` wins over every other animation setting, whatever the call order. */
    protected ?bool $animated = null;

    protected ?string $label = null;

    /** @var array<string, string|int|null>|null */
    protected ?array $svgStyle = null;

    /**
     * @var array{template: string, precision: int, className: string, style: array<string, mixed>|null, followColor: bool, autoStyleContainer: bool, alignToBottom: bool}|null
     */
    protected ?array $text = null;

    protected ?string $width = null;

    protected ?string $height = null;

    /** @var array{d: string, viewBox: string, lineCap: string}|null */
    protected ?array $path = null;

    /** @var array<string, mixed> */
    protected array $extraAttributes = [];

    /** @var array<string, mixed> */
    protected array $rawOptions = [];

    final public function __construct(?string $id = null)
    {
        $this->id = $id ?? 'progressbar-'.Str::lower(Str::random(8));
    }

    public static function make(?string $id = null): static
    {
        return new static($id);
    }

    /**
     * Options a bar may be configured with from an array (a config preset, Blade props). Each key
     * is a fluent method; an array value is spread as its arguments.
     *
     * @var list<string>
     */
    public const CONFIGURABLE = [
        'shape', 'line', 'circle', 'semiCircle', 'square', 'value', 'min', 'max', 'range', 'fractional',
        'startFrom', 'color', 'trailColor', 'fill', 'gradient', 'strokeWidth', 'trailWidth', 'easing',
        'duration', 'delay', 'animated', 'animateOnLoad', 'animateOnUpdate', 'animateOnVisible', 'text', 'withoutText',
        'size', 'label', 'svgPath', 'rawOptions', 'tween',
    ];

    /**
     * Configure the bar from an array: `['circle' => true, 'range' => [0, 10], 'color' => 'success']`.
     * A `true` value calls a method without arguments; `false` or `null` skips it.
     *
     * @param  array<string, mixed>  $options
     */
    public function with(array $options): static
    {
        foreach ($options as $method => $arguments) {
            if (! in_array($method, self::CONFIGURABLE, true)) {
                throw new InvalidArgumentException("[{$method}] is not a progress bar option.");
            }

            if ($arguments === false || $arguments === null) {
                continue;
            }

            $this->{$method}(...($arguments === true ? [] : (is_array($arguments) && array_is_list($arguments) ? $arguments : [$arguments])));
        }

        return $this;
    }

    /**
     * Apply a preset defined under `presets` in `config/filament-progressbar.php`.
     */
    public function preset(string $name): static
    {
        return $this->with($this->defaults()->preset($name));
    }

    public function id(string $id): static
    {
        $this->id = $id;

        return $this;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function shape(ProgressBarShape|string $shape): static
    {
        $this->shape = $shape instanceof ProgressBarShape ? $shape : ProgressBarShape::from($shape);

        return $this;
    }

    public function line(): static
    {
        return $this->shape(ProgressBarShape::Line);
    }

    public function circle(): static
    {
        return $this->shape(ProgressBarShape::Circle);
    }

    public function semiCircle(): static
    {
        return $this->shape(ProgressBarShape::SemiCircle);
    }

    public function square(): static
    {
        return $this->shape(ProgressBarShape::Square);
    }

    /**
     * Fill any SVG path. Use a `viewBox` matching the path's coordinate space.
     */
    public function svgPath(string $d, string $viewBox = '0 0 100 100', string $lineCap = 'round'): static
    {
        $this->shape = ProgressBarShape::Path;
        $this->path = ['d' => $d, 'viewBox' => $viewBox, 'lineCap' => $lineCap];

        return $this;
    }

    public function getShape(): ProgressBarShape
    {
        return $this->shape;
    }

    public function value(float|int|string|null $value): static
    {
        $this->value = is_numeric($value) ? $value + 0 : 0;

        return $this;
    }

    public function min(float|int $min): static
    {
        $this->min = $min;

        return $this;
    }

    public function max(float|int $max): static
    {
        $this->max = $max;

        return $this;
    }

    public function range(float|int $min, float|int $max): static
    {
        $this->min = $min;
        $this->max = $max;

        return $this;
    }

    /**
     * Treat the value as a 0..1 fraction (progressbar.js' native scale).
     */
    public function fractional(): static
    {
        return $this->range(0, 1);
    }

    /**
     * Value (in the min..max range) the bar animates up from on first render.
     */
    public function startFrom(float|int|null $value): static
    {
        $this->startFrom = $value;

        return $this;
    }

    /**
     * @param  array{light: string|null, dark: string|null}|string|null  $color  A CSS colour, a Filament colour name (`primary`, `danger`...) or a `['light' => ..., 'dark' => ...]` pair.
     */
    public function color(array|string|null $color, array|string|null $dark = null): static
    {
        $this->color = $dark === null ? $color : ['light' => $color, 'dark' => $dark];

        return $this;
    }

    /**
     * @param  array{light: string|null, dark: string|null}|string|null  $color
     */
    public function trailColor(array|string|null $color, array|string|null $dark = null): static
    {
        $this->trailColor = $dark === null ? $color : ['light' => $color, 'dark' => $dark];

        return $this;
    }

    /**
     * Fill colour of the shape's interior (circle, semicircle, square, path).
     *
     * @param  array{light: string|null, dark: string|null}|string|null  $color
     */
    public function fill(array|string|null $color, array|string|null $dark = null): static
    {
        $this->fill = $dark === null ? $color : ['light' => $color, 'dark' => $dark];

        return $this;
    }

    /**
     * Tween the stroke colour from `$from` (0%) to `$to` (100%) while the bar fills.
     *
     * @param  array{light: string|null, dark: string|null}|string  $from
     * @param  array{light: string|null, dark: string|null}|string  $to
     */
    public function gradient(array|string $from, array|string $to): static
    {
        $this->gradient = ['from' => $from, 'to' => $to];

        return $this;
    }

    public function withoutGradient(): static
    {
        $this->gradient = null;

        return $this;
    }

    /**
     * Stroke widths are measured in SVG viewBox units, i.e. relative to the shape's size.
     */
    public function strokeWidth(float|int $width): static
    {
        $this->strokeWidth = $width;

        return $this;
    }

    public function trailWidth(float|int|null $width): static
    {
        $this->trailWidth = $width;

        return $this;
    }

    /**
     * An easing name (the {@see ProgressBarEasing} enum, or any string: a name you registered in JavaScript with
     * `FilamentProgressbar.easing()`), or a CSS-style cubic bezier as four numbers: `easing([0.4, 0, 0.2, 1])`.
     * In `with()` and presets wrap the bezier once more (`'easing' => [[0.4, 0, 0.2, 1]]`), because a list is
     * spread as separate arguments.
     *
     * @param  ProgressBarEasing|string|array{0: float|int, 1: float|int, 2: float|int, 3: float|int}  $easing
     */
    public function easing(ProgressBarEasing|string|array $easing): static
    {
        if (is_array($easing) && (
            count($easing) !== 4
            || ! array_is_list($easing)
            || array_filter($easing, fn ($number) => ! is_int($number) && ! is_float($number)) !== []
        )) {
            throw new InvalidArgumentException('A cubic bezier easing needs four numbers: [x1, y1, x2, y2].');
        }

        $this->easing = $easing;

        return $this;
    }

    /**
     * Animation duration in milliseconds. `0` disables animation.
     */
    public function duration(int $milliseconds): static
    {
        $this->duration = max(0, $milliseconds);

        return $this;
    }

    /**
     * Milliseconds to wait before each animation starts (the load animation and every move). `0` is no wait.
     */
    public function delay(int $milliseconds): static
    {
        $this->delay = max(0, $milliseconds);

        return $this;
    }

    public function animateOnLoad(bool $condition = true): static
    {
        $this->animateOnLoad = $condition;

        return $this;
    }

    public function animateOnUpdate(bool $condition = true): static
    {
        $this->animateOnUpdate = $condition;

        return $this;
    }

    /**
     * Wait until the bar scrolls into view before running the load animation.
     */
    public function animateOnVisible(bool $condition = true): static
    {
        $this->animateOnVisible = $condition;

        return $this;
    }

    /**
     * Master switch: turns every animation on or off.
     */
    public function animated(bool $condition = true): static
    {
        $this->animated = $condition;

        return $this;
    }

    /**
     * Escape hatch: plain data merged over the options handed to progressbar.js (deep merge, later calls win),
     * for anything this class has no method for, such as `['warnings' => true, 'text' => ['style' => [...]]]`.
     * Only JSON-friendly values can travel; functions are added in JavaScript with
     * `FilamentProgressbar.configure()`.
     *
     * @param  array<string, mixed>  $options
     */
    public function rawOptions(array $options): static
    {
        $this->rawOptions = array_replace_recursive($this->rawOptions, $options);

        return $this;
    }

    /**
     * Tween extra values along with the bar, which progressbar.js calls `from` and `to`: at 0% the state is `$from`,
     * at 100% it is `$to`, and in between it is blended. Two keys are applied to the stroke for you, `width`
     * (stroke width in viewBox units) and `color` (hex or rgb); every key reaches `bar.on('step')` in JavaScript.
     * Keep the same keys in both arrays. A shorthand for `rawOptions(['from' => ..., 'to' => ...])`.
     *
     * @param  array<string, string|int|float>  $from
     * @param  array<string, string|int|float>  $to
     */
    public function tween(array $from, array $to): static
    {
        return $this->rawOptions(['from' => $from, 'to' => $to]);
    }

    /**
     * Accessible name of the bar (`aria-label`).
     */
    public function label(?string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    /**
     * Render a label inside the bar. Placeholders: {percent}, {value}, {min}, {max}, {raw}.
     *
     * @param  array<string, mixed>|null  $style  Replaces the default inline style of the label element.
     */
    public function text(
        string $template = '{percent}%',
        int $precision = 0,
        ?bool $followColor = null,
        ?array $style = null,
        string $className = 'fi-progressbar-text',
        bool $autoStyleContainer = true,
        ?bool $alignToBottom = null,
    ): static {
        $this->text = [
            'template' => $template,
            'precision' => max(0, $precision),
            'className' => $className,
            'style' => $style,
            'followColor' => $followColor ?? false,
            'autoStyleContainer' => $autoStyleContainer,
            'alignToBottom' => $alignToBottom ?? true,
        ];

        return $this;
    }

    public function withoutText(): static
    {
        $this->text = null;

        return $this;
    }

    /**
     * Raw `style` of the generated <svg>. Replaces progressbar.js' defaults.
     *
     * @param  array<string, string|int|null>|null  $style
     */
    public function svgStyle(?array $style): static
    {
        $this->svgStyle = $style;

        return $this;
    }

    /**
     * Any CSS length, e.g. `'10rem'`, `'100%'`, `'120px'`.
     */
    public function size(?string $width = null, ?string $height = null): static
    {
        $this->width = $width;
        $this->height = $height;

        return $this;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function extraAttributes(array $attributes): static
    {
        $this->extraAttributes = array_merge($this->extraAttributes, $attributes);

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getExtraAttributes(): array
    {
        return $this->extraAttributes;
    }

    public function getMin(): float|int
    {
        return $this->min ?? $this->defaults()->get('min', 0);
    }

    public function getMax(): float|int
    {
        $max = $this->max ?? $this->defaults()->get('max', 100);

        if ($max <= $this->getMin()) {
            throw new InvalidArgumentException('The progress bar maximum must be greater than its minimum.');
        }

        return $max;
    }

    public function getValue(): float|int
    {
        return max($this->getMin(), min($this->getMax(), $this->value));
    }

    public function getFraction(): float
    {
        return ($this->getValue() - $this->getMin()) / ($this->getMax() - $this->getMin());
    }

    public function getContainerStyle(): string
    {
        $default = $this->defaults()->size($this->shape);

        $declarations = [];

        $width = $this->width ?? ($default['width'] ?? null);
        $height = $this->height ?? ($default['height'] ?? null);

        if (filled($width)) {
            $declarations[] = 'width: '.$width;
        }

        if (filled($height)) {
            $declarations[] = 'height: '.$height;
        }

        if ($this->hasDefaultLineLabel()) {
            $declarations[] = 'margin-top: 1.5rem';
        }

        return implode('; ', $declarations);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $defaults = $this->defaults()->all();
        $strokeWidth = $this->strokeWidth ?? $this->defaults()->strokeWidth($this->shape);

        return [
            'id' => $this->id,
            'shape' => $this->shape->value,
            'value' => $this->getValue(),
            'min' => $this->getMin(),
            'max' => $this->getMax(),
            'from' => $this->startFrom,
            'color' => $this->resolveColor($this->color ?? ($defaults['color'] ?? 'primary')),
            'trailColor' => $this->resolveColor($this->trailColor ?? ($defaults['trail_color'] ?? null)),
            'fill' => $this->resolveColor($this->fill),
            'colors' => $this->gradient === null ? null : [
                'from' => $this->resolveColor($this->gradient['from']),
                'to' => $this->resolveColor($this->gradient['to']),
            ],
            'strokeWidth' => $strokeWidth,
            'trailWidth' => $this->trailWidth ?? $strokeWidth,
            'easing' => $this->easing instanceof ProgressBarEasing
                ? $this->easing->value
                : ($this->easing ?? ($defaults['easing'] ?? ProgressBarEasing::EaseInOutCubic->value)),
            'duration' => $this->animated === false ? 0 : ($this->duration ?? ($defaults['duration'] ?? 800)),
            'delay' => $this->animated === false ? 0 : ($this->delay ?? ($defaults['delay'] ?? 0)),
            'animateOnLoad' => $this->animated === false ? false : ($this->animateOnLoad ?? ($defaults['animate_on_load'] ?? true)),
            'animateOnUpdate' => $this->animated === false ? false : ($this->animateOnUpdate ?? ($defaults['animate_on_update'] ?? true)),
            'animateOnVisible' => $this->animateOnVisible ?? ($defaults['animate_on_visible'] ?? true),
            'svgStyle' => $this->svgStyle,
            'text' => $this->resolveText(),
            'path' => $this->path,
            'rawOptions' => $this->rawOptions === [] ? null : $this->rawOptions,
        ];
    }

    public function toHtml(): string
    {
        return view('filament-progressbar::components.progress-bar', ['bar' => $this])->render();
    }

    /**
     * @return array{template: string, precision: int, className: string, style: array<string, mixed>|null, followColor: bool, autoStyleContainer: bool, alignToBottom: bool}|null
     */
    protected function resolveText(): ?array
    {
        if ($this->text === null) {
            return null;
        }

        $text = $this->text;

        if ($text['style'] === null && $this->shape === ProgressBarShape::Line) {
            $text['style'] = [
                'position' => 'absolute',
                'right' => '0',
                'bottom' => '100%',
                'margin' => '0 0 0.25rem',
                'padding' => '0',
                'fontSize' => '0.75rem',
                'lineHeight' => '1rem',
                'fontWeight' => '500',
                'color' => 'inherit',
            ];
        }

        return $text;
    }

    protected function hasDefaultLineLabel(): bool
    {
        return $this->text !== null
            && $this->text['style'] === null
            && $this->shape === ProgressBarShape::Line;
    }

    /**
     * @param  array{light: string|null, dark: string|null}|string|null  $color
     * @return array{light: string|null, dark: string|null}|string|null
     */
    protected function resolveColor(array|string|null $color): array|string|null
    {
        return app(ColorResolver::class)->resolve($color);
    }

    protected function defaults(): ProgressBarDefaults
    {
        return app(ProgressBarDefaults::class);
    }
}
