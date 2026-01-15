<?php

namespace App\Models\Entities;

require_once __DIR__ . '/../BaseModel.php';

use App\Models\BaseModel;

class Brand extends BaseModel
{
    protected $table = 'brands';
    protected $primaryKey = 'id';
    protected $fillable = [
        'uuid', 'name', 'slug', 'description', 'story', 'logo_url',
        'banner_url', 'website_url', 'founded_year', 'origin_country',
        'is_active', 'is_featured', 'is_sustainable', 'sort_order',
        'meta_title', 'meta_description'
    ];
    protected $hidden = [];
    protected $casts = [
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'is_sustainable' => 'boolean',
        'founded_year' => 'integer',
        'sort_order' => 'integer'
    ];
    protected $timestamps = true;
    protected $softDeletes = false;

    // Relationships
    public function products()
    {
        return $this->hasMany(Product::class, 'brand_id');
    }

    public function sizeGuides()
    {
        return $this->hasMany(SizeGuide::class, 'brand_id');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function scopeSustainable($query)
    {
        return $query->where('is_sustainable', true);
    }

    // Helper methods
    public function getProductCount()
    {
        return $this->products()->count();
    }

    public function getActiveProductCount()
    {
        return $this->products()
            ->where('status', 'active')
            ->where('is_active', true)
            ->count();
    }

    public function getAverageRating()
    {
        $products = $this->products()
            ->selectRaw('AVG(product_reviews.rating) as avg_rating')
            ->join('product_reviews', 'products.id', '=', 'product_reviews.product_id')
            ->where('product_reviews.is_approved', true)
            ->first();
            
        return $products ? round($products['avg_rating'], 1) : 0;
    }
}