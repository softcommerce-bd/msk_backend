<?php

namespace App\Http\Controllers;

use App\Models\FurnitureCollectionShowcase;
use Illuminate\Http\Request;

class FurnitureCollectionShowcaseController extends Controller
{
    public function edit()
    {
        $showcase = FurnitureCollectionShowcase::first();

        if (!$showcase) {
            $showcase = FurnitureCollectionShowcase::create([
                'is_active' => false
            ]);
        }

        return view('backend.furniture-collection-showcase.edit', compact('showcase'));
    }

    public function update(Request $request)
    {
        $showcase = FurnitureCollectionShowcase::firstOrFail();

        $validated = $request->validate([
            'short_description' => 'nullable|string|max:255',
            'category_ids' => 'nullable|array',
            'category_ids.*' => 'exists:categories,id',
            'is_active' => 'nullable'
        ]);

        $validated['category_ids'] = $request->category_ids ?? [];
        $validated['is_active'] = $request->has('is_active');

        $showcase->update($validated);
        flash(translate('Furniture Collection Showcase updated successfully'))->success();
        return redirect()
            ->back();
    }
}
