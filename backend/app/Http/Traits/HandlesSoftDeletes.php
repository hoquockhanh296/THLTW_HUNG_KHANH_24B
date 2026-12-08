<?php

namespace App\Http\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

trait HandlesSoftDeletes
{
    /**
     * @param  class-string<Model>  $modelClass
     */
    protected function ensureUniqueSlug(string $modelClass, string $slug, ?int $ignoreId = null): void
    {
        $exists = $modelClass::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'slug' => ['Slug đã tồn tại (kể cả trong thùng rác).'],
            ]);
        }
    }

    protected function performTrashIndex(Request $request, Builder $query, string $label): JsonResponse
    {
        if ($request->filled('q')) {
            $query->where('name', 'like', '%' . $request->query('q') . '%');
        }

        $items = $query->orderByDesc('deleted_at')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return $this->paginated($items, "Lấy thùng rác {$label} thành công");
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    protected function performSoftDelete(string $modelClass, int $id, string $label): JsonResponse
    {
        $record = $modelClass::find($id);
        if (!$record) {
            return $this->notFound("Không tìm thấy {$label} có id = {$id}");
        }

        $record->delete();

        return $this->success(null, "Đã chuyển {$label} vào thùng rác");
    }
}
