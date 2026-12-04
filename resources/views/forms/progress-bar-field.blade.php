@php
    $statePath = $getStatePath();
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <x-filament-progressbar::progress-bar
        :bar="$getProgressBar()"
        :state-binding="$field->applyStateBindingModifiers('$wire.$entangle(\'' . $statePath . '\')')"
    />
</x-dynamic-component>
