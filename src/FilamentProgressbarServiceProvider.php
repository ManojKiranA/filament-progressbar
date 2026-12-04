<?php

namespace ManojKiran\FilamentProgressbar;

use Filament\Support\Assets\AlpineComponent;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class FilamentProgressbarServiceProvider extends ServiceProvider
{
    public const PACKAGE = 'manojkiran/filament-progressbar';

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/filament-progressbar.php', 'filament-progressbar');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'filament-progressbar');

        Blade::anonymousComponentPath(__DIR__ . '/../resources/views/components', 'filament-progressbar');

        FilamentAsset::register([
            AlpineComponent::make('progressbar', __DIR__ . '/../resources/dist/components/progressbar.js'),
        ], self::PACKAGE);

        $this->publishes([
            __DIR__ . '/../config/filament-progressbar.php' => config_path('filament-progressbar.php'),
        ], 'filament-progressbar-config');

        $this->publishes([
            __DIR__ . '/../resources/views' => resource_path('views/vendor/filament-progressbar'),
        ], 'filament-progressbar-views');
    }
}
