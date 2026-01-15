<?php

namespace App\Models\Entities;


require_once __DIR__ . '/../BaseModel.php';

use App\Models\BaseModel;

class ProductReview extends BaseModel
{
    protected $table = 'product_reviews';
    protected $primaryKey = 'id';
    protected $fillable = [
        'uuid', 'product_id', 'user_id', 'order_id', 'rating',
        'title', 'comment', 'pros', 'cons', 'is_approved',
        'is_featured', 'verified_purchase', 'helpful_count',
        'not_helpful_count', 'response', 'response_date'
    ];
    protected $hidden = ['deleted_at'];
    protected $casts = [
        'rating' => 'integer',
        'is_approved' => 'boolean',
        'is_featured' => 'boolean',
        'verified_purchase' => 'boolean',
        'helpful_count' => 'integer',
        'not_helpful_count' => 'integer',
        'response_date' => 'datetime'
    ];
    protected $timestamps = true;
    protected $softDeletes = false;

    // Relationships
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function images()
    {
        return $this->hasMany(ReviewImage::class, 'review_id');
    }

    // Scopes
    public function scopeApproved($query)
    {
        return $query->where('is_approved', true);
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function scopeVerified($query)
    {
        return $query->where('verified_purchase', true);
    }

    public function scopeByRating($query, $rating)
    {
        return $query->where('rating', $rating);
    }

    public function scopeByProduct($query, $productId)
    {
        return $query->where('product_id', $productId);
    }

    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeRecent($query, $days = 30)
    {
        return $query->where('created_at', '>=', date('Y-m-d', strtotime("-$days days")));
    }

    // Helper methods
    public function getUserName()
    {
        return $this->user ? $this->user->getDisplayName() : 'Anonymous';
    }

    public function getRatingStars()
    {
        return str_repeat('★', $this->rating) . str_repeat('☆', 5 - $this->rating);
    }

    public function getRatingClass()
    {
        if ($this->rating >= 4) {
            return 'rating-high';
        } elseif ($this->rating >= 3) {
            return 'rating-medium';
        } else {
            return 'rating-low';
        }
    }

    public function getHelpfulnessScore()
    {
        $total = $this->helpful_count + $this->not_helpful_count;
        if ($total === 0) {
            return 0;
        }
        return round(($this->helpful_count / $total) * 100);
    }

    public function hasResponse()
    {
        return !empty($this->response);
    }

    public function getResponseDateFormatted()
    {
        return $this->response_date ? $this->response_date->format('M d, Y') : null;
    }

    public function getReviewImages()
    {
        return $this->images()->get();
    }

    public function markHelpful($helpful = true)
    {
        if ($helpful) {
            $this->helpful_count++;
        } else {
            $this->not_helpful_count++;
        }
        return $this->save();
    }

    public function getTimeAgo()
    {
        $now = new \DateTime();
        $created = new \DateTime($this->created_at);
        $interval = $now->diff($created);
        
        if ($interval->y > 0) {
            return $interval->y . ' year' . ($interval->y > 1 ? 's' : '') . ' ago';
        } elseif ($interval->m > 0) {
            return $interval->m . ' month' . ($interval->m > 1 ? 's' : '') . ' ago';
        } elseif ($interval->d > 0) {
            return $interval->d . ' day' . ($interval->d > 1 ? 's' : '') . ' ago';
        } elseif ($interval->h > 0) {
            return $interval->h . ' hour' . ($interval->h > 1 ? 's' : '') . ' ago';
        } elseif ($interval->i > 0) {
            return $interval->i . ' minute' . ($interval->i > 1 ? 's' : '') . ' ago';
        } else {
            return 'Just now';
        }
    }
}