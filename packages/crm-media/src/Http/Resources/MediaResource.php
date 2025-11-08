<?php

namespace LetoceilingCoder\MediaManager\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $metadata = $this->metadata ? json_decode($this->metadata, true) : [];
        $path = $metadata['path'] ?? ($this->disk . '/' . $this->name);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'original_name' => $this->original_name,
            'extension' => $this->extension,
            'disk' => $this->disk,
            'width' => $this->width,
            'height' => $this->height,
            'type' => $this->type,
            'size' => $this->size,
            'folder_id' => $this->folder_id,
            'user_id' => $this->user_id,
            'telegram_file_id' => $this->telegram_file_id,
            'temporary' => $this->temporary,
            'url' => '/' . ltrim($path, '/'),
            'thumbnail' => $this->type === 'photo' ? '/' . ltrim($path, '/') : null,
            'original_folder_id' => $this->original_folder_id,
            'deleted_at' => $this->deleted_at,
            'is_in_trash' => $this->folder_id == 4,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'folder' => $this->whenLoaded('folder', fn () => new FolderResource($this->folder)),
            'user' => $this->whenLoaded('user', function () {
                return [
                    'id' => $this->user->id ?? null,
                    'name' => $this->user->name ?? null,
                ];
            }),
        ];
    }
}
