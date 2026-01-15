<?php

namespace App\Models\Entities;

require_once __DIR__ . '/../BaseModel.php';

use App\Models\BaseModel;

class ReviewImage extends BaseModel
{
    protected $table = 'review_images';
    protected $primaryKey = 'id';
    protected $fillable = [
        'review_id', 'image_url', 'thumbnail_url', 'alt_text',
        'sort_order'
    ];
    protected $hidden = [];
    protected $casts = [
        'sort_order' => 'integer'
    ];
    protected $timestamps = true;
    protected $softDeletes = false;

    // Relationships
    public function review()
    {
        return $this->belongsTo(ProductReview::class, 'review_id');
    }

    // Scopes
    public function scopeByReview($query, $reviewId)
    {
        return $query->where('review_id', $reviewId);
    }

    public function scopeSorted($query)
    {
        return $query->orderBy('sort_order');
    }

    // Helper methods
    public function getImagePath()
    {
        return $this->image_url;
    }

    public function getThumbnailPath()
    {
        return $this->thumbnail_url ?: $this->image_url;
    }
}