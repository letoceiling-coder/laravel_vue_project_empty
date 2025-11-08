<?php

namespace LetoceilingCoder\MediaManager\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use LetoceilingCoder\MediaManager\Http\Requests\StoreMediaRequest;
use LetoceilingCoder\MediaManager\Http\Resources\MediaResource;
use LetoceilingCoder\MediaManager\Models\Folder;
use LetoceilingCoder\MediaManager\Models\Media;

class MediaController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Media::query();

        if ($request->has('folder_id')) {
            $folderId = $request->get('folder_id');

            if ($folderId === null || $folderId === 'null' || $folderId === '' || $folderId === 0 || $folderId === '0') {
                $query->whereNull('folder_id');
            } else {
                $query->where('folder_id', $folderId);
            }
        } else {
            $query->whereNull('folder_id');
        }

        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('original_name', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        $sortBy = $request->get('sort_by', 'newest');
        switch ($sortBy) {
            case 'newest':
            case 'date_desc':
                $query->orderBy('created_at', 'desc');
                break;
            case 'oldest':
            case 'date_asc':
                $query->orderBy('created_at', 'asc');
                break;
            case 'name_asc':
                $query->orderBy('original_name', 'asc');
                break;
            case 'name_desc':
                $query->orderBy('original_name', 'desc');
                break;
            case 'size_asc':
                $query->orderBy('size', 'asc');
                break;
            case 'size_desc':
                $query->orderBy('size', 'desc');
                break;
            default:
                $query->orderBy('created_at', 'desc');
        }

        if ($request->filled('per_page')) {
            $perPage = (int) $request->get('per_page');
            $page = (int) $request->get('page', 1);

            return MediaResource::collection(
                $query->paginate($perPage, ['*'], 'page', $page)
            );
        }

        return MediaResource::collection($query->get());
    }

    public function store(StoreMediaRequest $request): JsonResponse
    {
        try {
            $file = $request->file('file');
            $folderId = $request->input('folder_id');

            if ($folderId == 4) {
                return response()->json([
                    'success' => false,
                    'message' => 'Нельзя загружать файлы напрямую в корзину.',
                ], 403);
            }

            if ($folderId) {
                $targetFolder = Folder::find($folderId);
                if ($targetFolder && $targetFolder->is_trash) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Нельзя загружать файлы в корзину.',
                    ], 403);
                }
            }

            $originalName = $file->getClientOriginalName();
            $extension = $file->getClientOriginalExtension();
            $mimeType = $file->getClientMimeType();
            $fileSize = $file->getSize();

            $fileName = uniqid() . '_' . time() . '.' . $extension;
            $type = $this->getFileType($mimeType);

            $uploadPath = 'upload';
            if ($folderId) {
                $folder = Folder::find($folderId);
                if ($folder) {
                    $folderPath = $this->getFolderPath($folder);
                    $uploadPath = 'upload/' . $folderPath;
                }
            }

            $fullPath = public_path($uploadPath);
            if (!is_dir($fullPath)) {
                mkdir($fullPath, 0755, true);
            }

            $file->move($fullPath, $fileName);
            $relativePath = $uploadPath . '/' . $fileName;

            $width = null;
            $height = null;
            if ($type === 'photo') {
                $imagePath = public_path($relativePath);
                $imageInfo = @getimagesize($imagePath);
                if ($imageInfo !== false) {
                    $width = $imageInfo[0];
                    $height = $imageInfo[1];
                }
            }

            $media = Media::create([
                'name' => $fileName,
                'original_name' => $originalName,
                'extension' => $extension,
                'disk' => $uploadPath,
                'width' => $width,
                'height' => $height,
                'type' => $type,
                'size' => $fileSize,
                'folder_id' => $folderId,
                'user_id' => auth()->check() ? auth()->id() : null,
                'temporary' => false,
                'metadata' => json_encode([
                    'path' => $relativePath,
                    'mime_type' => $mimeType,
                ]),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Файл успешно загружен',
                'data' => new MediaResource($media),
            ]);
        } catch (\Throwable $e) {
            Log::error('media-manager: upload error', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ошибка загрузки файла',
            ], 500);
        }
    }

    public function show(string $id): MediaResource
    {
        $media = Media::with(['folder', 'user'])->findOrFail($id);

        return new MediaResource($media);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $media = Media::findOrFail($id);

        $request->validate([
            'folder_id' => 'nullable|exists:folders,id',
        ]);

        try {
            $newFolderId = $request->input('folder_id');

            if ($newFolderId == 4) {
                return response()->json([
                    'success' => false,
                    'message' => 'Нельзя перемещать файлы напрямую в корзину. Используйте функцию удаления.',
                ], 403);
            }

            if ($newFolderId) {
                $targetFolder = Folder::find($newFolderId);
                if ($targetFolder && $targetFolder->is_trash) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Нельзя перемещать файлы в корзину. Используйте функцию удаления.',
                    ], 403);
                }
            }

            if ($newFolderId !== $media->folder_id) {
                $oldPath = public_path($media->disk . '/' . $media->name);

                $newUploadPath = 'upload';
                if ($newFolderId) {
                    $folder = Folder::find($newFolderId);
                    if ($folder) {
                        $folderPath = $this->getFolderPath($folder);
                        $newUploadPath = 'upload/' . $folderPath;
                    }
                }

                $newFullPath = public_path($newUploadPath);
                if (!is_dir($newFullPath)) {
                    mkdir($newFullPath, 0755, true);
                }

                $newFilePath = $newFullPath . '/' . $media->name;
                if (file_exists($oldPath)) {
                    rename($oldPath, $newFilePath);
                }

                $metadata = $media->metadata ? json_decode($media->metadata, true) : [];
                $metadata['path'] = $newUploadPath . '/' . $media->name;

                $media->update([
                    'folder_id' => $newFolderId,
                    'disk' => $newUploadPath,
                    'metadata' => json_encode($metadata),
                ]);
            }

            $media->refresh();

            return response()->json([
                'success' => true,
                'message' => 'Файл успешно перемещён',
                'data' => new MediaResource($media),
            ]);
        } catch (\Throwable $e) {
            Log::error('media-manager: media update error', [
                'media_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ошибка перемещения файла',
            ], 500);
        }
    }

    public function destroy(string $id): JsonResponse
    {
        try {
            $media = Media::findOrFail($id);
            $trashFolder = Folder::getTrashFolder();

            if (!$trashFolder) {
                return response()->json([
                    'success' => false,
                    'message' => 'Корзина не найдена',
                ], 404);
            }

            if ($media->folder_id == $trashFolder->id) {
                $metadata = $media->metadata ? json_decode($media->metadata, true) : [];
                $filePath = public_path($metadata['path'] ?? ($media->disk . '/' . $media->name));

                if (is_file($filePath)) {
                    @unlink($filePath);
                }

                $media->delete();

                return response()->json([
                    'success' => true,
                    'message' => 'Файл безвозвратно удалён',
                    'permanently_deleted' => true,
                ]);
            }

            $media->original_folder_id = $media->folder_id;
            $media->folder_id = $trashFolder->id;
            $media->deleted_at = now();
            $media->save();

            Log::info('media-manager: file moved to trash', [
                'media_id' => $media->id,
                'from_folder' => $media->original_folder_id,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Файл перемещён в корзину',
                'moved_to_trash' => true,
                'data' => new MediaResource($media),
            ]);
        } catch (\Throwable $e) {
            Log::error('media-manager: media deletion error', [
                'media_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ошибка удаления файла',
            ], 500);
        }
    }

    public function restore(string $id): JsonResponse
    {
        try {
            $media = Media::findOrFail($id);
            $trashFolder = Folder::getTrashFolder();

            if (!$trashFolder || $media->folder_id != $trashFolder->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Файл не находится в корзине',
                ], 400);
            }

            $media->folder_id = $media->original_folder_id;
            $media->original_folder_id = null;
            $media->deleted_at = null;
            $media->save();

            return response()->json([
                'success' => true,
                'message' => 'Файл успешно восстановлен',
                'data' => new MediaResource($media),
            ]);
        } catch (\Throwable $e) {
            Log::error('media-manager: media restore error', [
                'media_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ошибка восстановления файла',
            ], 500);
        }
    }

    public function emptyTrash(): JsonResponse
    {
        try {
            $trashFolder = Folder::getTrashFolder();

            if (!$trashFolder) {
                return response()->json([
                    'success' => false,
                    'message' => 'Корзина не найдена',
                ], 404);
            }

            $trashFiles = Media::where('folder_id', $trashFolder->id)->get();
            $deletedCount = 0;

            foreach ($trashFiles as $media) {
                $metadata = $media->metadata ? json_decode($media->metadata, true) : [];
                $filePath = public_path($metadata['path'] ?? ($media->disk . '/' . $media->name));

                if (is_file($filePath)) {
                    @unlink($filePath);
                }

                $media->delete();
                $deletedCount++;
            }

            Log::info('media-manager: trash emptied', ['deleted_files' => $deletedCount]);

            return response()->json([
                'success' => true,
                'message' => 'Корзина очищена. Удалено файлов: ' . $deletedCount,
                'deleted_count' => $deletedCount,
            ]);
        } catch (\Throwable $e) {
            Log::error('media-manager: empty trash error', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ошибка очистки корзины',
            ], 500);
        }
    }

    protected function getFolderPath(Folder $folder): string
    {
        $segments = [$folder->slug ?: Str::slug($folder->name)];
        $parent = $folder->parent;

        while ($parent) {
            array_unshift($segments, $parent->slug ?: Str::slug($parent->name));
            $parent = $parent->parent;
        }

        return implode('/', $segments);
    }

    protected function getFileType(string $mimeType): string
    {
        return match (true) {
            Str::startsWith($mimeType, 'image/') => 'photo',
            Str::startsWith($mimeType, 'video/') => 'video',
            default => 'document',
        };
    }
}
