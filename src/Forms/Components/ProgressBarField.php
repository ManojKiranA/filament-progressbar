<?php

namespace ManojKiran\FilamentProgressbar\Forms\Components;

use Filament\Forms\Components\Field;
use ManojKiran\FilamentProgressbar\Concerns\ConfiguresProgressBar;

/**
 * Read-only progress display bound to form state. Pair it with `->live()`
 * fields or `afterStateUpdated()` to animate as the user types.
 */
class ProgressBarField extends Field
{
    use ConfiguresProgressBar;

    /**
     * @var view-string
     */
    protected string $view = 'filament-progressbar::forms.progress-bar-field';

    protected function setUp(): void
    {
        parent::setUp();

        $this->dehydrated(false);
    }
}
