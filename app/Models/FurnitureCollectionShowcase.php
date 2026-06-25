<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FurnitureCollectionShowcase extends Model
{
    use HasFactory;

    protected $fillable = [
        'short_description',
        'category_ids',
        'is_active'
    ];

    protected $casts = [
        'category_ids' => 'array',
        'is_active' => 'boolean'
    ];


    public function categories()
    {
        return Category::whereIn('id', $this->category_ids ?? [])->get();
    }
}
