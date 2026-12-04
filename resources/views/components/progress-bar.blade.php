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

<div
    {{
        $attributes
            ->merge($bar->getExtraAttributes(), escape: false)
            ->class(['fi-progressbar'])
            ->merge([
                'role' => 'progressbar',
                'aria-valuemin' => $config['min'],
                'aria-valuemax' => $config['max'],
                'aria-valuenow' => $config['value'],
                'data-progressbar-id' => $config['id'],
                'data-progressbar-value' => $stateBinding ? null : $config['value'],
                'x-load' => true,
                'x-load-src' => FilamentAsset::getAlpineComponentSrc('progressbar', FilamentProgressbarServiceProvider::PACKAGE),
                'x-data' => 'progressBarComponent(' . $bindings . ')',
            ], escape: false)
    }}
>
    <div
        x-ref="container"
        wire:ignore
        style="{{ $bar->getContainerStyle() }}"
    ></div>
</div>
