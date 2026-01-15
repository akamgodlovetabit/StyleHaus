<?php

namespace App\Models\Entities;

require_once __DIR__ . '/../BaseModel.php';

use App\Models\BaseModel;

class Product extends BaseModel
{
    protected $table = 'products';
    protected $primaryKey = 'id';
    protected $fillable = [
        'uuid', 'vendor_id', 'brand_id', 'name', 'slug', 'description',
        'short_description', 'sku', 'barcode', 'model_number', 'price',
        'compare_price', 'cost_price', 'margin', 'quantity', 'low_stock_threshold',
        'track_quantity', 'allow_backorders', 'is_digital', 'download_url',
        'weight', 'weight_unit', 'length', 'width', 'height', 'dimensions_unit',
        'gender', 'age_group', 'season', 'year_season', 'collection',
        'material_composition', 'care_instructions', 'origin_country',
        'is_sustainable', 'sustainability_features', 'eco_certifications',
        'carbon_footprint', 'status', 'visibility', 'is_featured', 'is_new',
        'is_bestseller', 'is_trending', 'is_on_sale', 'published_at',
        'new_until_date', 'sale_start_date', 'sale_end_date', 'meta_title',
        'meta_description', 'search_keywords', 'canonical_url', 'vendor_sku',
        'vendor_price', 'vendor_notes'
    ];
    protected $hidden = ['deleted_at', 'vendor_notes', 'cost_price', 'margin'];
    protected $casts = [
        'price' => 'float',
        'compare_price' => 'float',
        'cost_price' => 'float',
        'margin' => 'float',
        'quantity' => 'integer',
        'low_stock_threshold' => 'integer',
        'track_quantity' => 'boolean',
        'allow_backorders' => 'boolean',
        'is_digital' => 'boolean',
        'weight' => 'float',
        'length' => 'float',
        'width' => 'float',
        'height' => 'float',
        'carbon_footprint' => 'float',
        'is_featured' => 'boolean',
        'is_new' => 'boolean',
        'is_bestseller' => 'boolean',
        'is_trending' => 'boolean',
        'is_on_sale' => 'boolean',
        'material_composition' => 'json',
        'sustainability_features' => 'json',
        'eco_certifications' => 'json',
        'published_at' => 'datetime',
        'new_until_date' => 'date',
        'sale_start_date' => 'date',
        'sale_end_date' => 'date'
    ];
    protected $timestamps = true;
    protected $softDeletes = true;

    // Relationships
    public function vendor()
    {
        return $this->belongsTo(VendorProfile::class, 'vendor_id');
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'product_categories', 'product_id', 'category_id');
    }

    public function primaryCategory()
    {
        return $this->belongsToMany(Category::class, 'product_categories', 'product_id', 'category_id')
            ->wherePivot('is_primary', true);
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class, 'product_id')->orderBy('sort_order');
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class, 'product_id');
    }

    public function reviews()
    {
        return $this->hasMany(ProductReview::class, 'product_id')
            ->where('is_approved', true);
    }

    public function attributes()
    {
        return $this->belongsToMany(ProductAttribute::class, 'variant_attributes', 'product_id', 'attribute_id')
            ->withPivot('value_id');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function scopeNew($query)
    {
        return $query->where('is_new', true);
    }

    public function scopeBestseller($query)
    {
        return $query->where('is_bestseller', true);
    }

    public function scopeTrending($query)
    {
        return $query->where('is_trending', true);
    }

    public function scopeOnSale($query)
    {
        return $query->where('is_on_sale', true)
            ->where(function($q) {
                $q->whereNull('sale_end_date')
                  ->orWhere('sale_end_date', '>=', date('Y-m-d'));
            });
    }

    public function scopeInStock($query)
    {
        return $query->where(function($q) {
            $q->where('quantity', '>', 0)
              ->orWhere('allow_backorders', true);
        });
    }

    public function scopeLowStock($query)
    {
        return $query->whereColumn('quantity', '<=', 'low_stock_threshold')
            ->where('track_quantity', true);
    }

    public function scopeByGender($query, $gender)
    {
        return $query->where('gender', $gender);
    }

    public function scopeByCategory($query, $categoryId)
    {
        return $query->whereHas('categories', function($q) use ($categoryId) {
            $q->where('categories.id', $categoryId);
        });
    }

    public function scopeByBrand($query, $brandId)
    {
        return $query->where('brand_id', $brandId);
    }

    public function scopeSearch($query, $searchTerm)
    {
        return $query->where(function($q) use ($searchTerm) {
            $q->where('name', 'LIKE', "%{$searchTerm}%")
              ->orWhere('description', 'LIKE', "%{$searchTerm}%")
              ->orWhere('search_keywords', 'LIKE', "%{$searchTerm}%");
        });
    }

    // Helper methods
    public function getDiscountPercentage()
    {
        if ($this->compare_price && $this->compare_price > $this->price) {
            return round((($this->compare_price - $this->price) / $this->compare_price) * 100);
        }
        return 0;
    }

    public function getStockStatus()
    {
        if (!$this->track_quantity) {
            return 'available';
        }

        if ($this->quantity > 0) {
            if ($this->quantity <= $this->low_stock_threshold) {
                return 'low_stock';
            }
            return 'in_stock';
        }

        if ($this->allow_backorders) {
            return 'backorder';
        }

        return 'out_of_stock';
    }

    public function getAverageRating()
    {
        $reviews = $this->reviews()->selectRaw('AVG(rating) as avg_rating')->first();
        return $reviews ? round($reviews['avg_rating'], 1) : 0;
    }

    public function getReviewCount()
    {
        return $this->reviews()->count();
    }

    public function getPrimaryImage()
    {
        return $this->images()->where('is_primary', true)->first();
    }

    public function getGalleryImages()
    {
        return $this->images()->where('image_type', 'gallery')->get();
    }

    public function isOnSale()
    {
        if (!$this->is_on_sale) {
            return false;
        }

        $now = date('Y-m-d');
        if ($this->sale_start_date && $this->sale_start_date > $now) {
            return false;
        }

        if ($this->sale_end_date && $this->sale_end_date < $now) {
            return false;
        }

        return true;
    }

    public function isNew()
    {
        if (!$this->is_new) {
            return false;
        }

        if ($this->new_until_date && $this->new_until_date < date('Y-m-d')) {
            return false;
        }

        return true;
    }

    public function getAvailableVariants()
    {
        return $this->variants()
            ->where('is_active', true)
            ->where(function($q) {
                $q->where('quantity', '>', 0)
                  ->orWhere($this->allow_backorders, true);
            })
            ->get();
    }

    public function getAttributeOptions($attributeId)
    {
        return $this->variants()
            ->join('variant_attributes', 'product_variants.id', '=', 'variant_attributes.variant_id')
            ->join('product_attribute_values', 'variant_attributes.value_id', '=', 'product_attribute_values.id')
            ->where('variant_attributes.attribute_id', $attributeId)
            ->where('product_variants.is_active', true)
            ->select('product_attribute_values.*')
            ->distinct()
            ->get();
    }

    public function getColorOptions()
    {
        return $this->getAttributeOptions(1); // Assuming color is attribute_id 1
    }

    public function getSizeOptions()
    {
        return $this->getAttributeOptions(2); // Assuming size is attribute_id 2
    }
}