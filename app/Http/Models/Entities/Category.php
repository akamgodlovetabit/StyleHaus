<?php

namespace App\Models\Entities;

require_once __DIR__ . '/../BaseModel.php';

use App\Models\BaseModel;

class Category extends BaseModel
{
    protected $table = 'categories';
    protected $primaryKey = 'id';
    protected $fillable = [
        'uuid', 'name', 'slug', 'description', 'parent_id', 
        'image_url', 'banner_url', 'icon', 'color', 'meta_title',
        'meta_description', 'sort_order', 'is_active', 'is_featured',
        'is_navigational'
    ];
    protected $hidden = ['deleted_at'];
    protected $casts = [
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'is_navigational' => 'boolean',
        'sort_order' => 'integer',
        'parent_id' => 'integer'
    ];
    protected $timestamps = true;
    protected $softDeletes = true;

    // Relationships
    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('sort_order');
    }

    public function products()
    {
        return $this->belongsToMany(Product::class, 'product_categories', 'category_id', 'product_id');
    }

    public function sizeGuides()
    {
        return $this->hasMany(SizeGuide::class, 'category_id');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function scopeNavigational($query)
    {
        return $query->where('is_navigational', true);
    }

    public function scopeRoot($query)
    {
        return $query->whereNull('parent_id');
    }

    public function scopeWithChildren($query)
    {
        return $query->with(['children' => function($q) {
            $q->active()->orderBy('sort_order');
        }]);
    }

    // Helper methods
    public function getFullPath()
    {
        $path = [$this->name];
        $parent = $this->parent;
        
        while ($parent) {
            array_unshift($path, $parent->name);
            $parent = $parent->parent;
        }
        
        return implode(' > ', $path);
    }

    public function getProductCount()
    {
        return $this->products()->count();
    }

    public function hasChildren()
    {
        return $this->children()->count() > 0;
    }

    public function isRoot()
    {
        return $this->parent_id === null;
    }

    public function getTree($includeInactive = false)
    {
        $categories = self::query()
            ->when(!$includeInactive, function($q) {
                $q->active();
            })
            ->orderBy('sort_order')
            ->get();

        return $this->buildTree($categories);
    }

    private function buildTree($categories, $parentId = null)
    {
        $tree = [];
        
        foreach ($categories as $category) {
            if ($category['parent_id'] == $parentId) {
                $children = $this->buildTree($categories, $category['id']);
                if ($children) {
                    $category['children'] = $children;
                }
                $tree[] = $category;
            }
        }
        
        return $tree;
    }

    // Relationship methods
    public function belongsTo($related, $foreignKey = null, $ownerKey = null)
    {
        // Simplified belongsTo implementation
        $foreignKey = $foreignKey ?: $this->getForeignKey();
        $ownerKey = $ownerKey ?: (new $related)->getKeyName();
        
        return (new $related)->find($this->{$foreignKey});
    }

    public function hasMany($related, $foreignKey = null, $localKey = null)
    {
        $foreignKey = $foreignKey ?: $this->getForeignKey();
        $localKey = $localKey ?: $this->getKeyName();
        
        return (new $related)->newQuery()
            ->where($foreignKey, $this->{$localKey});
    }

    public function belongsToMany($related, $table = null, $foreignPivotKey = null, $relatedPivotKey = null)
    {
        // Simplified many-to-many implementation
        $instance = new $related;
        $table = $table ?: $this->getJoinTableName($instance);
        $foreignPivotKey = $foreignPivotKey ?: $this->getForeignKey();
        $relatedPivotKey = $relatedPivotKey ?: $instance->getForeignKey();
        
        return $instance->newQuery()
            ->join($table, $instance->getTable() . '.id', '=', $table . '.' . $relatedPivotKey)
            ->where($table . '.' . $foreignPivotKey, $this->id);
    }

    protected function getForeignKey()
    {
        return strtolower(class_basename($this)) . '_id';
    }

    protected function getJoinTableName($related)
    {
        $models = [strtolower(class_basename($this)), strtolower(class_basename($related))];
        sort($models);
        return implode('_', $models);
    }

    public function getKeyName()
    {
        return $this->primaryKey;
    }

    public function getTable()
    {
        return $this->table;
    }
}