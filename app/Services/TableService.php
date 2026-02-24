<?php

namespace App\Services;

use App\Models\Table;
use Illuminate\Http\JsonResponse;

class TableService extends Service
{
    public function getAllTables(): JsonResponse
    {
        $tables = Table::query()->orderBy('number')->get();

        return $this->successResponse($tables, 'Tables retrieved successfully');
    }

    public function getTableWithActiveOrder(Table $table): JsonResponse
    {
        $table->load('activeOrder.items.foodItem');

        return $this->successResponse($table, 'Table retrieved successfully');
    }
}
