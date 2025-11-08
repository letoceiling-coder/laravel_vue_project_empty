<?php

namespace LetoceilingCoder\MediaManager\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use LetoceilingCoder\MediaManager\Traits\Filterable;
use LetoceilingCoder\MediaManager\Traits\HasUserScope;

class Folder extends Model
{
    use Filterable;
    use HasUserScope;

    protected $fillable = [
        'name',
        'slug',
        'src',
        'parent_id',
        'position',
        'protected',
        'is_trash',
    ];

    protected $with = ['files'];

    protected $appends = ['filesCount'];

    protected $casts = [
        'parent_id' => 'int',
        'position' => 'int',
        'protected' => 'boolean',
        'is_trash' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id', 'id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id', 'id')
            ->orderBy('position')
            ->orderBy('id');
    }

    public function user(): BelongsTo
    {
        $userModel = config('media.user_model');
        $userModel = ltrim($userModel, '\\');

        return $this->belongsTo($userModel, 'user_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(Media::class, 'folder_id', 'id')
            ->orderBy('created_at', 'desc');
    }

    public function filesCount(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->files()->count(),
        );
    }

    public function slug(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ?? Str::of($this->name)->lower()->slug(),
            set: fn ($value) => $value ?: Str::of($this->name)->lower()->slug(),
        );
    }

    public function getFullPathAttribute(): string
    {
        $path = [$this->name];
        $parent = $this->parent;

        while ($parent) {
            array_unshift($path, $parent->name);
            $parent = $parent->parent;
        }

        return implode(' / ', $path);
    }

    public function isRoot(): bool
    {
        return $this->parent_id === null;
    }

    public function hasChildren(): bool
    {
        return $this->children()->exists();
    }

    public function hasFiles(): bool
    {
        return $this->files()->exists();
    }

    public function isProtected(): bool
    {
        return $this->protected === true;
    }

    public function isTrash(): bool
    {
        return $this->is_trash === true;
    }

    public static function getTrashFolder(): ?self
    {
        return self::where('is_trash', true)->first();
    }
}
