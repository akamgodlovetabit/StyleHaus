<?php

namespace App\Models\Entities;

require_once __DIR__ . '/../BaseModel.php';

use App\Models\BaseModel;

class ProductCategory extends BaseModel
{
    protected $table = 'product_categories';
    protected $primaryKey = 'id';
    protected $fillable = [
        'product_id', 'category_id', 'is_primary'
    ];
    protected $hidden = [];
    protected $casts = [
        'is_primary' => 'boolean'
    ];
    protected $timestamps = true;
    protected $softDeletes = false;

    // Relationships
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    // Scopes
    public function scopePrimary($query)
    {
        return $query->where('is_primary', true);
    }

    // Helper methods
    public function getCategoryName()
    {
        return $this->category ? $this->category->name : null;
    }

    public function getProductName()
    {
        return $this->product ? $this->product->name : null;
    }
}