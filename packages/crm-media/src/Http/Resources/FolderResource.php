<?php

namespace LetoceilingCoder\MediaManager\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FolderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'src' => $this->src,
            'parent_id' => $this->parent_id,
            'parent' => $this->whenLoaded('parent', fn () => new self($this->parent)),
            'children' => self::collection($this->whenLoaded('children')),
            'position' => $this->position,
            'count' => $this->filesCount,
            'countFolder' => $this->children->count(),
        ];
    }
}
