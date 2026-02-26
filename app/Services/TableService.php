<?php

namespace App\Services;

use App\Enums\TableStatusEnum;
use App\Exceptions\ErrorFilter;
use App\Models\Table;
use Illuminate\Http\JsonResponse;

class TableService extends Service
{
    public function getAllTables(): JsonResponse
    {
        $tables = Table::query()->orderBy('number')->get();

        return $this->successResponse($tables, 'Tables retrieved successfully');
    }

    public function updateStatus(Table $table, TableStatusEnum $status): JsonResponse
    {
        if ($table->status === TableStatusEnum::Occupied) {
            throw ErrorFilter::badRequestMessage('Cannot change status of an occupied table. Close the order first.');
        }

        if ($status === TableStatusEnum::Occupied) {
            throw ErrorFilter::badRequestMessage('Cannot manually set table status to occupied.');
        }

        $table->update(['status' => $status]);

        return $this->successResponse($table->fresh(), 'Table status updated successfully');
    }
}
