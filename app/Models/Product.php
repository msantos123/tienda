<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id', 'subcategory_id', 'sku', 'name', 'slug', 'description', 
        'price', 'sale_price', 'show_price', 'stock', 'show_stock', 'status', 'images', 'video_url', 'facebook_url', 'youtube_url', 'instagram_url', 'views', 'video_clicks', 'whatsapp_clicks', 'likes', 'sales_count'
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'show_price' => 'boolean',
        'show_stock' => 'boolean',
        'status' => 'boolean',
        'images' => 'array',
        'views' => 'integer',
        'video_clicks' => 'integer',
        'whatsapp_clicks' => 'integer',
        'likes' => 'integer',
        'sales_count' => 'integer',
    ];

    protected $appends = ['image_urls'];

    public function getImageUrlsAttribute()
    {
        if (empty($this->images)) {
            return [];
        }
        return array_map(function ($path) {
            return \Illuminate\Support\Facades\Storage::url($path);
        }, $this->images);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(Subcategory::class);
    }

    public function attributeValues(): HasMany
    {
        return $this->hasMany(ProductAttributeValue::class);
    }
}
