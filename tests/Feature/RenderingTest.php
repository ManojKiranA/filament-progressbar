<?php

use Filament\Forms\Components\Field;
use Filament\Infolists\Components\Entry;
use Filament\Support\Components\Contracts\HasEmbeddedView;
use Filament\Support\Facades\FilamentAsset;
use Filament\Tables\Columns\Column;
use ManojKiran\FilamentProgressbar\Forms\Components\ProgressBarField;
use ManojKiran\FilamentProgressbar\Infolists\Components\ProgressBarEntry;
use ManojKiran\FilamentProgressbar\ProgressBar;
use ManojKiran\FilamentProgressbar\Tables\Columns\ProgressBarColumn;

it('renders the Blade component with its Alpine config', function () {
    $html = ProgressBar::make('upload')->circle()->value(72)->toHtml();

    expect($html)
        ->toContain('role="progressbar"')
        ->toContain('data-progressbar-id="upload"')
        ->toContain('data-progressbar-value="72"')
        ->toContain('x-load')
        ->toContain('progressBarComponent(');
});

it('renders through the anonymous component tag', function () {
    $html = Blade::render('<x-filament-progressbar::progress-bar :bar="$bar" />', [
        'bar' => ProgressBar::make('tag')->value(10),
    ]);

    expect($html)->toContain('data-progressbar-id="tag"');
});

it('registers the Alpine asset', function () {
    $src = FilamentAsset::getAlpineComponentSrc('progressbar', 'manojkiran/filament-progressbar');

    expect($src)->toBeString()->not->toBeEmpty();
});

it('exposes the integrations as Filament classes', function () {
    expect(ProgressBarEntry::class)->toExtend(Entry::class)
        ->and(ProgressBarColumn::class)->toExtend(Column::class)
        ->and(ProgressBarField::class)->toExtend(Field::class)
        ->and(is_subclass_of(ProgressBarEntry::class, HasEmbeddedView::class))->toBeTrue()
        ->and(is_subclass_of(ProgressBarColumn::class, HasEmbeddedView::class))->toBeTrue();
});
