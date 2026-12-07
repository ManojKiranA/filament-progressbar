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

it('has a namespace that matches the folder of every class', function () {
    $src = dirname(__DIR__, 2).'/src';

    $wrong = collect((new Finder)->files()->in($src)->name('*.php'))
        ->filter(function ($file) {
            if (! preg_match('/^namespace\s+([^;]+);/m', $file->getContents(), $m)) {
                return true;
            }
            $folder = trim(str_replace('/', '\\', $file->getRelativePath()), '\\');

            return $m[1] !== 'ManojKiran\FilamentProgressbar'.($folder === '' ? '' : '\\'.$folder);
        })
        ->map(fn ($file) => $file->getRelativePathname())->values()->all();

    expect($wrong)->toBe([]);
});

it('keeps every enum under Enums', function () {
    $stray = collect((new Finder)->files()->in(dirname(__DIR__, 2).'/src')->name('*.php'))
        ->filter(fn ($file) => preg_match('/^(final\s+)?enum\s+\w+/m', $file->getContents())
            && ! str_starts_with($file->getRelativePathname(), 'Enums'.DIRECTORY_SEPARATOR))
        ->map(fn ($file) => $file->getRelativePathname())->values()->all();

    expect($stray)->toBe([]);
});

arch('no debugging calls are left behind')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->not->toBeUsed();
