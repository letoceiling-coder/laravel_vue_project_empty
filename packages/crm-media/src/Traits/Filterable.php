<?php

namespace LetoceilingCoder\MediaManager\Traits;

use Illuminate\Database\Eloquent\Builder;
use LetoceilingCoder\MediaManager\Http\Filters\FilterInterface;

trait Filterable
{
    public function scopeFilter(Builder $builder, FilterInterface $filter): Builder
    {
        $filter->apply($builder);

        return $builder;
    }
}
