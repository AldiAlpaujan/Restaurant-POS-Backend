<?php

namespace App\Services;

use App\Enums\OrderStatusEnum;
use App\Enums\TableStatusEnum;
use App\Exceptions\ErrorFilter;
use App\Models\FoodItem;
use App\Models\Order;
use App\Models\Table;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class OrderService extends Service
{
    public function getAllOrders(): JsonResponse
    {
        $orders = Order::query()
            ->with(['table'])
            ->latest()
            ->get();

        return $this->successResponse($orders, 'Orders retrieved successfully');
    }

    public function createOrder(array $data, User $user): JsonResponse
    {
        $table = Table::findOrFail($data['table_id']);

        if ($table->status === TableStatusEnum::Occupied) {
            throw ErrorFilter::badRequestMessage('Table is already occupied.');
        }

        if ($table->status === TableStatusEnum::Inactive) {
            throw ErrorFilter::badRequestMessage('Table is inactive and cannot accept orders.');
        }

        $tableStatus = TableStatusEnum::tryFrom($data['table_status'] ?? '') ?? TableStatusEnum::Occupied;
        $isReserved = $tableStatus === TableStatusEnum::Reserved;

        if (!$isReserved && empty($data['items'])) {
            throw ErrorFilter::badRequestMessage('Items are required when creating a non-reserved order.');
        }

        $order = DB::transaction(function () use ($table, $user, $data, $tableStatus, $isReserved) {
            $order = Order::create([

                'table_id' => $table->id,
                'user_id' => $user->id,
                'status' => $isReserved ? OrderStatusEnum::Reserved : OrderStatusEnum::Open,
                'total_price' => 0,
                'opened_at' => $isReserved ? null : Carbon::now(),
            ]);

            foreach ($data['items'] ?? [] as $item) {
                $foodItem = FoodItem::findOrFail($item['food_item_id']);

                if (! $foodItem->is_available) {
                    throw ErrorFilter::badRequestMessage(message: "Food item '{$foodItem->name}' is not available.");
                }

                $order->items()->create([
                    'food_item_id' => $foodItem->id,
                    'quantity' => $item['quantity'],
                    'price' => $foodItem->price,
                    'subtotal' => $foodItem->price * $item['quantity'],
                    'notes' => $item['notes'] ?? null,
                ]);
            }

            $this->recalculateTotal($order);

            $table->update(['status' => $tableStatus]);

            return $order;
        });

        return $this->successResponse($order, 'Order created successfully', 201);
    }

    public function getOrderWithItems(Order $order): JsonResponse
    {
        $order->load(['table', 'items.foodItem']);

        return $this->successResponse($order, 'Order retrieved successfully');
    }

    public function getDetailFromTable(Table $table): JsonResponse
    {
        if (! in_array($table->status, [TableStatusEnum::Occupied, TableStatusEnum::Reserved])) {
            throw ErrorFilter::badRequestMessage('Table has no active order.');
        }

        $order = Order::where('table_id', $table->id)
            ->whereIn('status', [OrderStatusEnum::Open, OrderStatusEnum::Reserved])
            ->with(['items.foodItem'])
            ->first();

        return $this->successResponse($order, 'Table order retrieved successfully');
    }

    public function closeOrder(Order $order): JsonResponse
    {
        if ($order->status === OrderStatusEnum::Closed) {
            throw ErrorFilter::badRequestMessage('Order is already closed.');
        }

        $order->update([
            'status' => OrderStatusEnum::Closed,
            'closed_at' => Carbon::now(),
        ]);

        $order->table?->update(['status' => TableStatusEnum::Available]);

        return $this->successResponse(null, 'Order closed successfully');
    }

    public function deleteOrder(Order $order): JsonResponse
    {
        if ($order->status !== OrderStatusEnum::Reserved) {
            throw ErrorFilter::badRequestMessage('Only reserved orders can be deleted.');
        }

        $order->table?->update(['status' => TableStatusEnum::Available]);
        $order->delete();

        return $this->successResponse(null, 'Order deleted successfully');
    }

    public function recalculateTotal(Order $order): void
    {
        $total = $order->items()->sum('subtotal');
        $order->update(['total_price' => $total]);
    }

    public function generateReceipt(Order $order): Response
    {
        $order->load(['table', 'items.foodItem']);

        $pdf = Pdf::loadView('receipts.order', [
            'order' => $order,
            'restaurantName' => config('restaurant.name'),
        ]);

        return $pdf->download("receipt-order-{$order->id}.pdf");
    }
}
