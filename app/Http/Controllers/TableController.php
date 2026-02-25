<?php

namespace App\Http\Controllers;

use App\Services\TableService;
use Illuminate\Http\JsonResponse;

class TableController
{
    public function __construct(private TableService $tableService) {}

    public function index(): JsonResponse
    {
        return $this->tableService->getAllTables();
    }
}
