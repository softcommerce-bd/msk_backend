<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\TransformSpaceSetting;

class TransformSpaceApiController extends Controller
{
    /**
     * API: Get transform space section data
     */
    public function getTransformSpace(Request $request)
    {
        try {
            $lang = $request->input('lang', env('DEFAULT_LANGUAGE', 'en'));

            $images = json_decode(TransformSpaceSetting::getSetting('transform_space_images', $lang), true) ?? [];
            
            // Format image URLs using your existing uploaded_asset function
            $imageUrls = [];
            if (!empty($images)) {
                foreach ($images as $image) {
                    if (!empty($image)) {
                        $imageUrls[] = uploaded_asset($image);
                    }
                }
            }

            $data = [
                'subheading' => TransformSpaceSetting::getSetting('transform_space_subheading', $lang, 'Live more comfortably'),
                'images' => $imageUrls,
                'heading' => TransformSpaceSetting::getSetting('transform_space_heading', $lang, 'Transform<br/>your space<br/>today'),
                'button_text' => TransformSpaceSetting::getSetting('transform_space_button_text', $lang, 'Shop Deals'),
                'button_link' => TransformSpaceSetting::getSetting('transform_space_button_link', $lang, '#'),
                'box_color' => TransformSpaceSetting::getSetting('transform_space_box_color', $lang, '#8b3f24'),
                'bg_color' => TransformSpaceSetting::getSetting('transform_space_bg_color', $lang, '#f7f2e8'),
            ];

            return response()->json([
                'success' => true,
                'data' => $data
            ], 200);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}