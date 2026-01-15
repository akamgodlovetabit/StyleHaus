<?php

namespace App\Models\Entities;

require_once __DIR__ . '/../BaseModel.php';

use App\Models\BaseModel;

class ProductVariant extends BaseModel
{
    protected $table = 'product_variants';
    protected $primaryKey = 'id';
    protected $fillable = [
        'uuid', 'product_id', 'sku', 'barcode', 'price',
        'compare_price', 'cost_price', 'quantity', 'low_stock_threshold',
        'weight', 'length', 'width', 'height', 'image_url',
        'is_active', 'is_default', 'sort_order'
    ];
    protected $hidden = ['deleted_at', 'cost_price'];
    protected $casts = [
        'price' => 'float',
        'compare_price' => 'float',
        'cost_price' => 'float',
        'quantity' => 'integer',
        'low_stock_threshold' => 'integer',
        'weight' => 'float',
        'length' => 'float',
        'width' => 'float',
        'height' => 'float',
        'is_active' => 'boolean',
        'is_default' => 'boolean',
        'sort_order' => 'integer'
    ];
    protected $timestamps = true;
    protected $softDeletes = false;

    // Relationships
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function attributes()
    {
        return $this->belongsToMany(ProductAttributeValue::class, 'variant_attributes', 'variant_id', 'value_id')
            ->withPivot('attribute_id');
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class, 'variant_id');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }

    public function scopeInStock($query)
    {
        return $query->where('quantity', '>', 0);
    }

    public function scopeLowStock($query)
    {
        return $query->whereColumn('quantity', '<=', 'low_stock_threshold');
    }

    public function scopeByProduct($query, $productId)
    {
        return $query->where('product_id', $productId);
    }

    public function scopeSorted($query)
    {
        return $query->orderBy('sort_order')->orderBy('created_at');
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
        if ($this->quantity > 0) {
            if ($this->quantity <= $this->low_stock_threshold) {
                return 'low_stock';
            }
            return 'in_stock';
        }
        return 'out_of_stock';
    }

    public function isInStock()
    {
        return $this->quantity > 0;
    }

    public function isLowStock()
    {
        return $this->quantity > 0 && $this->quantity <= $this->low_stock_threshold;
    }

    public function getAttributeString()
    {
        $attributes = $this->attributes()->with('attribute')->get();
        $parts = [];
        
        foreach ($attributes as $attributeValue) {
            if ($attributeValue->attribute) {
                $parts[] = $attributeValue->getDisplayName();
            }
        }
        
        return implode(' / ', $parts);
    }

    public function getAttributesArray()
    {
        $attributes = $this->attributes()->with('attribute')->get();
        $result = [];
        
        foreach ($attributes as $attributeValue) {
            if ($attributeValue->attribute) {
                $result[] = [
                    'attribute_id' => $attributeValue->attribute->id,
                    'attribute_name' => $attributeValue->attribute->name,
                    'value_id' => $attributeValue->id,
                    'value' => $attributeValue->getDisplayName(),
                    'color_code' => $attributeValue->color_code,
                    'image_url' => $attributeValue->image_url
                ];
            }
        }
        
        return $result;
    }

    public function getPrimaryImage()
    {
        return $this->images()->where('is_primary', true)->first()
            ?: $this->product->getPrimaryImage();
    }

    public function getImageUrl()
    {
        if ($this->image_url) {
            return $this->image_url;
        }
        
        $primaryImage = $this->getPrimaryImage();
        return $primaryImage ? $primaryImage->image_url : null;
    }

    public function getVariationName()
    {
        $attributes = $this->getAttributesArray();
        $names = array_column($attributes, 'value');
        return implode(' - ', $names);
    }
}