<?php

namespace LetoceilingCoder\MediaManager\Http\Filters;

use Illuminate\Database\Eloquent\Builder;

class FolderFilter extends AbstractFilter
{
    public const USER_ID = 'user_id';
    public const NAME = 'name';
    public const FILES = 'files';

    /**
     * @return array<string, callable>
     */
    protected function getCallbacks(): array
    {
        return [
            self::USER_ID => [$this, 'user'],
            self::NAME => [$this, 'name'],
            self::FILES => [$this, 'files'],
        ];
    }

    public function user(Builder $builder, mixed $value): void
    {
        $builder->where('user_id', $value);
    }

    public function name(Builder $builder, mixed $value): void
    {
        $builder->where('name', $value);
    }

    public function files(Builder $builder, mixed $value): void
    {
        $builder->with('files')->take((int) $value);
    }
}
