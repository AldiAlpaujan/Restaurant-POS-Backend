<?php

namespace App\Http\Controllers;

use App\Http\Requests\Order\StoreOrderRequest;
use App\Models\Order;
use App\Models\Table;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class OrderController
{
    public function __construct(private OrderService $orderService) {}

    public function getAll(): JsonResponse
    {
        return $this->orderService->getAllOrders();
    }

    public function create(StoreOrderRequest $request): JsonResponse
    {
        return $this->orderService->createOrder($request->validated(), $request->user());
    }

    public function getDetail(Order $order): JsonResponse
    {
        return $this->orderService->getOrderWithItems($order);
    }

    public function getDetailFromTable(Table $table): JsonResponse
    {
        return $this->orderService->getDetailFromTable($table);
    }

    public function close(Order $order): JsonResponse
    {
        return $this->orderService->closeOrder($order);
    }

    public function delete(Order $order): JsonResponse
    {
        return $this->orderService->deleteOrder($order);
    }

    public function receipt(Order $order): Response
    {
        return $this->orderService->generateReceipt($order);
    }
}
