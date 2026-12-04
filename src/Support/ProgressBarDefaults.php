<?php

namespace ManojKiran\FilamentProgressbar\Support;

use ManojKiran\FilamentProgressbar\Enums\ProgressBarShape;

/**
 * The one place that reads `config/filament-progressbar.php`, so a bar never
 * touches `config()` itself.
 */
class ProgressBarDefaults
{
    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return config('filament-progressbar.defaults', []);
    }

    public function get(string $key, mixed $fallback = null): mixed
    {
        return config("filament-progressbar.defaults.{$key}", $fallback);
    }

    public function strokeWidth(ProgressBarShape $shape): int|float
    {
        return config("filament-progressbar.stroke_width.{$shape->value}", 4);
    }

    /**
     * @return array{width?: string|null, height?: string|null}
     */
    public function size(ProgressBarShape $shape): array
    {
        return config("filament-progressbar.size.{$shape->value}", []);
    }

    /**
     * A named preset: the same keys `ProgressBar::with()` accepts.
     *
     * @return array<string, mixed>
     */
    public function preset(string $name): array
    {
        $preset = config("filament-progressbar.presets.{$name}");

        if (! is_array($preset)) {
            throw new \InvalidArgumentException("Progress bar preset [{$name}] is not defined in config/filament-progressbar.php.");
        }

        return $preset;
    }
}
