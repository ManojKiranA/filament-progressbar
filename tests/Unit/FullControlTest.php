<?php

use Filament\Schemas\Schema;
use ManojKiran\FilamentProgressbar\Infolists\Components\ProgressBarEntry;
use ManojKiran\FilamentProgressbar\ProgressBar;

/**
 * An entry only knows its record once it belongs to a schema, as it does on a real page.
 */
function fullControlEntry(ProgressBarEntry $entry): ProgressBarEntry
{
    return Schema::make()->components([$entry])->getComponents()[0];
}

it('keeps raw options out of the payload until some are set', function () {
    expect(ProgressBar::make()->toArray()['rawOptions'])->toBeNull();
});

it('merges raw options deeply, later calls winning', function () {
    $config = ProgressBar::make()
        ->rawOptions(['warnings' => true, 'text' => ['className' => 'a', 'autoStyleContainer' => false]])
        ->rawOptions(['text' => ['className' => 'b']])
        ->toArray();

    expect($config['rawOptions'])->toBe(['warnings' => true, 'text' => ['className' => 'b', 'autoStyleContainer' => false]]);
});

it('takes raw options from an array or a preset', function () {
    expect(ProgressBar::make()->with(['rawOptions' => ['warnings' => true]])->toArray()['rawOptions'])->toBe(['warnings' => true]);
});

it('sends raw options to the browser in the rendered config', function () {
    expect(ProgressBar::make('raw')->rawOptions(['warnings' => true])->toHtml())->toContain('warnings');
});

it('resolves closures inside raw options on an entry', function () {
    $entry = fullControlEntry(ProgressBarEntry::make('progress')->state(1)->rawOptions(['svgStyle' => ['height' => fn () => '10px']]));

    expect($entry->getProgressBar()->toArray()['rawOptions'])->toBe(['svgStyle' => ['height' => '10px']]);
});
