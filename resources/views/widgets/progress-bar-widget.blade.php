@php
    $bar = $this->getProgressBar();
    $pollingInterval = $this->getPollingInterval();
@endphp

<x-filament-widgets::widget class="fi-wi-progressbar">
    <x-filament::section
        :heading="$this->getHeading()"
        :description="$this->getDescription()"
        :attributes="new \Illuminate\View\ComponentAttributeBag($pollingInterval ? ['wire:poll.' . $pollingInterval => ''] : [])"
    >
        <x-filament-progressbar::progress-bar :bar="$bar" />
    </x-filament::section>
</x-filament-widgets::widget>
