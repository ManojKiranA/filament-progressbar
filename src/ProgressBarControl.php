<?php

namespace ManojKiran\FilamentProgressbar;

use Closure;
use ManojKiran\FilamentProgressbar\Enums\ProgressBarEasing;

/**
 * Chainable remote control for one rendered bar, addressed by its id. Every call
 * becomes a browser event that the Alpine component acts on, so the same actions
 * exist in PHP (here) and in JavaScript (`FilamentProgressbar.get(id)`).
 *
 * ```php
 * $this->progressBar('upload')->reset()->animate(90, duration: 2000)->text('Almost there');
 * ```
 */
class ProgressBarControl
{
    /**
     * @param  Closure(array<string, mixed>): void  $dispatcher  Sends the payload to the browser (a Livewire `dispatch`).
     */
    public function __construct(
        protected string $id,
        protected Closure $dispatcher,
    ) {}

    /**
     * @param  int|null  $delay  Milliseconds to wait before the animation starts.
     */
    public function animate(float|int $value, ?int $duration = null, ProgressBarEasing|string|null $easing = null, ?int $delay = null): static
    {
        return $this->send('animate', [
            'value' => $value,
            'duration' => $duration,
            'easing' => $easing instanceof ProgressBarEasing ? $easing->value : $easing,
            ...($delay === null ? [] : ['delay' => max(0, $delay)]),
        ]);
    }

    public function set(float|int $value): static
    {
        return $this->send('set', ['value' => $value]);
    }

    public function reset(): static
    {
        return $this->send('reset');
    }

    public function stop(): static
    {
        return $this->send('stop');
    }

    public function pause(): static
    {
        return $this->send('pause');
    }

    public function resume(): static
    {
        return $this->send('resume');
    }

    public function text(string $text): static
    {
        return $this->send('text', ['text' => $text]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function send(string $action, array $payload = []): static
    {
        ($this->dispatcher)(['id' => $this->id, 'action' => $action, ...$payload]);

        return $this;
    }
}
