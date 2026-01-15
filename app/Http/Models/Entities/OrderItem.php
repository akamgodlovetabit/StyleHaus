<?php

namespace App\Models\Entities;

require_once __DIR__ . '/../BaseModel.php';

use App\Models\BaseModel;

class OrderItem extends BaseModel
{
    protected $table = 'order_items';
    protected $primaryKey = 'id';
    protected $fillable = [
        'order_id', 'product_id', 'variant_id', 'sku', 'name',
        'description', 'quantity', 'unit_price', 'total_price',
        'tax_amount', 'discount_amount', 'weight', 'image_url',
        'product_options', 'customizations'
    ];
    protected $hidden = [];
    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'float',
        'total_price' => 'float',
        'tax_amount' => 'float',
        'discount_amount' => 'float',
        'weight' => 'float',
        'product_options' => 'json',
        'customizations' => 'json'
    ];
    protected $timestamps = true;
    protected $softDeletes = false;

    // Relationships
    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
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
    public function scopeByOrder($query, $orderId)
    {
        return $query->where('order_id', $orderId);
    }

    public function scopeByProduct($query, $productId)
    {
        return $query->where('product_id', $productId);
    }

    // Helper methods
    public function getProductName()
    {
        return $this->name ?: ($this->product ? $this->product->name : 'Unknown Product');
    }

    public function getVariantName()
    {
        if ($this->variant) {
            return $this->variant->getVariationName();
        }
        
        if ($this->product_options) {
            $options = json_decode($this->product_options, true);
            if (is_array($options)) {
                return implode(' / ', array_column($options, 'value'));
            }
        }
        
        return null;
    }

    public function getFullProductName()
    {
        $name = $this->getProductName();
        $variantName = $this->getVariantName();
        
        if ($variantName) {
            $name .= ' - ' . $variantName;
        }
        
        return $name;
    }

    public function getImageUrl()
    {
        if ($this->image_url) {
            return $this->image_url;
        }
        
        if ($this->variant) {
            return $this->variant->getImageUrl();
        }
        
        if ($this->product) {
            $primaryImage = $this->product->getPrimaryImage();
            return $primaryImage ? $primaryImage->image_url : null;
        }
        
        return null;
    }

    public function getThumbnailUrl()
    {
        $imageUrl = $this->getImageUrl();
        if (!$imageUrl) {
            return null;
        }
        
        // You might want to implement a thumbnail generation logic here
        return $imageUrl;
    }

    public function getProductUrl()
    {
        if ($this->product) {
            return '/products/' . $this->product->slug;
        }
        return null;
    }

    public function getFormattedUnitPrice()
    {
        return $this->order ? $this->order->formatCurrency($this->unit_price) : '$' . number_format($this->unit_price, 2);
    }

    public function getFormattedTotalPrice()
    {
        return $this->order ? $this->order->formatCurrency($this->total_price) : '$' . number_format($this->total_price, 2);
    }

    public function getFormattedTax()
    {
        return $this->order ? $this->order->formatCurrency($this->tax_amount) : '$' . number_format($this->tax_amount, 2);
    }

    public function getFormattedDiscount()
    {
        return $this->order ? $this->order->formatCurrency($this->discount_amount) : '$' . number_format($this->discount_amount, 2);
    }

    public function getPriceBeforeDiscount()
    {
        return $this->unit_price * $this->quantity;
    }

    public function getDiscountPercentage()
    {
        $original = $this->getPriceBeforeDiscount();
        if ($original > 0) {
            return round(($this->discount_amount / $original) * 100, 2);
        }
        return 0;
    }

    public function getTaxRate()
    {
        $taxable = $this->total_price - $this->discount_amount;
        if ($taxable > 0) {
            return round(($this->tax_amount / $taxable) * 100, 2);
        }
        return 0;
    }

    public function getProductOptions()
    {
        if (!$this->product_options) {
            return [];
        }
        
        $options = json_decode($this->product_options, true);
        return is_array($options) ? $options : [];
    }

    public function getCustomizations()
    {
        if (!$this->customizations) {
            return [];
        }
        
        $customizations = json_decode($this->customizations, true);
        return is_array($customizations) ? $customizations : [];
    }

    public function hasCustomizations()
    {
        return !empty($this->getCustomizations());
    }

    public function getWeightTotal()
    {
        return $this->weight * $this->quantity;
    }

    public function canBeReviewed()
    {
        if (!$this->order || !$this->order->isCompleted()) {
            return false;
        }
        
        // Check if review already exists
        $existingReview = ProductReview::where('order_id', $this->order_id)
            ->where('product_id', $this->product_id)
            ->first();
            
        return !$existingReview;
    }

    public function getReviewUrl()
    {
        if ($this->product) {
            return '/products/' . $this->product->slug . '/reviews/create?order=' . $this->order_id;
        }
        return null;
    }
}