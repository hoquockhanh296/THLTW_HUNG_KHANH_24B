<?php

namespace App\Http\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

trait ApiResponse
{
    protected function json(array $payload, int $status = 200): JsonResponse
    {
        return response()->json($payload, $status, [], JSON_UNESCAPED_UNICODE);
    }

    protected function success($data, string $message = 'Thành công', int $status = 200): JsonResponse
    {
        return $this->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    protected function paginated(LengthAwarePaginator $paginator, string $message = 'Lấy danh sách thành công'): JsonResponse
    {
        return $this->json([
            'success' => true,
            'message' => $message,
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'links' => [
                'first' => $paginator->url(1),
                'last' => $paginator->url($paginator->lastPage()),
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
        ]);
    }

    protected function error(string $message, int $status = 400): JsonResponse
    {
        return $this->json([
            'success' => false,
            'message' => $message,
            'data' => null,
        ], $status);
    }

    protected function notFound(string $message = 'Không tìm thấy dữ liệu'): JsonResponse
    {
        return $this->error($message, 404);
    }

    /** Số bản ghi mỗi trang: mặc định 10, tối thiểu 1, tối đa 100 */
    protected function perPage(Request $request, int $default = 10, int $max = 100): int
    {
        return min(max((int) $request->query('per_page', $default), 1), $max);
    }
}
