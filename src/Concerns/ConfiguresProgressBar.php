<?php

namespace ManojKiran\FilamentProgressbar\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Model;
use ManojKiran\FilamentProgressbar\Enums\ProgressBarEasing;
use ManojKiran\FilamentProgressbar\Enums\ProgressBarShape;
use ManojKiran\FilamentProgressbar\ProgressBar;

/**
 * The full {@see ProgressBar} fluent API for Filament components (entries,
 * columns, fields). Every argument may be a Closure, resolved through the
 * component's `evaluate()` so it can read `$record`, `$state`, `$get`, etc.
 *
 * Calls are recorded and replayed on a fresh ProgressBar by
 * {@see self::buildProgressBar()}, keeping the component the single source
 * of truth and the ProgressBar object a plain value object.
 */
trait ConfiguresProgressBar
{
    /**
     * @var list<array{0: string, 1: array<int|string, mixed>}>
     */
    protected array $progressBarCalls = [];

    /**
     * @param  array<int|string, mixed>  $arguments
     */
    protected function recordProgressBarCall(string $method, array $arguments): static
    {
        $this->progressBarCalls[] = [$method, $arguments];

        return $this;
    }

    public function shape(ProgressBarShape|string|Closure $shape): static
    {
        return $this->recordProgressBarCall('shape', [$shape]);
    }

    public function line(): static
    {
        return $this->recordProgressBarCall('line', []);
    }

    public function circle(): static
    {
        return $this->recordProgressBarCall('circle', []);
    }

    public function semiCircle(): static
    {
        return $this->recordProgressBarCall('semiCircle', []);
    }

    public function square(): static
    {
        return $this->recordProgressBarCall('square', []);
    }

    public function svgPath(string|Closure $d, string|Closure $viewBox = '0 0 100 100', string|Closure $lineCap = 'round'): static
    {
        return $this->recordProgressBarCall('svgPath', [$d, $viewBox, $lineCap]);
    }

    public function barMin(float|int|Closure $min): static
    {
        return $this->recordProgressBarCall('min', [$min]);
    }

    public function barMax(float|int|Closure $max): static
    {
        return $this->recordProgressBarCall('max', [$max]);
    }

    public function range(float|int|Closure $min, float|int|Closure $max): static
    {
        return $this->recordProgressBarCall('range', [$min, $max]);
    }

    public function fractional(): static
    {
        return $this->recordProgressBarCall('fractional', []);
    }

    public function startFrom(float|int|Closure|null $value): static
    {
        return $this->recordProgressBarCall('startFrom', [$value]);
    }

    /**
     * @param  array{light: string|null, dark: string|null}|string|Closure|null  $color
     * @param  array{light: string|null, dark: string|null}|string|Closure|null  $dark
     */
    public function barColor(array|string|Closure|null $color, array|string|Closure|null $dark = null): static
    {
        return $this->recordProgressBarCall('color', [$color, $dark]);
    }

    /**
     * @param  array{light: string|null, dark: string|null}|string|Closure|null  $color
     * @param  array{light: string|null, dark: string|null}|string|Closure|null  $dark
     */
    public function trailColor(array|string|Closure|null $color, array|string|Closure|null $dark = null): static
    {
        return $this->recordProgressBarCall('trailColor', [$color, $dark]);
    }

    /**
     * @param  array{light: string|null, dark: string|null}|string|Closure|null  $color
     * @param  array{light: string|null, dark: string|null}|string|Closure|null  $dark
     */
    public function barFill(array|string|Closure|null $color, array|string|Closure|null $dark = null): static
    {
        return $this->recordProgressBarCall('fill', [$color, $dark]);
    }

    /**
     * @param  array{light: string|null, dark: string|null}|string|Closure  $from
     * @param  array{light: string|null, dark: string|null}|string|Closure  $to
     */
    public function gradient(array|string|Closure $from, array|string|Closure $to): static
    {
        return $this->recordProgressBarCall('gradient', [$from, $to]);
    }

    public function strokeWidth(float|int|Closure $width): static
    {
        return $this->recordProgressBarCall('strokeWidth', [$width]);
    }

    public function trailWidth(float|int|Closure|null $width): static
    {
        return $this->recordProgressBarCall('trailWidth', [$width]);
    }

    /**
     * @param  ProgressBarEasing|string|array{0: float|int, 1: float|int, 2: float|int, 3: float|int}|Closure  $easing
     */
    public function easing(ProgressBarEasing|string|array|Closure $easing): static
    {
        return $this->recordProgressBarCall('easing', [$easing]);
    }

    public function duration(int|Closure $milliseconds): static
    {
        return $this->recordProgressBarCall('duration', [$milliseconds]);
    }

    public function delay(int|Closure $milliseconds): static
    {
        return $this->recordProgressBarCall('delay', [$milliseconds]);
    }

    public function animateOnLoad(bool|Closure $condition = true): static
    {
        return $this->recordProgressBarCall('animateOnLoad', [$condition]);
    }

    public function animateOnUpdate(bool|Closure $condition = true): static
    {
        return $this->recordProgressBarCall('animateOnUpdate', [$condition]);
    }

    public function animateOnVisible(bool|Closure $condition = true): static
    {
        return $this->recordProgressBarCall('animateOnVisible', [$condition]);
    }

    public function animated(bool|Closure $condition = true): static
    {
        return $this->recordProgressBarCall('animated', [$condition]);
    }

    /**
     * @param  array<string, mixed>|Closure|null  $style
     */
    public function barText(
        string|Closure $template = '{percent}%',
        int|Closure $precision = 0,
        bool|Closure|null $followColor = null,
        array|Closure|null $style = null,
        string|Closure $className = 'fi-progressbar-text',
        bool|Closure $autoStyleContainer = true,
        bool|Closure|null $alignToBottom = null,
    ): static {
        return $this->recordProgressBarCall('text', [$template, $precision, $followColor, $style, $className, $autoStyleContainer, $alignToBottom]);
    }

    public function withoutBarText(): static
    {
        return $this->recordProgressBarCall('withoutText', []);
    }

    /**
     * @param  array<string, string|int|null>|Closure|null  $style
     */
    public function svgStyle(array|Closure|null $style): static
    {
        return $this->recordProgressBarCall('svgStyle', [$style]);
    }

    public function size(string|Closure|null $width = null, string|Closure|null $height = null): static
    {
        return $this->recordProgressBarCall('size', [$width, $height]);
    }

    /**
     * @param  array<string, mixed>|Closure  $options  Plain data merged over the progressbar.js options.
     */
    public function rawOptions(array|Closure $options): static
    {
        return $this->recordProgressBarCall('rawOptions', [$options]);
    }

    /**
     * @param  array<string, string|int|float>|Closure  $from
     * @param  array<string, string|int|float>|Closure  $to
     */
    public function tween(array|Closure $from, array|Closure $to): static
    {
        return $this->recordProgressBarCall('tween', [$from, $to]);
    }

    public function barId(string|Closure $id): static
    {
        return $this->recordProgressBarCall('id', [$id]);
    }

    public function barLabel(string|Closure|null $label): static
    {
        return $this->recordProgressBarCall('label', [$label]);
    }

    /**
     * Builds the bar from the recorded calls. A caller that already holds the
     * state passes it in, so it is not resolved twice per render.
     */
    protected function buildProgressBar(float|int|string|null $value): ProgressBar
    {
        $bar = ProgressBar::make($this->getDefaultProgressBarId());

        foreach ($this->progressBarCalls as [$method, $arguments]) {
            $bar->{$method}(...array_map($this->evaluateProgressBarArgument(...), $arguments));
        }

        return $bar->value($value);
    }

    /**
     * Closures are resolved at any depth, so `barColor(['light' => fn () => ...])` works.
     */
    protected function evaluateProgressBarArgument(mixed $argument): mixed
    {
        if ($argument instanceof Closure) {
            return $this->evaluate($argument);
        }

        if (is_array($argument)) {
            return array_map($this->evaluateProgressBarArgument(...), $argument);
        }

        return $argument;
    }

    /**
     * A stable id (same component and record give the same id on every render), so
     * `FilamentProgressbar.get($id)` keeps working after Livewire re-renders. Set
     * `barId()` to choose it yourself.
     */
    protected function getDefaultProgressBarId(): string
    {
        $record = method_exists($this, 'getRecord') ? $this->getRecord() : null;

        $key = $record instanceof Model ? $record->getKey() : null;

        $path = method_exists($this, 'getStatePath') ? $this->getStatePath() : $this->getName();

        return 'progressbar-'.substr(md5(implode('|', [static::class, $path, (string) $key])), 0, 10);
    }

    public function getProgressBar(): ProgressBar
    {
        return $this->buildProgressBar($this->getState());
    }
}
