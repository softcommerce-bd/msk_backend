<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Resources\V2\CategoryCollection;
use App\Models\Category;

class SubCategoryController extends Controller
{
    public function index($id)
    {
        // dd($id);
        $subcategories = Category::where('parent_id', $id)->get();
        // dd($subcategories);
        return new CategoryCollection(Category::where('parent_id', $id)->get());
    }
}
