<?php

use ManojKiran\FilamentProgressbar\Enums\ProgressBarEasing;

return [

    /*
    |--------------------------------------------------------------------------
    | Defaults applied to every progress bar
    |--------------------------------------------------------------------------
    |
    | Anything configured fluently on a bar (entry, column, field, widget or
    | the ProgressBar object itself) wins over these values.
    |
    */
    'defaults' => [
        'min' => 0,
        'max' => 100,
        'duration' => 800,
        'delay' => 0,
        'easing' => ProgressBarEasing::EaseInOutCubic->value,
        'color' => 'primary',
        'trail_color' => ['light' => 'var(--gray-200)', 'dark' => 'var(--gray-700)'],
        'animate_on_load' => true,
        'animate_on_update' => true,
        'animate_on_visible' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Presets
    |--------------------------------------------------------------------------
    |
    | Named bundles of options, applied with `->preset('name')` or the `preset`
    | prop of the Blade component. The keys are fluent ProgressBar methods; an
    | array value is spread as the method's arguments, `true` calls it without any.
    |
    */
    'presets' => [
        'ring' => ['circle' => true, 'strokeWidth' => 8, 'text' => ['{percent}%']],
        'traffic-light' => ['gradient' => ['danger', 'success']],
    ],

    /*
    |--------------------------------------------------------------------------
    | Stroke width per shape
    |--------------------------------------------------------------------------
    |
    | progressbar.js measures stroke widths in SVG viewBox units, so the value
    | is relative to the shape's size (a line is 100 units wide).
    |
    */
    'stroke_width' => [
        'line' => 4,
        'circle' => 6,
        'semicircle' => 6,
        'square' => 4,
        'path' => 2,
    ],

    /*
    |--------------------------------------------------------------------------
    | Container sizes per shape
    |--------------------------------------------------------------------------
    */
    'size' => [
        'line' => ['width' => '100%', 'height' => null],
        'circle' => ['width' => '8rem', 'height' => null],
        'semicircle' => ['width' => '12rem', 'height' => null],
        'square' => ['width' => '8rem', 'height' => null],
        'path' => ['width' => '100%', 'height' => null],
    ],

];
