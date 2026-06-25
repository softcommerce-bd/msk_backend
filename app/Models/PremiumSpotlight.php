<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PremiumSpotlight extends Model
{
    use HasFactory;

    protected $fillable = [
        'left_product_id',
        'right_product_id',
        'offer_title',
        'discount_text',
        'subtitle',
        'button_text',
        'button_link',
        'background_image_id',
        'is_active'
    ];

    protected $casts = [
        'is_active' => 'boolean'
    ];

    public function leftProduct()
    {
        return $this->belongsTo(Product::class, 'left_product_id');
    }

    public function rightProduct()
    {
        return $this->belongsTo(Product::class, 'right_product_id');
    }

    public function backgroundImage()
    {
        return $this->belongsTo(Upload::class, 'background_image_id');
    }
}
