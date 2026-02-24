<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

abstract class Service
{
    protected function successResponse(mixed $data, string $message = 'Success', int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    /**
     * Handle search, paging, and sorting for a query builder.
     *
     * @param  Builder<*>  $inputQuery
     * @param  array<string>  $searchFields
     */
    protected function handlePagedData(Request $request, Builder $inputQuery, array $searchFields, ?callable $dataTransformer = null): JsonResponse
    {
        $defaultPage = 1;
        $defaultRowsPerPage = 50;

        $search = $request->string('search', '');
        $page = $request->integer('page', $defaultPage);
        $rowsPerPage = $request->integer('rows_per_page', $defaultRowsPerPage);

        /** @var array<string> $sortBy */
        $sortBy = $request->input('sort_by', []);

        /** @var array<bool> $sortDesc */
        $sortDesc = $request->input('sort_desc', []);

        $diff = count($sortBy) - count($sortDesc);
        if ($diff > 0) {
            $sortDesc = array_merge($sortDesc, array_fill(0, $diff, false));
        }

        $query = $inputQuery;

        if (Str::of($search)->isNotEmpty() && count($searchFields) > 0) {
            $q = "%{$search}%";
            $query->where(function (Builder $q2) use ($searchFields, $q): void {
                foreach ($searchFields as $field) {
                    $q2->orWhere($field, 'like', $q);
                }
            });
        }

        for ($i = 0; $i < count($sortBy); $i++) {
            if ($sortBy[$i]) {
                $query->orderBy($sortBy[$i], $sortDesc[$i] ? 'desc' : 'asc');
            }
        }

        $total = $query->count();

        $query->skip(($page - 1) * $rowsPerPage)->take($rowsPerPage);

        $data = $query->get();

        if ($dataTransformer) {
            $data = $dataTransformer($data);
        }

        return $this->pagedData($data, $total);
    }

    protected function pagedData(mixed $data, int $totalRowCount): JsonResponse
    {
        return response()->json([
            'success' => true,
            'total_row_count' => $totalRowCount,
            'data' => $data,
        ]);
    }
}
