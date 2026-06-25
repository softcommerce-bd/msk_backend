<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Http\Resources\V2\OnlyCategoryResource;
use App\Models\Category;
use App\Models\FurnitureCollectionShowcase;

class FurnitureCollectionShowcaseController extends Controller
{
    public function show()
    {
        $showcase = FurnitureCollectionShowcase::where('is_active', true)
            ->first();

        if (!$showcase) {
            return response()->json(['message' => 'No active showcase found'], 404);
        }

        $categoryIds = $showcase->category_ids ?? [];
        $categories = Category::whereIn('id', $categoryIds)
            ->orderByRaw("CASE WHEN order_level = 0 THEN 1 ELSE 0 END")
            ->orderBy('order_level', 'asc')
            ->get();
            // dd($categories);

        $data = [
            'id' => $showcase->id,
            'short_description' => $showcase->short_description,
            'categories' => OnlyCategoryResource::collection($categories),
        ];

        return response()->json(['data' => $data]);
    }
}
