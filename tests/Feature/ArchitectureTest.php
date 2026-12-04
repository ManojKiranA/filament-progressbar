<?php

arch('enums live in Enums')
    ->expect('ManojKiran\FilamentProgressbar\Enums')
    ->toBeEnums();

arch('concerns are traits')
    ->expect('ManojKiran\FilamentProgressbar\Concerns')
    ->toBeTraits();

arch('no debugging calls are left behind')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->not->toBeUsed();
