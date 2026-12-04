<?php

namespace ManojKiran\FilamentProgressbar\Support;

use Filament\Support\Facades\FilamentColor;

/**
 * Turns what a developer writes (a Filament colour name, `name:600`, any CSS
 * colour, or a light and dark pair) into what the browser can use.
 */
class ColorResolver
{
    /**
     * @param  array{light?: string|null, dark?: string|null}|string|null  $color
     * @return array{light: string|null, dark: string|null}|string|null
     */
    public function resolve(array|string|null $color): array|string|null
    {
        if (is_array($color)) {
            return [
                'light' => $this->resolve($color['light'] ?? null),
                'dark' => $this->resolve($color['dark'] ?? $color['light'] ?? null),
            ];
        }

        if ($color === null || $color === '') {
            return null;
        }

        if (preg_match('/^([a-z][a-z0-9-]*?)(?::(\d{2,3}))?$/i', $color, $matches) === 1
            && array_key_exists($matches[1], FilamentColor::getColors())) {
            return 'var(--'.$matches[1].'-'.($matches[2] ?? '500').')';
        }

        return $color;
    }
}
