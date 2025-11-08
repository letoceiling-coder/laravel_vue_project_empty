<?php

namespace LetoceilingCoder\MediaManager\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use LetoceilingCoder\MediaManager\Http\Filters\FolderFilter;
use LetoceilingCoder\MediaManager\Http\Requests\StoreFolderRequest;
use LetoceilingCoder\MediaManager\Http\Resources\FolderResource;
use LetoceilingCoder\MediaManager\Models\Folder;

class FolderController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filter = app()->make(FolderFilter::class, ['queryParams' => array_filter($request->all())]);

        if ($request->filled('paginate') && (int) $request->get('paginate') !== 0) {
            return FolderResource::collection(
                Folder::filter($filter)
                    ->paginate(
                        (int) $request->get('paginate'),
                        ['*'],
                        'page',
                        (int) ($request->get('page') ?? 1)
                    )
            );
        }

        $query = Folder::filter($filter)->with('children');

        if ($request->has('parent_id')) {
            $parentId = $request->get('parent_id');
            if ($parentId === null || $parentId === 'null' || $parentId === '') {
                $query->whereNull('parent_id');
            } else {
                $query->where('parent_id', $parentId);
            }
        } else {
            $query->whereNull('parent_id');
        }

        $query->orderBy('position')->orderBy('id');

        return FolderResource::collection($query->get());
    }

    public function store(StoreFolderRequest $request): AnonymousResourceCollection
    {
        try {
            $folder = Folder::create($request->validated());

            $query = Folder::with('children')->orderBy('position')->orderBy('id');

            if ($folder->parent_id) {
                $query->where('parent_id', $folder->parent_id);
            } else {
                $query->whereNull('parent_id');
            }

            return FolderResource::collection($query->get());
        } catch (\Throwable $e) {
            Log::error('media-manager: folder creation error', [
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    public function show(string $id): FolderResource
    {
        $folder = Folder::with(['children', 'parent', 'files'])->findOrFail($id);

        return new FolderResource($folder);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $folder = Folder::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'parent_id' => 'nullable|exists:folders,id',
            'position' => 'sometimes|integer|min:0',
        ]);

        try {
            $folder->update($validated);
            $folder->load(['children', 'parent']);

            return response()->json([
                'success' => true,
                'message' => 'Папка успешно обновлена',
                'data' => new FolderResource($folder),
            ]);
        } catch (\Throwable $e) {
            Log::error('media-manager: folder update error', [
                'folder_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ошибка обновления папки',
            ], 500);
        }
    }

    public function destroy(string $id): JsonResponse
    {
        try {
            $folder = Folder::findOrFail($id);

            DB::beginTransaction();
            $folder->delete();
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Папка успешно удалена',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            Log::error('media-manager: folder deletion error', [
                'folder_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ошибка удаления папки',
            ], 500);
        }
    }

    public function tree(): AnonymousResourceCollection
    {
        $folders = Folder::with('children')
            ->whereNull('parent_id')
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        return FolderResource::collection($folders);
    }

    public function updatePositions(Request $request): JsonResponse
    {
        $request->validate([
            'folders' => 'required|array|min:1',
            'folders.*.id' => 'required|exists:folders,id',
            'folders.*.position' => 'required|integer|min:0',
        ], [
            'folders.required' => 'Массив папок обязателен',
            'folders.array' => 'Папки должны быть переданы в виде массива',
            'folders.*.id.required' => 'ID папки обязателен',
            'folders.*.id.exists' => 'Папка с указанным ID не найдена',
            'folders.*.position.required' => 'Позиция обязательна',
            'folders.*.position.integer' => 'Позиция должна быть целым числом',
        ]);

        try {
            DB::beginTransaction();

            foreach ($request->folders as $folderData) {
                Folder::where('id', $folderData['id'])->update([
                    'position' => $folderData['position'],
                ]);
            }

            DB::commit();

            Log::info('media-manager: folder positions updated', [
                'count' => count($request->folders),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Позиции папок успешно обновлены',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            Log::error('media-manager: folder positions update error', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ошибка обновления позиций: ' . $e->getMessage(),
            ], 500);
        }
    }
}
