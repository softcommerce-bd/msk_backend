<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Resources\V2\CategoryCollection;
use App\Http\Resources\V2\ProductResource;
use App\Models\BusinessSetting;
use App\Models\Category;
use App\Models\Product;
use Cache;
use App\Http\Resources\V2\CategoryResource;

class CategoryController extends Controller
{

    public function index($parent_id = 0)
    {
        if (request()->has('parent_id') && request()->parent_id) {
            $category = Category::where('slug', request()->parent_id)->first();
            $parent_id = $category->id;
        }

        // return Cache::remember("app.categories-$parent_id", 86400, function () use ($parent_id) {
            return new CategoryCollection(Category::where('parent_id', $parent_id)->where('order_level', '>', 0)->orderBy('order_level', 'asc')->where('digital', 0)->get());
        // });
    }
    public function selectedCategories($parent_id = 0)
    {
        if (request()->has('parent_id') && request()->parent_id) {
            $category = Category::where('slug', request()->parent_id)->first();
            $parent_id = $category->id;
        }

        // return Cache::remember("app.categories-$parent_id", 86400, function () use ($parent_id) {
            return new CategoryCollection(Category::where('parent_id', $parent_id)->where('order_level', '>', 0)->orderBy('order_level', 'asc')->where('digital', 0)->limit(4)->get());
        // });
    }
    
     public function topFeaturedCategories()
    {
        return new CategoryCollection(
            Category::where('parent_id', 0)
                ->where('order_level', '>', 0)
                ->where('featured', 1)
                ->whereDigital(0)
                ->orderBy('order_level', 'asc')
                ->limit(20)                      
                ->get()
        );
    }

    public function info($slug)
    {
        return new CategoryCollection(Category::where('slug', $slug)->get());
    }

    public function featured()
    {
        // return Cache::remember('app.featured_categories', 86400, function () {
            return new CategoryCollection(Category::where('featured', 1)->get());
        // });
    }

    public function home()
    {
        // return Cache::remember('app.home_categories', 86400, function () {
            return new CategoryCollection(Category::whereIn('id', json_decode(get_setting('home_categories')))->get());
        // });
    }

    public function top()
    {
        // return Cache::remember('app.top_categories', 86400, function () {
            return new CategoryCollection(Category::whereIn('id', json_decode(get_setting('home_categories')))->limit(20)->get());
        // });
    }
    
         public function homeSetectedCategory()
    {
        $raw = get_setting('home_categories');
        $selectedHomePageCategory = $raw ? json_decode($raw, true) : [];
    
        $categories = get_category($selectedHomePageCategory);
        // dd($categories);
    
        return response()->json([
            'success' => true,
            'data' => CategoryResource::collection($categories),
        ]);
    }
    
    public function homeCategories()
    {
        $raw = get_setting('home_categories');
     
        $categoryIds = $raw ? json_decode($raw, true) : [];

        if (empty($categoryIds)) {
            return response()->json([
                'success' => true,
                'data' => []
            ]);
        }

        $categories = Category::whereIn('id', $categoryIds)->get();

        $data = $categories->map(function ($category) {
            $products = filter_products(Product::where('category_id', $category->id))
                ->latest()
                ->take(12)
                ->get();

            return [
                'id' => $category->id,
                'name' => $category->getTranslation('name'),
                'slug' => $category->slug,
                'banner' => uploaded_asset($category->banner),
                'icon' => uploaded_asset($category->icon),
                'cover_image' => $category->coverImage ? uploaded_asset($category->coverImage->id) : null,
                'products' => ProductResource::collection($products),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data
        ]);
    }

   public function categorySliderBanner($slug)
{
    // Find category by slug
    $category = Category::where('slug', $slug)->first();

    if (!$category) {
        return response()->json([
            'success' => false,
            'message' => 'Category not found'
        ], 404);
    }

    // Decode JSON fields from the category
    $image_ids = json_decode($category->header_banner_images, true) ?? [];
    $link_values = json_decode($category->header_banner_links, true) ?? [];

    // Map banners with image and link
    $header_banners = [];
    foreach ($image_ids as $key => $media_id) {
        $header_banners[] = [
            'image' => $media_id ? uploaded_asset($media_id) : null,
            'link'  => $link_values[$key] ?? null,
        ];
    }

    return response()->json([
        'success' => true,
        'category' => [
            'id'    => $category->id,
            'name'  => $category->name,
            'slug'  => $category->slug,
        ],
        'banners' => $header_banners
    ]);
}


}
