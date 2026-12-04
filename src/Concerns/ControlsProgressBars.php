<?php

namespace ManojKiran\FilamentProgressbar\Concerns;

use ManojKiran\FilamentProgressbar\Enums\ProgressBarEasing;

/**
 * Drive any rendered progress bar from a Livewire component (page, widget,
 * resource page...) by its id: `$this->animateProgressBar('upload', 75)`.
 */
trait ControlsProgressBars
{
    public function animateProgressBar(string $id, float | int $value, ?int $duration = null, ProgressBarEasing | string | null $easing = null): void
    {
        $this->dispatchProgressBarAction($id, 'animate', [
            'value' => $value,
            'duration' => $duration,
            'easing' => $easing instanceof ProgressBarEasing ? $easing->value : $easing,
        ]);
    }

    public function setProgressBar(string $id, float | int $value): void
    {
        $this->dispatchProgressBarAction($id, 'set', ['value' => $value]);
    }

    public function resetProgressBar(string $id): void
    {
        $this->dispatchProgressBarAction($id, 'reset');
    }

    public function stopProgressBar(string $id): void
    {
        $this->dispatchProgressBarAction($id, 'stop');
    }

    public function pauseProgressBar(string $id): void
    {
        $this->dispatchProgressBarAction($id, 'pause');
    }

    public function resumeProgressBar(string $id): void
    {
        $this->dispatchProgressBarAction($id, 'resume');
    }

    public function setProgressBarText(string $id, string $text): void
    {
        $this->dispatchProgressBarAction($id, 'text', ['text' => $text]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function dispatchProgressBarAction(string $id, string $action, array $payload = []): void
    {
        $this->dispatch('filament-progressbar', ...['id' => $id, 'action' => $action, ...$payload]);
    }
}
