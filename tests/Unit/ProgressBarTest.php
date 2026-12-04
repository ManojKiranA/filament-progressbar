<?php

use ManojKiran\FilamentProgressbar\Enums\ProgressBarEasing;
use ManojKiran\FilamentProgressbar\Enums\ProgressBarShape;
use ManojKiran\FilamentProgressbar\ProgressBar;

it('clamps the value into the range', function () {
    expect(ProgressBar::make()->range(0, 10)->value(25)->getValue())->toBe(10)
        ->and(ProgressBar::make()->range(0, 10)->value(-5)->getValue())->toBe(0);
});

it('treats a non numeric value as the minimum', function () {
    expect(ProgressBar::make()->value('abc')->getValue())->toBe(0)
        ->and(ProgressBar::make()->value(null)->getValue())->toBe(0);
});

it('rejects a maximum that is not above the minimum', function () {
    ProgressBar::make()->range(5, 5)->getMax();
})->throws(InvalidArgumentException::class);

it('computes the fraction', function () {
    expect(ProgressBar::make()->range(0, 200)->value(50)->getFraction())->toBe(0.25);
});

it('serialises shape, easing and defaults', function () {
    $config = ProgressBar::make('upload')->circle()->easing(ProgressBarEasing::Bounce)->value(72)->toArray();

    expect($config)
        ->id->toBe('upload')
        ->shape->toBe(ProgressBarShape::Circle->value)
        ->easing->toBe(ProgressBarEasing::Bounce->value)
        ->value->toBe(72)
        ->min->toBe(0)
        ->max->toBe(100);
});

it('turns every animation off with animated(false)', function () {
    $config = ProgressBar::make()->animated(false)->toArray();

    expect($config['duration'])->toBe(0)
        ->and($config['animateOnLoad'])->toBeFalse()
        ->and($config['animateOnUpdate'])->toBeFalse();
});

it('keeps explicit colours and resolves a light and dark pair', function () {
    $config = ProgressBar::make()->color('#ff0000', '#00ff00')->toArray();

    expect($config['color'])->toBe(['light' => '#ff0000', 'dark' => '#00ff00']);
});
