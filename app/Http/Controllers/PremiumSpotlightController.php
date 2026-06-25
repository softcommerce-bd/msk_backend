<?php

namespace App\Http\Controllers;

use App\Models\PremiumSpotlight;
use App\Models\Product;
use Illuminate\Http\Request;

class PremiumSpotlightController extends Controller
{
    public function edit()
    {
        $spotlight = PremiumSpotlight::first();

        // If no record exists, create one with default values
        if (!$spotlight) {
            $spotlight = PremiumSpotlight::create([
                'is_active' => false
            ]);
        }

        $spotlight->load(['leftProduct', 'rightProduct', 'backgroundImage']);

        return view('backend.premium-spotlight.edit', compact('spotlight'));
    }

    public function update(Request $request)
    {
        $spotlight = PremiumSpotlight::firstOrFail();

        $validated = $request->validate([
            'left_product_id' => 'nullable|exists:products,id',
            'right_product_id' => 'nullable|exists:products,id',
            'offer_title' => 'nullable|string|max:255',
            'discount_text' => 'nullable|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'button_text' => 'nullable|string|max:255',
            'button_link' => 'nullable|string|max:255',
            'background_image_id' => 'nullable|exists:uploads,id',
            'is_active' => 'nullable'
        ]);

        $validated['is_active'] = $request->has('is_active');

        $spotlight->update($validated);

        flash(translate('Spotlight updated successfully'))->success();
        return redirect()->back();
    }

    public function searchProducts(Request $request)
    {
        $search = $request->get('q');

        if (empty($search) || strlen($search) < 3) {
            return response()->json([]);
        }

        $products = Product::where('published', 1)
            ->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhereHas('stocks', function ($q) use ($search) {
                        $q->where('sku', 'like', "%{$search}%");
                    });
                if (is_numeric($search)) {
                    $query->orWhere('id', $search);
                }
            })
            ->select('id', 'name', 'thumbnail_img')
            ->limit(10)
            ->get()
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'thumbnail_url' => $product->thumbnail_img ? uploaded_asset($product->thumbnail_img) : null,
                ];
            });

        return response()->json($products);
    }
}
