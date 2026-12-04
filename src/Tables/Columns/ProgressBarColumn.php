<?php

namespace ManojKiran\FilamentProgressbar\Tables\Columns;

use Filament\Support\Components\Contracts\HasEmbeddedView;
use Filament\Tables\Columns\Column;
use ManojKiran\FilamentProgressbar\Concerns\ConfiguresProgressBar;

class ProgressBarColumn extends Column implements HasEmbeddedView
{
    use ConfiguresProgressBar;

    public function toEmbeddedHtml(): string
    {
        $state = $this->getState();

        if (! is_numeric($state)) {
            $placeholder = $this->getPlaceholder();

            return '<div class="fi-ta-progressbar">'.(filled($placeholder) ? '<p class="fi-ta-placeholder">'.e($placeholder).'</p>' : '').'</div>';
        }

        return view('filament-progressbar::components.progress-bar', [
            'bar' => $this->buildProgressBar($state),
            'attributes' => $this->getExtraAttributeBag()->class(['fi-ta-progressbar']),
        ])->render();
    }
}
