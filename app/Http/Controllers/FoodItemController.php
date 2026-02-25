<?php

namespace App\Http\Controllers;

use App\Http\Requests\FoodItem\StoreFoodItemRequest;
use App\Http\Requests\FoodItem\UpdateFoodItemRequest;
use App\Models\FoodItem;
use App\Services\FoodItemService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FoodItemController
{
    public function __construct(private FoodItemService $foodItemService) {}

    public function getAll(Request $request): JsonResponse
    {
        return $this->foodItemService->getAllFoodItems($request);
    }

    public function create(StoreFoodItemRequest $request): JsonResponse
    {
        return $this->foodItemService->createFoodItem($request->validated());
    }

    public function getDetail(FoodItem $foodItem): JsonResponse
    {
        return $this->foodItemService->getFoodItem($foodItem);
    }

    public function update(UpdateFoodItemRequest $request, FoodItem $foodItem): JsonResponse
    {
        return $this->foodItemService->updateFoodItem($foodItem, $request->validated());
    }

    public function delete(FoodItem $foodItem): JsonResponse
    {
        return $this->foodItemService->deleteFoodItem($foodItem);
    }

    public function getCategories(): JsonResponse
    {
        return $this->foodItemService->getCategories();
    }
}
