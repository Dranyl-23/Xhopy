<?php

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;

arch('application does not leave debug calls in source')
    ->expect(['dd', 'dump', 'ray', 'var_dump', 'print_r'])
    ->not->toBeUsed();

arch('strict security preset')
    ->preset()
    ->security();

arch('domain models extend eloquent model')
    ->expect('App\Domain\*\Models')
    ->toExtend(Model::class);

arch('domain enums are strict enums')
    ->expect('App\Domain\*\Enums')
    ->toBeEnums();

arch('http requests extend laravel form request')
    ->expect('App\Http\Requests')
    ->toExtend(FormRequest::class);
