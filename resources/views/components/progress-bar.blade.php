@props([
    'bar',
    'stateBinding' => null,
])

@php
    use Filament\Support\Facades\FilamentAsset;
    use Illuminate\Support\Js;
    use ManojKiran\FilamentProgressbar\FilamentProgressbarServiceProvider;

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
