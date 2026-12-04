<?php

namespace ManojKiran\FilamentProgressbar\Widgets;

use Filament\Widgets\Widget;
use Illuminate\Contracts\Support\Htmlable;
use ManojKiran\FilamentProgressbar\ProgressBar;

/**
 * Dashboard widget showing one {@see ProgressBar}. Extend it and implement
 * {@see self::getProgressBar()}; the bar re-animates whenever Livewire
 * refreshes the widget (override {@see self::getPollingInterval()} to refresh
 * automatically, for example `return '5s';`).
 */
abstract class ProgressBarWidget extends Widget
{
    /**
     * @var view-string
     */
    protected string $view = 'filament-progressbar::widgets.progress-bar-widget';

    abstract public function getProgressBar(): ProgressBar;

    public function getHeading(): string|Htmlable|null
    {
        return null;
    }

    public function getDescription(): string|Htmlable|null
    {
        return null;
    }

    public function getPollingInterval(): ?string
    {
        return null;
    }
}
