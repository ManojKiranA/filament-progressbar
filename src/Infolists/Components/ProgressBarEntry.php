<?php

namespace ManojKiran\FilamentProgressbar\Infolists\Components;

use Filament\Infolists\Components\Entry;
use Filament\Support\Components\Contracts\HasEmbeddedView;
use ManojKiran\FilamentProgressbar\Concerns\ConfiguresProgressBar;

class ProgressBarEntry extends Entry implements HasEmbeddedView
{
    use ConfiguresProgressBar;

    public function toEmbeddedHtml(): string
    {
        $state = $this->getState();

        if (! is_numeric($state)) {
            $placeholder = $this->getPlaceholder();

            return $this->wrapEmbeddedHtml(
                filled($placeholder) ? '<p class="fi-in-placeholder">'.e($placeholder).'</p>' : '',
            );
        }

        $html = view('filament-progressbar::components.progress-bar', [
            'bar' => $this->buildProgressBar($state),
            'attributes' => $this->getExtraAttributeBag()->class(['fi-in-progressbar']),
        ])->render();

        return $this->wrapEmbeddedHtml($html);
    }
}
