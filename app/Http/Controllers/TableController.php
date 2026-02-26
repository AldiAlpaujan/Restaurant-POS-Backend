<?php

namespace App\Http\Controllers;

use App\Http\Requests\Table\UpdateTableStatusRequest;
use App\Models\Table;
use App\Services\TableService;
use Illuminate\Http\JsonResponse;

class TableController
{
    public function __construct(private TableService $tableService) {}

    public function index(): JsonResponse
    {
        return $this->tableService->getAllTables();
    }

    public function updateStatus(UpdateTableStatusRequest $request, Table $table): JsonResponse
    {
        return $this->tableService->updateStatus($table, $request->enum('status', \App\Enums\TableStatusEnum::class));
    }
}
