<?php

namespace App\Models\Entities;

require_once __DIR__ . '/../BaseModel.php';

use App\Models\BaseModel;

class ProductAttribute extends BaseModel
{
    protected $table = 'product_attributes';
    protected $primaryKey = 'id';
    protected $fillable = [
        'uuid', 'name', 'slug', 'type', 'display_type', 
        'is_required', 'is_filterable', 'is_visible', 'sort_order'
    ];
    protected $hidden = [];
    protected $casts = [
        'is_required' => 'boolean',
        'is_filterable' => 'boolean',
        'is_visible' => 'boolean',
        'sort_order' => 'integer'
    ];
    protected $timestamps = true;
    protected $softDeletes = false;

    // Relationships
    public function values()
    {
        return $this->hasMany(ProductAttributeValue::class, 'attribute_id');
    }

    public function products()
    {
        return $this->belongsToMany(Product::class, 'variant_attributes', 'attribute_id', 'product_id');
    }

    public function variants()
    {
        return $this->hasManyThrough(ProductVariant::class, VariantAttribute::class, 'attribute_id', 'id', 'id', 'variant_id');
    }

    // Scopes
    public function scopeFilterable($query)
    {
        return $query->where('is_filterable', true);
    }

    public function scopeVisible($query)
    {
        return $query->where('is_visible', true);
    }

    public function scopeRequired($query)
    {
        return $query->where('is_required', true);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    // Helper methods
    public function getDisplayValues()
    {
        return $this->values()->orderBy('sort_order')->get();
    }

    public function getValueOptions()
    {
        return $this->values()
            ->select('value', 'display_value', 'color_code', 'image_url', 'sort_order')
            ->orderBy('sort_order')
            ->get();
    }

    public function getColorValues()
    {
        return $this->values()
            ->whereNotNull('color_code')
            ->orderBy('sort_order')
            ->get();
    }

    public function getSizeValues()
    {
        return $this->values()
            ->whereNull('color_code')
            ->whereNull('image_url')
            ->orderBy('sort_order')
            ->get();
    }

    public function isColorAttribute()
    {
        return strtolower($this->type) === 'color';
    }

    public function isSizeAttribute()
    {
        return strtolower($this->type) === 'size';
    }

    public function getTypeLabel()
    {
        return ucfirst($this->type);
    }

    public function hasVisualDisplay()
    {
        return in_array(strtolower($this->display_type), ['color', 'image', 'swatch']);
    }

    public function getVisualValues()
    {
        return $this->values()
            ->whereNotNull('color_code')
            ->orWhereNotNull('image_url')
            ->orderBy('sort_order')
            ->get();
    }
}