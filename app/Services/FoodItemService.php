<?php

namespace App\Services;

use App\Models\FoodItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FoodItemService extends Service
{
    public function getAllFoodItems(Request $request): JsonResponse
    {
        $query = FoodItem::query()->orderBy('category')->orderBy('name');

        if ($request->filled('category')) {
            $query->where('category', $request->string('category'));
        }

        if ($request->has('page')) {
            return $this->handlePagedData($request, $query, ['name', 'category', 'description']);
        }

        if ($request->filled('search')) {
            $q = '%'.$request->string('search').'%';
            $query->where(function ($q2) use ($q): void {
                $q2->orWhere('name', 'like', $q)
                    ->orWhere('category', 'like', $q)
                    ->orWhere('description', 'like', $q);
            });
        }

        return $this->successResponse($query->get(), 'Food items retrieved successfully');
    }

    public function createFoodItem(array $data): JsonResponse
    {
        $foodItem = FoodItem::create($data);

        return $this->successResponse($foodItem, 'Food item created successfully', 201);
    }

    public function getFoodItem(FoodItem $foodItem): JsonResponse
    {
        return $this->successResponse($foodItem, 'Food item retrieved successfully');
    }

    public function updateFoodItem(FoodItem $foodItem, array $data): JsonResponse
    {
        $foodItem->update($data);

        return $this->successResponse($foodItem->fresh(), 'Food item updated successfully');
    }

    public function deleteFoodItem(FoodItem $foodItem): JsonResponse
    {
        $foodItem->delete();

        return $this->successResponse(null, 'Food item deleted successfully');
    }

    public function getCategories(): JsonResponse
    {
        $categories = FoodItem::select('category')->distinct()->pluck('category');

        return $this->successResponse($categories, 'Food categories retrieved successfully');
    }
}
