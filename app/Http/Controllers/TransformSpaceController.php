<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TransformSpaceSetting;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class TransformSpaceController extends Controller
{
    /**
     * Display the transform space settings page
     */
    public function index()
    {
        $lang = app()->getLocale();
        
        $settings = [
            'transform_space_images' => TransformSpaceSetting::getSetting('transform_space_images', $lang),
            'transform_space_heading' => TransformSpaceSetting::getSetting('transform_space_heading', $lang),
            'transform_space_subheading' => TransformSpaceSetting::getSetting('transform_space_subheading', $lang),
            'transform_space_button_text' => TransformSpaceSetting::getSetting('transform_space_button_text', $lang),
            'transform_space_button_link' => TransformSpaceSetting::getSetting('transform_space_button_link', $lang),
            'transform_space_box_color' => TransformSpaceSetting::getSetting('transform_space_box_color', $lang, '#8b3f24'),
            'transform_space_bg_color' => TransformSpaceSetting::getSetting('transform_space_bg_color', $lang, '#f7f2e8'),
        ];

        return view('backend.transform-space.index', compact('settings'));
    }

    /**
     * Update transform space settings
     */
    public function update(Request $request)
    {
        $request->validate([
            'lang' => 'required|string|max:10',
        ]);

        $lang = $request->input('lang', 'en');

        try {
            // Handle images
            if ($request->has('transform_space_images')) {
                $images = $request->input('transform_space_images', []);
                
                // Process uploaded files and existing images
                $processedImages = $this->processImages($request, $images, $lang);
                
                TransformSpaceSetting::setSetting(
                    'transform_space_images', 
                    json_encode($processedImages), 
                    $lang
                );
            }

            // Update text fields
            $textFields = [
                'transform_space_heading',
                'transform_space_subheading',
                'transform_space_button_text',
                'transform_space_button_link',
                'transform_space_box_color',
                'transform_space_bg_color',
            ];

            foreach ($textFields as $field) {
                if ($request->has($field)) {
                    TransformSpaceSetting::setSetting(
                        $field, 
                        $request->input($field), 
                        $lang
                    );
                }
            }

            flash(translate('Transform space settings updated successfully!'))->success();
            return redirect()->back();
        } catch (\Exception $e) {
            return redirect()->back()->with('error', translate('Something went wrong!') . ' ' . $e->getMessage());
        }
    }

    /**
     * Process and save images
     */
    private function processImages(Request $request, array $images, string $lang)
    {
        $processedImages = [];
        $oldImages = json_decode(TransformSpaceSetting::getSetting('transform_space_images', $lang), true) ?? [];

        foreach ($images as $key => $image) {
            // If it's a new uploaded file
            if ($request->hasFile("transform_space_images.{$key}")) {
                $file = $request->file("transform_space_images.{$key}");
                $filename = 'transform_space_' . time() . '_' . $key . '.' . $file->getClientOriginalExtension();
                
                // Store in public/uploads/transform-space
                $path = $file->storeAs('uploads/transform-space', $filename, 'public');
                
                $processedImages[] = $path;
            } 
            // If it's an existing image path
            elseif (is_string($image) && !empty($image)) {
                $processedImages[] = $image;
            }
            // Keep old image if exists
            elseif (isset($oldImages[$key])) {
                $processedImages[] = $oldImages[$key];
            }
        }

        // Remove old images that are no longer needed
        if (!empty($oldImages)) {
            foreach ($oldImages as $oldImage) {
                if (!in_array($oldImage, $processedImages) && Storage::disk('public')->exists($oldImage)) {
                    Storage::disk('public')->delete($oldImage);
                }
            }
        }

        return $processedImages;
    }

    /**
     * API: Get transform space section data
     */
    public function apiGetTransformSpace(Request $request)
    {
        $lang = $request->input('lang', app()->getLocale());

        $images = json_decode(TransformSpaceSetting::getSetting('transform_space_images', $lang), true) ?? [];
        
        // Format image URLs
        $imageUrls = array_map(function ($image) {
            return asset('storage/' . $image);
        }, $images);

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
        ]);
    }
}
