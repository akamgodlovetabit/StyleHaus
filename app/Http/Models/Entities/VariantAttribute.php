<?php

namespace App\Models\Entities;

require_once __DIR__ . '/../BaseModel.php';

use App\Models\BaseModel;

class VariantAttribute extends BaseModel
{
    protected $table = 'variant_attributes';
    protected $primaryKey = 'id';
    protected $fillable = [
        'variant_id', 'attribute_id', 'value_id', 'product_id'
    ];
    protected $hidden = [];
    protected $casts = [];
    protected $timestamps = true;
    protected $softDeletes = false;

    // Relationships
    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function attribute()
    {
        return $this->belongsTo(ProductAttribute::class, 'attribute_id');
    }

    public function attributeValue()
    {
        return $this->belongsTo(ProductAttributeValue::class, 'value_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    // Helper methods
    public function getAttributeName()
    {
        return $this->attribute ? $this->attribute->name : null;
    }

    public function getValueName()
    {
        return $this->attributeValue ? $this->attributeValue->getDisplayName() : null;
    }
}