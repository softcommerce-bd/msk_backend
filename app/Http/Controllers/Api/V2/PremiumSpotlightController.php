<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\PremiumSpotlight;

class PremiumSpotlightController extends Controller
{
    // public function show()
    // {
    //     // dd('come here');
    //     $spotlight = PremiumSpotlight::with([
    //         'leftProduct' => function ($query) {
    //             $query->select('id', 'name', 'slug', 'thumbnail_img');
    //         },
    //         'rightProduct' => function ($query) {
    //             $query->select('id', 'name', 'slug', 'thumbnail_img');
    //         },
    //         'backgroundImage'
    //     ])->where('is_active', true)->first();

    //     if (!$spotlight) {
    //         return response()->json(['message' => 'No active spotlight found'], 404);
    //     }

    //     $data = [
    //         'id' => $spotlight->id,
    //         'offer_title' => $spotlight->offer_title,
    //         'discount_text' => $spotlight->discount_text,
    //         'subtitle' => $spotlight->subtitle,
    //         'button_text' => $spotlight->button_text,
    //         'button_link' => $spotlight->button_link,
    //         'background_image' => $spotlight->backgroundImage ? 
    //             uploaded_asset($spotlight->backgroundImage->id) : null,
    //         'left_product' => $spotlight->leftProduct ? $this->formatProduct($spotlight->leftProduct) : null,
    //         'right_product' => $spotlight->rightProduct ? $this->formatProduct($spotlight->rightProduct) : null,
    //     ];

    //     return response()->json(['data' => $data]);
    // }

public function show()
{
    $spotlight = PremiumSpotlight::first();
    
    if (!$spotlight) {
        return response()->json(['data' => null]);
    }
    
    $spotlight->load(['leftProduct', 'rightProduct']);
    
    $data = [
        'id' => $spotlight->id,
        'offer_title' => $spotlight->offer_title,
        'discount_text' => $spotlight->discount_text,
        'subtitle' => $spotlight->subtitle,
        'button_text' => $spotlight->button_text,
        'button_link' => $spotlight->button_link,
        'background_image' => $spotlight->background_image_id ? uploaded_asset($spotlight->background_image_id) : null,
        'left_product' => $spotlight->leftProduct ? [
            'id' => $spotlight->leftProduct->id,
            'name' => $spotlight->leftProduct->name,
            'slug' => $spotlight->leftProduct->slug,
            'image' => $spotlight->leftProduct->thumbnail_img ? uploaded_asset($spotlight->leftProduct->thumbnail_img) : null,
            'base_price' => $spotlight->leftProduct->unit_price,
            'original_price' => $spotlight->leftProduct->purchase_price,
            'discount_percentage' => $spotlight->leftProduct->discount,
            'discount_type' => $spotlight->leftProduct->discount_type, // 'amount' or 'percent'
        ] : null,
        'right_product' => $spotlight->rightProduct ? [
            'id' => $spotlight->rightProduct->id,
            'name' => $spotlight->rightProduct->name,
            'slug' => $spotlight->rightProduct->slug,
            'image' => $spotlight->rightProduct->thumbnail_img ? uploaded_asset($spotlight->rightProduct->thumbnail_img) : null,
            'base_price' => $spotlight->rightProduct->unit_price,
            'original_price' => $spotlight->rightProduct->purchase_price,
            'discount_percentage' => $spotlight->rightProduct->discount,
            'discount_type' => $spotlight->rightProduct->discount_type, // 'amount' or 'percent'
        ] : null,
    ];
    
    return response()->json(['data' => $data]);
}

    private function formatProduct($product)
    {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'image' => $product->thumbnail_img ? uploaded_asset($product->thumbnail_img) : null,
        ];
    }
}
