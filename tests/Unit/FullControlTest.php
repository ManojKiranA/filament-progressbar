<?php

use Filament\Schemas\Schema;
use ManojKiran\FilamentProgressbar\Infolists\Components\ProgressBarEntry;
use ManojKiran\FilamentProgressbar\ProgressBar;
use ManojKiran\FilamentProgressbar\ProgressBarControl;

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

it('has no delay unless one is set', function () {
    expect(ProgressBar::make()->toArray()['delay'])->toBe(0);
});

it('sets a delay, never below zero', function () {
    expect(ProgressBar::make()->delay(250)->toArray()['delay'])->toBe(250)
        ->and(ProgressBar::make()->delay(-5)->toArray()['delay'])->toBe(0)
        ->and(ProgressBar::make()->with(['delay' => 100])->toArray()['delay'])->toBe(100);
});

it('lets animated(false) win over a delay', function () {
    expect(ProgressBar::make()->animated(false)->delay(250)->toArray()['delay'])->toBe(0);
});

it('reads the default delay from the config', function () {
    config()->set('filament-progressbar.defaults.delay', 400);

    expect(ProgressBar::make()->toArray()['delay'])->toBe(400)
        ->and(ProgressBar::make()->delay(10)->toArray()['delay'])->toBe(10);
});

it('sends a delay from the Livewire control only when given', function () {
    $sent = [];
    $control = new ProgressBarControl('upload', function (array $payload) use (&$sent) {
        $sent[] = $payload;
    });

    $control->animate(80)->animate(90, delay: 500);

    expect($sent[0])->not->toHaveKey('delay')
        ->and($sent[1]['delay'])->toBe(500);
});

it('accepts a delay on entries, columns and fields', function () {
    $entry = fullControlEntry(ProgressBarEntry::make('progress')->state(1)->delay(fn () => 120));

    expect($entry->getProgressBar()->toArray()['delay'])->toBe(120);
});

it('tweens extra values through from and to', function () {
    $config = ProgressBar::make()->tween(['width' => 2], ['width' => 10])->toArray();

    expect($config['rawOptions'])->toBe(['from' => ['width' => 2], 'to' => ['width' => 10]]);
});

it('takes a tween from an array and from closures on an entry', function () {
    expect(ProgressBar::make()->with(['tween' => [['width' => 1], ['width' => 3]]])->toArray()['rawOptions']['to'])->toBe(['width' => 3]);

    $entry = fullControlEntry(ProgressBarEntry::make('progress')->state(1)->tween(fn () => ['width' => 2], ['width' => 8]));

    expect($entry->getProgressBar()->toArray()['rawOptions'])->toBe(['from' => ['width' => 2], 'to' => ['width' => 8]]);
});

it('accepts a cubic bezier easing', function () {
    expect(ProgressBar::make()->easing([0.4, 0, 0.2, 1])->toArray()['easing'])->toBe([0.4, 0, 0.2, 1])
        ->and(ProgressBar::make()->with(['easing' => [[0.4, 0, 0.2, 1]]])->toArray()['easing'])->toBe([0.4, 0, 0.2, 1]);
});

it('accepts any string easing, for names registered in JavaScript', function () {
    expect(ProgressBar::make()->easing('snap')->toArray()['easing'])->toBe('snap');
});

it('refuses a cubic bezier that is not four numbers', function (array $bezier) {
    ProgressBar::make()->easing($bezier);
})->with([
    'too few' => [[0.4, 0, 0.2]],
    'too many' => [[0.4, 0, 0.2, 1, 1]],
    'not numbers' => [['a', 'b', 'c', 'd']],
    'not a list' => [['x1' => 0.4, 'y1' => 0, 'x2' => 0.2, 'y2' => 1]],
])->throws(InvalidArgumentException::class);

it('sends a cubic bezier from the Livewire control', function () {
    $sent = [];
    $control = new ProgressBarControl('upload', function (array $payload) use (&$sent) {
        $sent[] = $payload;
    });

    $control->animate(80, easing: [0.4, 0, 0.2, 1]);

    expect($sent[0]['easing'])->toBe([0.4, 0, 0.2, 1]);
});
