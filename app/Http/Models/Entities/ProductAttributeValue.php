<?php

namespace App\Models\Entities;

require_once __DIR__ . '/../BaseModel.php';

use App\Models\BaseModel;

class ProductAttributeValue extends BaseModel
{
    protected $table = 'product_attribute_values';
    protected $primaryKey = 'id';
    protected $fillable = [
        'uuid', 'attribute_id', 'value', 'display_value',
        'color_code', 'image_url', 'hex_color', 'sort_order'
    ];
    protected $hidden = [];
    protected $casts = [
        'sort_order' => 'integer'
    ];
    protected $timestamps = true;
    protected $softDeletes = false;

    // Relationships
    public function attribute()
    {
        return $this->belongsTo(ProductAttribute::class, 'attribute_id');
    }

    public function variants()
    {
        return $this->belongsToMany(ProductVariant::class, 'variant_attributes', 'value_id', 'variant_id');
    }

    // Scopes
    public function scopeByAttribute($query, $attributeId)
    {
        return $query->where('attribute_id', $attributeId);
    }

    public function scopeColors($query)
    {
        return $query->whereNotNull('color_code');
    }

    public function scopeSizes($query)
    {
        return $query->whereNull('color_code')->whereNull('image_url');
    }

    // Helper methods
    public function getDisplayName()
    {
        return $this->display_value ?: $this->value;
    }

    public function hasColor()
    {
        return !empty($this->color_code) || !empty($this->hex_color);
    }

    public function getColor()
    {
        if (!empty($this->hex_color)) {
            return $this->hex_color;
        }
        return $this->color_code;
    }

    public function hasImage()
    {
        return !empty($this->image_url);
    }

    public function getImageUrl()
    {
        return $this->image_url ?: null;
    }
}