<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\LengthAwarePaginator;

class PaginationService
{
    public function resolvePage(Request $request): int
    {
        $page = (int) $request->input('page', 1);

        return max($page, 1);
    }

    public function resolvePerPage(Request $request): int
    {
        $perPage = (int) $request->input('per_page', config('pagination.default_per_page'));
        $maxPerPage = (int) config('pagination.max_per_page');

        return min(max($perPage, 1), $maxPerPage);
    }

    /**
     * @param  class-string<JsonResource>|JsonResource  $resourceClass
     * @return array{items: array<int, mixed>, pagination: array<string, int|null>}
     */
    public function format(LengthAwarePaginator $paginator, string|JsonResource $resourceClass): array
    {
        $resource = is_string($resourceClass)
            ? $resourceClass::collection($paginator->getCollection())
            : $resourceClass;

        return [
            'items' => $resource->resolve(request()),
            'pagination' => $this->meta($paginator),
        ];
    }

    /**
     * @return array<string, int|null>
     */
    public function meta(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'last_page' => $paginator->lastPage(),
            'from' => $paginator->firstItem(),
            'to' => $paginator->lastItem(),
        ];
    }
}
