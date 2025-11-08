<?php

namespace LetoceilingCoder\MediaManager\Http\Filters;

use Illuminate\Database\Eloquent\Builder;

interface FilterInterface
{
    public function apply(Builder $builder): void;
}
