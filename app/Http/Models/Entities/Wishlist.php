<?php

namespace App\Models\Entities;

require_once __DIR__ . '/../BaseModel.php';

use App\Models\BaseModel;

class Wishlist extends BaseModel
{
    protected $table = 'wishlists';
    protected $primaryKey = 'id';
    protected $fillable = [
        'user_id', 'product_id', 'variant_id', 'notes', 'priority'
    ];
    protected $hidden = [];
    protected $casts = [
        'priority' => 'integer'
    ];
    protected $timestamps = true;
    protected $softDeletes = false;

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    // Scopes
    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeByProduct($query, $productId)
    {
        return $query->where('product_id', $productId);
    }

    public function scopeHighPriority($query)
    {
        return $query->where('priority', '>=', 8);
    }

    public function scopeSorted($query)
    {
        return $query->orderBy('priority', 'desc')->orderBy('created_at', 'desc');
    }

    // Helper methods
    public function getProductName()
    {
        return $this->product ? $this->product->name : null;
    }

    public function getProductPrice()
    {
        return $this->product ? $this->product->price : null;
    }

    public function getProductImage()
    {
        if ($this->variant && $this->variant->getImageUrl()) {
            return $this->variant->getImageUrl();
        }
        return $this->product ? $this->product->getPrimaryImage() : null;
    }

    public function getProductUrl()
    {
        return $this->product ? '/products/' . $this->product->slug : null;
    }

    public function getVariantName()
    {
        return $this->variant ? $this->variant->getVariationName() : null;
    }

    public function isHighPriority()
    {
        return $this->priority >= 8;
    }

    public function isMediumPriority()
    {
        return $this->priority >= 5 && $this->priority < 8;
    }

    public function isLowPriority()
    {
        return $this->priority < 5;
    }

    public function getPriorityLabel()
    {
        if ($this->isHighPriority()) {
            return 'High';
        } elseif ($this->isMediumPriority()) {
            return 'Medium';
        } else {
            return 'Low';
        }
    }
}