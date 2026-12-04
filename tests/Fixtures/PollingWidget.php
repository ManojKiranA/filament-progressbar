<?php

namespace ManojKiran\FilamentProgressbar\Tests\Fixtures;

use ManojKiran\FilamentProgressbar\ProgressBar;
use ManojKiran\FilamentProgressbar\Widgets\ProgressBarWidget;

class PollingWidget extends ProgressBarWidget
{
    public function getProgressBar(): ProgressBar
    {
        return ProgressBar::make('polling')->value(30);
    }

    public function getPollingInterval(): ?string
    {
        return '5s';
    }
}
