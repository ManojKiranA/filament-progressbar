<?php

namespace ManojKiran\FilamentProgressbar\Concerns;

use ManojKiran\FilamentProgressbar\Enums\ProgressBarEasing;
use ManojKiran\FilamentProgressbar\ProgressBarControl;

/**
 * Drive any rendered progress bar from a Livewire component (page, widget,
 * resource page...) by its id: `$this->progressBar('upload')->animate(75)`.
 * The older one-call helpers (`animateProgressBar()` and friends) stay.
 */
trait ControlsProgressBars
{
    /**
     * A chainable control for the bar with this id.
     */
    protected function progressBar(string $id): ProgressBarControl
    {
        return new ProgressBarControl(
            $id,
            fn (array $payload) => $this->dispatch('filament-progressbar', ...$payload),
        );
    }

    /**
     * @param  ProgressBarEasing|string|array{0: float|int, 1: float|int, 2: float|int, 3: float|int}|null  $easing
     */
    public function animateProgressBar(string $id, float|int $value, ?int $duration = null, ProgressBarEasing|string|array|null $easing = null, ?int $delay = null): void
    {
        $this->progressBar($id)->animate($value, $duration, $easing, $delay);
    }

    public function setProgressBar(string $id, float|int $value): void
    {
        $this->progressBar($id)->set($value);
    }

    public function resetProgressBar(string $id): void
    {
        $this->progressBar($id)->reset();
    }

    public function stopProgressBar(string $id): void
    {
        $this->progressBar($id)->stop();
    }

    public function pauseProgressBar(string $id): void
    {
        $this->progressBar($id)->pause();
    }

    public function resumeProgressBar(string $id): void
    {
        $this->progressBar($id)->resume();
    }

    public function setProgressBarText(string $id, string $text): void
    {
        $this->progressBar($id)->text($text);
    }
}
