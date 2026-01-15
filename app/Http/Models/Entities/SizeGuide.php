<?php

namespace App\Models\Entities;

require_once __DIR__ . '/../BaseModel.php';

use App\Models\BaseModel;

class SizeGuide extends BaseModel
{
    protected $table = 'size_guides';
    protected $primaryKey = 'id';
    protected $fillable = [
        'uuid', 'category_id', 'brand_id', 'gender', 'title',
        'description', 'size_chart_data', 'measurement_guide',
        'fit_notes', 'is_active', 'sort_order'
    ];
    protected $hidden = [];
    protected $casts = [
        'size_chart_data' => 'json',
        'is_active' => 'boolean',
        'sort_order' => 'integer'
    ];
    protected $timestamps = true;
    protected $softDeletes = false;

    // Relationships
    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByCategory($query, $categoryId)
    {
        return $query->where('category_id', $categoryId);
    }

    public function scopeByBrand($query, $brandId)
    {
        return $query->where('brand_id', $brandId);
    }

    public function scopeByGender($query, $gender)
    {
        return $query->where('gender', $gender);
    }

    // Helper methods
    public function getSizeChart()
    {
        return $this->size_chart_data ? json_decode($this->size_chart_data, true) : [];
    }

    public function hasSizeChart()
    {
        return !empty($this->size_chart_data);
    }

    public function getMeasurementGuide()
    {
        return $this->measurement_guide ?: 'Standard measurements apply.';
    }

    public function getApplicableCategories()
    {
        if ($this->category) {
            return [$this->category->name];
        }
        return [];
    }
}