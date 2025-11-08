<?php

namespace LetoceilingCoder\MediaManager\Traits;

use Illuminate\Database\Eloquent\Builder;
use LetoceilingCoder\MediaManager\Scopes\UserScope;

trait HasUserScope
{
    protected static function bootHasUserScope(): void
    {
        static::addGlobalScope(new UserScope);

        static::creating(function ($model) {
            if (auth()->check() && !$model->user_id) {
                $model->user_id = auth()->id();
            }
        });
    }

    public static function withoutUserScope(): Builder
    {
        return static::withoutGlobalScope(UserScope::class);
    }

    public static function forUser(int|string $userId): Builder
    {
        return static::withoutGlobalScope(UserScope::class)
            ->where(static::getTableName() . '.user_id', $userId);
    }

    public static function allUsers(): Builder
    {
        return static::withoutGlobalScope(UserScope::class);
    }

    protected static function getTableName(): string
    {
        return (new static)->getTable();
    }
}
