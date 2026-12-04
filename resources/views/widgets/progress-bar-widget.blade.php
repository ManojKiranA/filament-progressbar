@php
    $bar = $this->getProgressBar();
    $pollingInterval = $this->getPollingInterval();
@endphp

<x-filament-widgets::widget class="fi-wi-progressbar">
    <x-filament::section
        :heading="$this->getHeading()"
        :description="$this->getDescription()"
    >
        <div @if ($pollingInterval) wire:poll.{{ $pollingInterval }} @endif>
            <x-filament-progressbar::progress-bar :bar="$bar" />
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
