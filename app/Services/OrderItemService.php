<?php

namespace App\Services;

use App\Enums\OrderStatusEnum;
use App\Enums\TableStatusEnum;
use App\Exceptions\ErrorFilter;
use App\Models\FoodItem;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class OrderItemService extends Service
{
    public function __construct(private OrderService $orderService) {}

    public function addItem(Order $order, array $data): JsonResponse
    {
        if ($order->status === OrderStatusEnum::Closed) {
            throw ErrorFilter::badRequestMessage('Cannot add items to a closed order.');
        }

        $trx = DB::transaction(function () use ($order, $data) {
            foreach ($data['items'] as $item) {
                $foodItem = FoodItem::findOrFail($item['food_item_id']);

                if (! $foodItem->is_available) {
                    throw ErrorFilter::badRequestMessage(message: "Food item '{$foodItem->name}' is not available.");
                }

                /** @var \App\Models\OrderItem|null $existing */
                $existing = $order->items()->where('food_item_id', $foodItem->id)->first();

                if ($existing) {
                    $newQty = $existing->quantity + $item['quantity'];
                    $combinedNotes = collect([$existing->notes, $item['notes'] ?? null])
                        ->filter()
                        ->implode('. ');
                    $existing->update([
                        'quantity' => $newQty,
                        'subtotal' => $existing->price * $newQty,
                        'notes' => $combinedNotes ?: null,
                    ]);
                } else {
                    $order->items()->create([
                        'food_item_id' => $foodItem->id,
                        'quantity' => $item['quantity'],
                        'price' => $foodItem->price,
                        'subtotal' => $foodItem->price * $item['quantity'],
                        'notes' => $item['notes'] ?? null,
                    ]);
                }
            }

            $this->orderService->recalculateTotal($order);

            if ($order->status === OrderStatusEnum::Reserved) {
                $order->update([
                    'status' => OrderStatusEnum::Open,
                    'opened_at' => Carbon::now(),
                ]);
                $order->table?->update(['status' => TableStatusEnum::Occupied]);
            }

            return $order;
        });

        return $this->successResponse($trx->fresh()->load('items'), 'Item added to order successfully', 201);
    }
}
