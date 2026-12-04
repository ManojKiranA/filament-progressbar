<?php

use Filament\Schemas\Schema;
use Livewire\Livewire;
use ManojKiran\FilamentProgressbar\Infolists\Components\ProgressBarEntry;
use ManojKiran\FilamentProgressbar\ProgressBar;
use ManojKiran\FilamentProgressbar\Tests\Fixtures\PollingWidget;

/**
 * An entry only knows its record once it belongs to a schema, as it does on a real page.
 */
function progressBarEntryInSchema(ProgressBarEntry $entry): ProgressBarEntry
{
    return Schema::make()->components([$entry])->getComponents()[0];
}

it('escapes the bar id so record data cannot break out of an attribute', function () {
    $html = ProgressBar::make('x" onmouseover="alert(1)')->toHtml();

    expect($html)
        ->not->toContain('onmouseover="alert(1)"')
        ->toContain('data-progressbar-id="x&quot; onmouseover=&quot;alert(1)"');
});

it('escapes extra attributes', function () {
    $html = ProgressBar::make('a')->extraAttributes(['title' => 'a"b'])->toHtml();

    expect($html)->toContain('title="a&quot;b"');
});

it('lets animated(false) win over the call order', function () {
    $first = ProgressBar::make()->animated(false)->duration(500)->toArray();
    $second = ProgressBar::make()->duration(500)->animated(false)->toArray();

    expect($first['duration'])->toBe(0)
        ->and($second['duration'])->toBe(0)
        ->and($first['animateOnLoad'])->toBeFalse();
});

it('restores the animation settings with animated(true)', function () {
    $config = ProgressBar::make()->animated(false)->animated(true)->duration(500)->toArray();

    expect($config['duration'])->toBe(500)
        ->and($config['animateOnLoad'])->toBeTrue();
});

it('renders an accessible name', function () {
    expect(ProgressBar::make('a')->label('Upload progress')->toHtml())->toContain('aria-label="Upload progress"');
});

it('resolves closures nested inside arguments', function () {
    $entry = progressBarEntryInSchema(
        ProgressBarEntry::make('progress')
            ->state(40)
            ->barColor(['light' => fn () => '#ff0000', 'dark' => fn () => '#00ff00']),
    );

    expect($entry->getProgressBar()->toArray()['color'])->toBe(['light' => '#ff0000', 'dark' => '#00ff00']);
});

it('gives the same default id on every render', function () {
    $make = fn () => progressBarEntryInSchema(ProgressBarEntry::make('progress')->state(1))->getProgressBar()->getId();

    expect($make())->toBe($make())->toStartWith('progressbar-');
});

it('polls the widget through the polling interval method', function () {
    Livewire::test(PollingWidget::class)->assertSeeHtml('wire:poll.5s');
});
