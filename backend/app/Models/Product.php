<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'category_id', 'brand_id', 'name', 'slug', 'description',
        'price', 'sale_price', 'thumbnail', 'gender', 'is_featured', 'is_active',
    ];

    protected $casts = [
        'price' => 'integer',
        'sale_price' => 'integer',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
    ];

    // Tự thêm trường final_price (giá bán thực tế) vào JSON
    protected $appends = ['final_price'];

    public function getFinalPriceAttribute(): int
    {
        return (int) ($this->sale_price ?? $this->price);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }
}
