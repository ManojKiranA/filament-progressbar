{{--
    Either pass a built bar:   <x-filament-progressbar::progress-bar :bar="$bar" />
    or describe it in place:   <x-filament-progressbar::progress-bar :value="72" shape="circle" color="success" preset="ring" :options="['range' => [0, 10]]" />
--}}
@props([
    'bar' => null,
    'stateBinding' => null,
    'value' => null,
    'shape' => null,
    'preset' => null,
    'color' => null,
    'min' => null,
    'max' => null,
    'label' => null,
    'options' => [],
])

@php
    use Filament\Support\Facades\FilamentAsset;
    use Illuminate\Support\Js;
    use ManojKiran\FilamentProgressbar\FilamentProgressbarServiceProvider;
    use ManojKiran\FilamentProgressbar\ProgressBar;

    if (! $bar instanceof ProgressBar) {
        $bar = ProgressBar::make();

        $preset !== null && $bar->preset($preset);
        $shape !== null && $bar->shape($shape);
        $color !== null && $bar->color($color);
        $min !== null && $bar->min($min);
        $max !== null && $bar->max($max);
        $label !== null && $bar->label($label);

        $bar->with($options);

        $value !== null && $bar->value($value);
    }

    $config = $bar->toArray();

    $bindings = '{ config: ' . Js::from($config) . ($stateBinding ? ', state: ' . $stateBinding : '') . ' }';
@endphp

{{-- Only `x-data` is merged unescaped (Js::from already makes it safe); every other value, including
     the bar id and extra attributes, is escaped so record data can never break out of an attribute. --}}
<div
    {{
        $attributes
            ->merge($bar->getExtraAttributes())
            ->class(['fi-progressbar'])
            ->merge([
                'role' => 'progressbar',
                'aria-label' => $bar->getLabel(),
                'aria-valuemin' => $config['min'],
                'aria-valuemax' => $config['max'],
                'aria-valuenow' => $config['value'],
                'data-progressbar-id' => $config['id'],
                'data-progressbar-value' => $stateBinding ? null : $config['value'],
                'x-load' => true,
                'x-load-src' => FilamentAsset::getAlpineComponentSrc('progressbar', FilamentProgressbarServiceProvider::PACKAGE),
            ])
            ->merge(['x-data' => 'progressBarComponent(' . $bindings . ')'], escape: false)
    }}
>
    <div
        x-ref="container"
        wire:ignore
        style="{{ $bar->getContainerStyle() }}"
    ></div>
</div>
