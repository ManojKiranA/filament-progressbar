<?php

use Symfony\Component\Finder\Finder;

arch('enums live in Enums')
    ->expect('ManojKiran\FilamentProgressbar\Enums')
    ->toBeEnums();

arch('concerns are traits')
    ->expect('ManojKiran\FilamentProgressbar\Concerns')
    ->toBeTraits();

it('uses Filament methods, not static properties', function () {
    $properties = ['navigationIcon', 'navigationGroup', 'navigationLabel', 'navigationSort', 'modelLabel',
        'pluralModelLabel', 'recordTitleAttribute', 'isDiscovered', 'slug', 'routePath', 'title', 'heading',
        'icon', 'sort', 'pollingInterval'];

    $found = collect((new Finder)->files()->in(dirname(__DIR__, 2).'/src')->name('*.php'))
        ->flatMap(function ($file) use ($properties) {
            preg_match_all('/^\s*(?:public|protected|private)(?: static)? [^=;(]*\$(\w+)/m', $file->getContents(), $matches);

            return collect($matches[1])->intersect($properties)
                ->map(fn ($name) => $file->getRelativePathname().' $'.$name);
        })->values()->all();

    expect($found)->toBe([]);
});

arch('no debugging calls are left behind')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->not->toBeUsed();
