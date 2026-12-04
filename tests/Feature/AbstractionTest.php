<?php

use Illuminate\Support\Facades\Blade;
use ManojKiran\FilamentProgressbar\Enums\ProgressBarEasing;
use ManojKiran\FilamentProgressbar\ProgressBar;
use ManojKiran\FilamentProgressbar\ProgressBarControl;
use ManojKiran\FilamentProgressbar\Support\ColorResolver;

it('configures a bar from an array', function () {
    $config = ProgressBar::make()->with([
        'circle' => true,
        'range' => [0, 10],
        'gradient' => ['danger', 'success'],
        'color' => ['light' => '#111', 'dark' => '#eee'],
        'strokeWidth' => 9,
        'text' => false,
    ])->value(5)->toArray();

    expect($config)
        ->shape->toBe('circle')
        ->min->toBe(0)
        ->max->toBe(10)
        ->strokeWidth->toBe(9)
        ->color->toBe(['light' => '#111', 'dark' => '#eee'])
        ->text->toBeNull();
});

it('refuses an option that is not a fluent setting', function () {
    ProgressBar::make()->with(['toHtml' => true]);
})->throws(InvalidArgumentException::class);

it('applies a preset from the config', function () {
    config()->set('filament-progressbar.presets.big', ['circle' => true, 'strokeWidth' => 12]);

    $config = ProgressBar::make()->preset('big')->toArray();

    expect($config['shape'])->toBe('circle')->and($config['strokeWidth'])->toBe(12);
});

it('refuses an unknown preset', function () {
    ProgressBar::make()->preset('missing');
})->throws(InvalidArgumentException::class);

it('renders Blade props into the Alpine config', function () {
    $html = Blade::render('<x-filament-progressbar::progress-bar :value="72" shape="circle" :options="[\'range\' => [0, 200]]" label="Disk" />');

    expect($html)
        ->toContain('data-progressbar-value="72"')
        ->toContain('aria-valuemax="200"')
        ->toContain('aria-label="Disk"')
        ->toMatch('/shape.{1,20}circle/');
});

it('keeps working with a built bar', function () {
    $html = Blade::render('<x-filament-progressbar::progress-bar :bar="$bar" />', ['bar' => ProgressBar::make('built')->value(5)]);

    expect($html)->toContain('data-progressbar-id="built"');
});

it('chains runtime actions on a control', function () {
    $sent = [];
    $control = new ProgressBarControl('upload', function (array $payload) use (&$sent) {
        $sent[] = $payload;
    });

    $control->reset()->animate(90, 2000, ProgressBarEasing::Bounce)->text('Almost');

    expect($sent)->toBe([
        ['id' => 'upload', 'action' => 'reset'],
        ['id' => 'upload', 'action' => 'animate', 'value' => 90, 'duration' => 2000, 'easing' => ProgressBarEasing::Bounce->value],
        ['id' => 'upload', 'action' => 'text', 'text' => 'Almost'],
    ]);
});

it('resolves Filament colour names and shades', function () {
    $resolver = new ColorResolver;

    expect($resolver->resolve('primary'))->toBe('var(--primary-500)')
        ->and($resolver->resolve('danger:700'))->toBe('var(--danger-700)')
        ->and($resolver->resolve('#abc'))->toBe('#abc')
        ->and($resolver->resolve(null))->toBeNull()
        ->and($resolver->resolve(['light' => 'success']))->toBe(['light' => 'var(--success-500)', 'dark' => 'var(--success-500)']);
});
