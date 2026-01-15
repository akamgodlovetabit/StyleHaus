I'll create a complete e-commerce system with all the necessary models, services, repositories, and controllers for your database schema. Here's the complete implementation:

## 1. Database Connection and Base Classes

### `app/Core/Database/Connection.php`
```php
<?php

namespace App\Core\Database;

use PDO;
use PDOException;
use Exception;

class Connection
{
    private static $instance = null;
    private $connection;

    private function __construct()
    {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            
            $this->connection = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_PERSISTENT => true,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
            ]);
            
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            throw new Exception("Database connection failed: " . $e->getMessage());
        }
    }

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance->connection;
    }

    public static function testConnection(): bool
    {
        try {
            self::getInstance();
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    public static function quote($value): string
    {
        return self::getInstance()->quote($value);
    }

    public static function lastInsertId(): string
    {
        return self::getInstance()->lastInsertId();
    }
}
```

### `app/Core/Database/QueryBuilder.php`
```php
<?php

namespace App\Core\Database;

use PDO;
use Exception;

class QueryBuilder
{
    protected $table;
    protected $connection;
    protected $query;
    protected $bindings = [];
    protected $select = '*';
    protected $where = [];
    protected $orderBy = [];
    protected $limit = null;
    protected $offset = null;
    protected $joins = [];
    protected $groupBy = [];

    public function __construct($table = null)
    {
        $this->connection = Connection::getInstance();
        if ($table) {
            $this->table = $table;
        }
    }

    public function table($table)
    {
        $this->table = $table;
        return $this;
    }

    public function select($columns = '*')
    {
        $this->select = is_array($columns) ? implode(', ', $columns) : $columns;
        return $this;
    }

    public function where($column, $operator = null, $value = null, $boolean = 'AND')
    {
        if (is_array($column)) {
            foreach ($column as $key => $val) {
                $this->where($key, '=', $val, $boolean);
            }
            return $this;
        }

        if (func_num_args() === 2) {
            $value = $operator;
            $operator = '=';
        }

        $this->where[] = [
            'column' => $column,
            'operator' => $operator,
            'value' => $value,
            'boolean' => $boolean
        ];

        $this->bindings[] = $value;
        return $this;
    }

    public function orWhere($column, $operator = null, $value = null)
    {
        return $this->where($column, $operator, $value, 'OR');
    }

    public function whereIn($column, $values)
    {
        $placeholders = implode(', ', array_fill(0, count($values), '?'));
        $this->where[] = [
            'column' => $column,
            'operator' => 'IN',
            'value' => '(' . $placeholders . ')',
            'boolean' => 'AND'
        ];

        foreach ($values as $value) {
            $this->bindings[] = $value;
        }

        return $this;
    }

    public function whereNull($column)
    {
        $this->where[] = [
            'column' => $column,
            'operator' => 'IS',
            'value' => 'NULL',
            'boolean' => 'AND'
        ];
        return $this;
    }

    public function whereNotNull($column)
    {
        $this->where[] = [
            'column' => $column,
            'operator' => 'IS NOT',
            'value' => 'NULL',
            'boolean' => 'AND'
        ];
        return $this;
    }

    public function orderBy($column, $direction = 'ASC')
    {
        $this->orderBy[] = "{$column} {$direction}";
        return $this;
    }

    public function latest($column = 'created_at')
    {
        return $this->orderBy($column, 'DESC');
    }

    public function limit($limit)
    {
        $this->limit = $limit;
        return $this;
    }

    public function offset($offset)
    {
        $this->offset = $offset;
        return $this;
    }

    public function join($table, $first, $operator, $second, $type = 'INNER')
    {
        $this->joins[] = "{$type} JOIN {$table} ON {$first} {$operator} {$second}";
        return $this;
    }

    public function leftJoin($table, $first, $operator, $second)
    {
        return $this->join($table, $first, $operator, $second, 'LEFT');
    }

    public function groupBy($columns)
    {
        $this->groupBy = is_array($columns) ? $columns : [$columns];
        return $this;
    }

    public function get($columns = null)
    {
        if ($columns) {
            $this->select($columns);
        }

        $sql = $this->toSql();
        $stmt = $this->connection->prepare($sql);
        $stmt->execute($this->bindings);

        return $stmt->fetchAll();
    }

    public function first($columns = null)
    {
        $this->limit(1);
        $results = $this->get($columns);
        return $results[0] ?? null;
    }

    public function find($id, $columns = ['*'])
    {
        return $this->where('id', $id)->first($columns);
    }

    public function findByUuid($uuid, $columns = ['*'])
    {
        return $this->where('uuid', $uuid)->first($columns);
    }

    public function count()
    {
        $this->select = 'COUNT(*) as count';
        $result = $this->first();
        return $result ? (int) $result['count'] : 0;
    }

    public function exists()
    {
        return $this->count() > 0;
    }

    public function insert(array $data)
    {
        $columns = implode(', ', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));

        $sql = "INSERT INTO {$this->table} ({$columns}) VALUES ({$placeholders})";
        $stmt = $this->connection->prepare($sql);

        foreach ($data as $key => $value) {
            $stmt->bindValue(":{$key}", $value);
        }

        $stmt->execute();
        return $this->connection->lastInsertId();
    }

    public function insertGetId(array $data)
    {
        $this->insert($data);
        return $this->connection->lastInsertId();
    }

    public function update(array $data)
    {
        $setClause = [];
        foreach ($data as $key => $value) {
            $setClause[] = "{$key} = :{$key}";
            $this->bindings[] = $value;
        }

        $setClause = implode(', ', $setClause);
        $whereClause = $this->buildWhereClause();

        $sql = "UPDATE {$this->table} SET {$setClause} {$whereClause}";
        $stmt = $this->connection->prepare($sql);

        // Bind update values first, then where conditions
        $bindingIndex = 0;
        foreach ($data as $key => $value) {
            $stmt->bindValue(":{$key}", $value);
            $bindingIndex++;
        }

        // Bind where conditions
        foreach ($this->bindings as $index => $value) {
            if ($index >= count($data)) {
                $stmt->bindValue($index + 1, $value);
            }
        }

        return $stmt->execute();
    }

    public function delete()
    {
        $whereClause = $this->buildWhereClause();
        $sql = "DELETE FROM {$this->table} {$whereClause}";
        $stmt = $this->connection->prepare($sql);
        
        foreach ($this->bindings as $index => $value) {
            $stmt->bindValue($index + 1, $value);
        }

        return $stmt->execute();
    }

    public function softDelete()
    {
        return $this->update(['deleted_at' => date('Y-m-d H:i:s')]);
    }

    public function toSql()
    {
        $sql = "SELECT {$this->select} FROM {$this->table}";

        if (!empty($this->joins)) {
            $sql .= ' ' . implode(' ', $this->joins);
        }

        $sql .= $this->buildWhereClause();

        if (!empty($this->groupBy)) {
            $sql .= ' GROUP BY ' . implode(', ', $this->groupBy);
        }

        if (!empty($this->orderBy)) {
            $sql .= ' ORDER BY ' . implode(', ', $this->orderBy);
        }

        if ($this->limit !== null) {
            $sql .= " LIMIT {$this->limit}";
        }

        if ($this->offset !== null) {
            $sql .= " OFFSET {$this->offset}";
        }

        return $sql;
    }

    protected function buildWhereClause()
    {
        if (empty($this->where)) {
            return '';
        }

        $whereParts = [];
        foreach ($this->where as $index => $condition) {
            $boolean = $index === 0 ? '' : $condition['boolean'];
            $whereParts[] = "{$boolean} {$condition['column']} {$condition['operator']} ?";
        }

        return ' WHERE ' . ltrim(implode(' ', $whereParts));
    }

    public function getBindings()
    {
        return $this->bindings;
    }

    public function reset()
    {
        $this->select = '*';
        $this->where = [];
        $this->orderBy = [];
        $this->limit = null;
        $this->offset = null;
        $this->joins = [];
        $this->groupBy = [];
        $this->bindings = [];
        return $this;
    }
}
```

## 2. Base Model

### `app/Models/BaseModel.php`
```php
<?php

namespace App\Models;

use App\Core\Database\QueryBuilder;
use App\Core\Database\Connection;
use Exception;

abstract class BaseModel
{
    protected $table;
    protected $primaryKey = 'id';
    protected $fillable = [];
    protected $hidden = [];
    protected $casts = [];
    protected $timestamps = true;
    protected $softDeletes = false;
    protected $queryBuilder;

    public function __construct()
    {
        $this->queryBuilder = new QueryBuilder($this->table);
    }

    public static function query()
    {
        $instance = new static();
        return $instance->newQuery();
    }

    public function newQuery()
    {
        return new QueryBuilder($this->table);
    }

    public static function all($columns = ['*'])
    {
        $instance = new static();
        return $instance->newQuery()->get($columns);
    }

    public static function find($id, $columns = ['*'])
    {
        $instance = new static();
        return $instance->newQuery()->find($id, $columns);
    }

    public static function findByUuid($uuid, $columns = ['*'])
    {
        $instance = new static();
        return $instance->newQuery()->where('uuid', $uuid)->first($columns);
    }

    public static function create(array $data)
    {
        $instance = new static();
        
        // Generate UUID if not provided
        if (!isset($data['uuid']) && in_array('uuid', $instance->fillable)) {
            $data['uuid'] = $instance->generateUuid();
        }
        
        // Set timestamps
        if ($instance->timestamps) {
            $data['created_at'] = date('Y-m-d H:i:s');
            $data['updated_at'] = date('Y-m-d H:i:s');
        }
        
        // Filter fillable fields
        $filteredData = array_intersect_key($data, array_flip($instance->fillable));
        
        $id = $instance->newQuery()->insertGetId($filteredData);
        return $instance->find($id);
    }

    public function update(array $data)
    {
        // Update timestamps
        if ($this->timestamps) {
            $data['updated_at'] = date('Y-m-d H:i:s');
        }
        
        // Filter fillable fields
        $filteredData = array_intersect_key($data, array_flip($this->fillable));
        
        $this->newQuery()
            ->where($this->primaryKey, $this->{$this->primaryKey})
            ->update($filteredData);
            
        return $this->find($this->{$this->primaryKey});
    }

    public function delete()
    {
        if ($this->softDeletes) {
            return $this->newQuery()
                ->where($this->primaryKey, $this->{$this->primaryKey})
                ->softDelete();
        }
        
        return $this->newQuery()
            ->where($this->primaryKey, $this->{$this->primaryKey})
            ->delete();
    }

    public function forceDelete()
    {
        return $this->newQuery()
            ->where($this->primaryKey, $this->{$this->primaryKey})
            ->delete();
    }

    public function restore()
    {
        if (!$this->softDeletes) {
            return false;
        }
        
        return $this->newQuery()
            ->where($this->primaryKey, $this->{$this->primaryKey})
            ->update(['deleted_at' => null]);
    }

    protected function generateUuid()
    {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff)
        );
    }

    public function toArray()
    {
        $data = get_object_vars($this);
        
        // Remove hidden fields
        foreach ($this->hidden as $field) {
            unset($data[$field]);
        }
        
        // Apply casts
        foreach ($this->casts as $field => $cast) {
            if (isset($data[$field])) {
                $data[$field] = $this->castAttribute($cast, $data[$field]);
            }
        }
        
        // Remove query builder
        unset($data['queryBuilder']);
        
        return $data;
    }

    public function toJson($options = 0)
    {
        return json_encode($this->toArray(), $options);
    }

    protected function castAttribute($cast, $value)
    {
        switch ($cast) {
            case 'int':
            case 'integer':
                return (int) $value;
            case 'float':
            case 'double':
                return (float) $value;
            case 'string':
                return (string) $value;
            case 'bool':
            case 'boolean':
                return (bool) $value;
            case 'array':
                return is_string($value) ? json_decode($value, true) : (array) $value;
            case 'json':
                return is_string($value) ? json_decode($value, true) : $value;
            case 'datetime':
                return $value instanceof \DateTime ? $value : new \DateTime($value);
            default:
                return $value;
        }
    }

    public function __toString()
    {
        return $this->toJson();
    }

    public function __get($name)
    {
        if (property_exists($this, $name)) {
            return $this->{$name};
        }
        
        return null;
    }

    public function __set($name, $value)
    {
        if (in_array($name, $this->fillable)) {
            $this->{$name} = $value;
        }
    }
}
```

## 3. Models

### `app/Models/Entities/Category.php`
```php
<?php

namespace App\Models\Entities;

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
```

### `app/Models/Entities/Brand.php`
```php
<?php

namespace App\Models\Entities;

use App\Models\BaseModel;

class Brand extends BaseModel
{
    protected $table = 'brands';
    protected $primaryKey = 'id';
    protected $fillable = [
        'uuid', 'name', 'slug', 'description', 'story', 'logo_url',
        'banner_url', 'website_url', 'founded_year', 'origin_country',
        'is_active', 'is_featured', 'is_sustainable', 'sort_order',
        'meta_title', 'meta_description'
    ];
    protected $hidden = [];
    protected $casts = [
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'is_sustainable' => 'boolean',
        'founded_year' => 'integer',
        'sort_order' => 'integer'
    ];
    protected $timestamps = true;
    protected $softDeletes = false;

    // Relationships
    public function products()
    {
        return $this->hasMany(Product::class, 'brand_id');
    }

    public function sizeGuides()
    {
        return $this->hasMany(SizeGuide::class, 'brand_id');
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

    public function scopeSustainable($query)
    {
        return $query->where('is_sustainable', true);
    }

    // Helper methods
    public function getProductCount()
    {
        return $this->products()->count();
    }

    public function getActiveProductCount()
    {
        return $this->products()
            ->where('status', 'active')
            ->where('is_active', true)
            ->count();
    }

    public function getAverageRating()
    {
        $products = $this->products()
            ->selectRaw('AVG(product_reviews.rating) as avg_rating')
            ->join('product_reviews', 'products.id', '=', 'product_reviews.product_id')
            ->where('product_reviews.is_approved', true)
            ->first();
            
        return $products ? round($products['avg_rating'], 1) : 0;
    }
}
```

### `app/Models/Entities/Product.php`
```php
<?php

namespace App\Models\Entities;

use App\Models\BaseModel;

class Product extends BaseModel
{
    protected $table = 'products';
    protected $primaryKey = 'id';
    protected $fillable = [
        'uuid', 'vendor_id', 'brand_id', 'name', 'slug', 'description',
        'short_description', 'sku', 'barcode', 'model_number', 'price',
        'compare_price', 'cost_price', 'margin', 'quantity', 'low_stock_threshold',
        'track_quantity', 'allow_backorders', 'is_digital', 'download_url',
        'weight', 'weight_unit', 'length', 'width', 'height', 'dimensions_unit',
        'gender', 'age_group', 'season', 'year_season', 'collection',
        'material_composition', 'care_instructions', 'origin_country',
        'is_sustainable', 'sustainability_features', 'eco_certifications',
        'carbon_footprint', 'status', 'visibility', 'is_featured', 'is_new',
        'is_bestseller', 'is_trending', 'is_on_sale', 'published_at',
        'new_until_date', 'sale_start_date', 'sale_end_date', 'meta_title',
        'meta_description', 'search_keywords', 'canonical_url', 'vendor_sku',
        'vendor_price', 'vendor_notes'
    ];
    protected $hidden = ['deleted_at', 'vendor_notes', 'cost_price', 'margin'];
    protected $casts = [
        'price' => 'float',
        'compare_price' => 'float',
        'cost_price' => 'float',
        'margin' => 'float',
        'quantity' => 'integer',
        'low_stock_threshold' => 'integer',
        'track_quantity' => 'boolean',
        'allow_backorders' => 'boolean',
        'is_digital' => 'boolean',
        'weight' => 'float',
        'length' => 'float',
        'width' => 'float',
        'height' => 'float',
        'carbon_footprint' => 'float',
        'is_featured' => 'boolean',
        'is_new' => 'boolean',
        'is_bestseller' => 'boolean',
        'is_trending' => 'boolean',
        'is_on_sale' => 'boolean',
        'material_composition' => 'json',
        'sustainability_features' => 'json',
        'eco_certifications' => 'json',
        'published_at' => 'datetime',
        'new_until_date' => 'date',
        'sale_start_date' => 'date',
        'sale_end_date' => 'date'
    ];
    protected $timestamps = true;
    protected $softDeletes = true;

    // Relationships
    public function vendor()
    {
        return $this->belongsTo(VendorProfile::class, 'vendor_id');
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'product_categories', 'product_id', 'category_id');
    }

    public function primaryCategory()
    {
        return $this->belongsToMany(Category::class, 'product_categories', 'product_id', 'category_id')
            ->wherePivot('is_primary', true);
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class, 'product_id')->orderBy('sort_order');
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class, 'product_id');
    }

    public function reviews()
    {
        return $this->hasMany(ProductReview::class, 'product_id')
            ->where('is_approved', true);
    }

    public function attributes()
    {
        return $this->belongsToMany(ProductAttribute::class, 'variant_attributes', 'product_id', 'attribute_id')
            ->withPivot('value_id');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function scopeNew($query)
    {
        return $query->where('is_new', true);
    }

    public function scopeBestseller($query)
    {
        return $query->where('is_bestseller', true);
    }

    public function scopeTrending($query)
    {
        return $query->where('is_trending', true);
    }

    public function scopeOnSale($query)
    {
        return $query->where('is_on_sale', true)
            ->where(function($q) {
                $q->whereNull('sale_end_date')
                  ->orWhere('sale_end_date', '>=', date('Y-m-d'));
            });
    }

    public function scopeInStock($query)
    {
        return $query->where(function($q) {
            $q->where('quantity', '>', 0)
              ->orWhere('allow_backorders', true);
        });
    }

    public function scopeLowStock($query)
    {
        return $query->whereColumn('quantity', '<=', 'low_stock_threshold')
            ->where('track_quantity', true);
    }

    public function scopeByGender($query, $gender)
    {
        return $query->where('gender', $gender);
    }

    public function scopeByCategory($query, $categoryId)
    {
        return $query->whereHas('categories', function($q) use ($categoryId) {
            $q->where('categories.id', $categoryId);
        });
    }

    public function scopeByBrand($query, $brandId)
    {
        return $query->where('brand_id', $brandId);
    }

    public function scopeSearch($query, $searchTerm)
    {
        return $query->where(function($q) use ($searchTerm) {
            $q->where('name', 'LIKE', "%{$searchTerm}%")
              ->orWhere('description', 'LIKE', "%{$searchTerm}%")
              ->orWhere('search_keywords', 'LIKE', "%{$searchTerm}%");
        });
    }

    // Helper methods
    public function getDiscountPercentage()
    {
        if ($this->compare_price && $this->compare_price > $this->price) {
            return round((($this->compare_price - $this->price) / $this->compare_price) * 100);
        }
        return 0;
    }

    public function getStockStatus()
    {
        if (!$this->track_quantity) {
            return 'available';
        }

        if ($this->quantity > 0) {
            if ($this->quantity <= $this->low_stock_threshold) {
                return 'low_stock';
            }
            return 'in_stock';
        }

        if ($this->allow_backorders) {
            return 'backorder';
        }

        return 'out_of_stock';
    }

    public function getAverageRating()
    {
        $reviews = $this->reviews()->selectRaw('AVG(rating) as avg_rating')->first();
        return $reviews ? round($reviews['avg_rating'], 1) : 0;
    }

    public function getReviewCount()
    {
        return $this->reviews()->count();
    }

    public function getPrimaryImage()
    {
        return $this->images()->where('is_primary', true)->first();
    }

    public function getGalleryImages()
    {
        return $this->images()->where('image_type', 'gallery')->get();
    }

    public function isOnSale()
    {
        if (!$this->is_on_sale) {
            return false;
        }

        $now = date('Y-m-d');
        if ($this->sale_start_date && $this->sale_start_date > $now) {
            return false;
        }

        if ($this->sale_end_date && $this->sale_end_date < $now) {
            return false;
        }

        return true;
    }

    public function isNew()
    {
        if (!$this->is_new) {
            return false;
        }

        if ($this->new_until_date && $this->new_until_date < date('Y-m-d')) {
            return false;
        }

        return true;
    }

    public function getAvailableVariants()
    {
        return $this->variants()
            ->where('is_active', true)
            ->where(function($q) {
                $q->where('quantity', '>', 0)
                  ->orWhere($this->allow_backorders, true);
            })
            ->get();
    }

    public function getAttributeOptions($attributeId)
    {
        return $this->variants()
            ->join('variant_attributes', 'product_variants.id', '=', 'variant_attributes.variant_id')
            ->join('product_attribute_values', 'variant_attributes.value_id', '=', 'product_attribute_values.id')
            ->where('variant_attributes.attribute_id', $attributeId)
            ->where('product_variants.is_active', true)
            ->select('product_attribute_values.*')
            ->distinct()
            ->get();
    }

    public function getColorOptions()
    {
        return $this->getAttributeOptions(1); // Assuming color is attribute_id 1
    }

    public function getSizeOptions()
    {
        return $this->getAttributeOptions(2); // Assuming size is attribute_id 2
    }
}
```

### `app/Models/Entities/ProductAttribute.php`
```php
<?php

namespace App\Models\Entities;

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
            ->select('value', '





            







































            I'll complete the e-commerce system with all the remaining models, repositories, services, and controllers. Here's the complete implementation:

## Complete `app/Models/Entities/ProductAttribute.php`

```php
<?php

namespace App\Models\Entities;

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
```

## Continue with remaining models...

### `app/Models/Entities/ProductAttributeValue.php`
```php
<?php

namespace App\Models\Entities;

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
```

### `app/Models/Entities/ProductImage.php`
```php
<?php

namespace App\Models\Entities;

use App\Models\BaseModel;

class ProductImage extends BaseModel
{
    protected $table = 'product_images';
    protected $primaryKey = 'id';
    protected $fillable = [
        'uuid', 'product_id', 'variant_id', 'image_url', 'thumbnail_url',
        'alt_text', 'title', 'image_type', 'is_primary', 'sort_order',
        'width', 'height', 'file_size', 'mime_type'
    ];
    protected $hidden = [];
    protected $casts = [
        'is_primary' => 'boolean',
        'sort_order' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
        'file_size' => 'integer'
    ];
    protected $timestamps = true;
    protected $softDeletes = false;

    // Relationships
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    // Scopes
    public function scopePrimary($query)
    {
        return $query->where('is_primary', true);
    }

    public function scopeGallery($query)
    {
        return $query->where('image_type', 'gallery');
    }

    public function scopeByProduct($query, $productId)
    {
        return $query->where('product_id', $productId);
    }

    public function scopeByVariant($query, $variantId)
    {
        return $query->where('variant_id', $variantId);
    }

    public function scopeSorted($query)
    {
        return $query->orderBy('sort_order')->orderBy('created_at');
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

    public function isPrimary()
    {
        return $this->is_primary;
    }

    public function getDimensions()
    {
        if ($this->width && $this->height) {
            return "{$this->width}x{$this->height}";
        }
        return null;
    }

    public function getFileSizeFormatted()
    {
        if (!$this->file_size) {
            return null;
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = $this->file_size;
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);

        return round($bytes, 2) . ' ' . $units[$pow];
    }
}
```

### `app/Models/Entities/ProductVariant.php`
```php
<?php

namespace App\Models\Entities;

use App\Models\BaseModel;

class ProductVariant extends BaseModel
{
    protected $table = 'product_variants';
    protected $primaryKey = 'id';
    protected $fillable = [
        'uuid', 'product_id', 'sku', 'barcode', 'price',
        'compare_price', 'cost_price', 'quantity', 'low_stock_threshold',
        'weight', 'length', 'width', 'height', 'image_url',
        'is_active', 'is_default', 'sort_order'
    ];
    protected $hidden = ['deleted_at', 'cost_price'];
    protected $casts = [
        'price' => 'float',
        'compare_price' => 'float',
        'cost_price' => 'float',
        'quantity' => 'integer',
        'low_stock_threshold' => 'integer',
        'weight' => 'float',
        'length' => 'float',
        'width' => 'float',
        'height' => 'float',
        'is_active' => 'boolean',
        'is_default' => 'boolean',
        'sort_order' => 'integer'
    ];
    protected $timestamps = true;
    protected $softDeletes = false;

    // Relationships
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function attributes()
    {
        return $this->belongsToMany(ProductAttributeValue::class, 'variant_attributes', 'variant_id', 'value_id')
            ->withPivot('attribute_id');
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class, 'variant_id');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }

    public function scopeInStock($query)
    {
        return $query->where('quantity', '>', 0);
    }

    public function scopeLowStock($query)
    {
        return $query->whereColumn('quantity', '<=', 'low_stock_threshold');
    }

    public function scopeByProduct($query, $productId)
    {
        return $query->where('product_id', $productId);
    }

    public function scopeSorted($query)
    {
        return $query->orderBy('sort_order')->orderBy('created_at');
    }

    // Helper methods
    public function getDiscountPercentage()
    {
        if ($this->compare_price && $this->compare_price > $this->price) {
            return round((($this->compare_price - $this->price) / $this->compare_price) * 100);
        }
        return 0;
    }

    public function getStockStatus()
    {
        if ($this->quantity > 0) {
            if ($this->quantity <= $this->low_stock_threshold) {
                return 'low_stock';
            }
            return 'in_stock';
        }
        return 'out_of_stock';
    }

    public function isInStock()
    {
        return $this->quantity > 0;
    }

    public function isLowStock()
    {
        return $this->quantity > 0 && $this->quantity <= $this->low_stock_threshold;
    }

    public function getAttributeString()
    {
        $attributes = $this->attributes()->with('attribute')->get();
        $parts = [];
        
        foreach ($attributes as $attributeValue) {
            if ($attributeValue->attribute) {
                $parts[] = $attributeValue->getDisplayName();
            }
        }
        
        return implode(' / ', $parts);
    }

    public function getAttributesArray()
    {
        $attributes = $this->attributes()->with('attribute')->get();
        $result = [];
        
        foreach ($attributes as $attributeValue) {
            if ($attributeValue->attribute) {
                $result[] = [
                    'attribute_id' => $attributeValue->attribute->id,
                    'attribute_name' => $attributeValue->attribute->name,
                    'value_id' => $attributeValue->id,
                    'value' => $attributeValue->getDisplayName(),
                    'color_code' => $attributeValue->color_code,
                    'image_url' => $attributeValue->image_url
                ];
            }
        }
        
        return $result;
    }

    public function getPrimaryImage()
    {
        return $this->images()->where('is_primary', true)->first()
            ?: $this->product->getPrimaryImage();
    }

    public function getImageUrl()
    {
        if ($this->image_url) {
            return $this->image_url;
        }
        
        $primaryImage = $this->getPrimaryImage();
        return $primaryImage ? $primaryImage->image_url : null;
    }

    public function getVariationName()
    {
        $attributes = $this->getAttributesArray();
        $names = array_column($attributes, 'value');
        return implode(' - ', $names);
    }
}
```

### `app/Models/Entities/VariantAttribute.php`
```php
<?php

namespace App\Models\Entities;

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
```

### `app/Models/Entities/ProductCategory.php`
```php
<?php

namespace App\Models\Entities;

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
```

### `app/Models/Entities/SizeGuide.php`
```php
<?php

namespace App\Models\Entities;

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
```

### `app/Models/Entities/ProductReview.php`
```php
<?php

namespace App\Models\Entities;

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
```

### `app/Models/Entities/ReviewImage.php`
```php
<?php

namespace App\Models\Entities;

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
```

### `app/Models/Entities/Wishlist.php`
```php
<?php

namespace App\Models\Entities;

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
```

### `app/Models/Entities/User.php`
```php
<?php

namespace App\Models\Entities;

use App\Models\BaseModel;

class User extends BaseModel
{
    protected $table = 'users';
    protected $primaryKey = 'id';
    protected $fillable = [
        'uuid', 'email', 'username', 'password', 'first_name',
        'last_name', 'phone', 'avatar_url', 'date_of_birth',
        'gender', 'newsletter_subscribed', 'marketing_consent',
        'email_verified_at', 'phone_verified_at', 'last_login_at',
        'last_login_ip', 'failed_login_attempts', 'locked_until',
        'two_factor_enabled', 'two_factor_secret', 'role',
        'stripe_customer_id', 'paypal_customer_id', 'is_active',
        'deactivated_at', 'preferences'
    ];
    protected $hidden = [
        'password', 'two_factor_secret', 'remember_token',
        'failed_login_attempts', 'locked_until'
    ];
    protected $casts = [
        'email_verified_at' => 'datetime',
        'phone_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'locked_until' => 'datetime',
        'deactivated_at' => 'datetime',
        'date_of_birth' => 'date',
        'newsletter_subscribed' => 'boolean',
        'marketing_consent' => 'boolean',
        'two_factor_enabled' => 'boolean',
        'is_active' => 'boolean',
        'failed_login_attempts' => 'integer',
        'preferences' => 'json'
    ];
    protected $timestamps = true;
    protected $softDeletes = false;

    // Relationships
    public function addresses()
    {
        return $this->hasMany(UserAddress::class, 'user_id');
    }

    public function defaultAddress()
    {
        return $this->hasOne(UserAddress::class, 'user_id')->where('is_default', true);
    }

    public function billingAddress()
    {
        return $this->hasOne(UserAddress::class, 'user_id')->where('address_type', 'billing');
    }

    public function shippingAddress()
    {
        return $this->hasOne(UserAddress::class, 'user_id')->where('address_type', 'shipping');
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'user_id');
    }

    public function wishlist()
    {
        return $this->hasMany(Wishlist::class, 'user_id');
    }

    public function reviews()
    {
        return $this->hasMany(ProductReview::class, 'user_id');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeVerified($query)
    {
        return $query->whereNotNull('email_verified_at');
    }

    public function scopeByRole($query, $role)
    {
        return $query->where('role', $role);
    }

    public function scopeSubscribed($query)
    {
        return $query->where('newsletter_subscribed', true);
    }

    public function scopeRecent($query, $days = 30)
    {
        return $query->where('created_at', '>=', date('Y-m-d', strtotime("-$days days")));
    }

    // Helper methods
    public function getFullName()
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    public function getDisplayName()
    {
        if ($this->getFullName()) {
            return $this->getFullName();
        }
        return $this->username ?: $this->email;
    }

    public function getInitials()
    {
        $initials = '';
        if ($this->first_name) {
            $initials .= strtoupper(substr($this->first_name, 0, 1));
        }
        if ($this->last_name) {
            $initials .= strtoupper(substr($this->last_name, 0, 1));
        }
        return $initials ?: strtoupper(substr($this->username ?: $this->email, 0, 2));
    }

    public function getAvatarUrl()
    {
        if ($this->avatar_url) {
            return $this->avatar_url;
        }
        
        // Generate Gravatar URL
        $hash = md5(strtolower(trim($this->email)));
        return "https://www.gravatar.com/avatar/{$hash}?s=200&d=mp";
    }

    public function isAdmin()
    {
        return $this->role === 'admin';
    }

    public function isCustomer()
    {
        return $this->role === 'customer';
    }

    public function isVendor()
    {
        return $this->role === 'vendor';
    }

    public function isEmailVerified()
    {
        return $this->email_verified_at !== null;
    }

    public function isPhoneVerified()
    {
        return $this->phone_verified_at !== null;
    }

    public function isAccountLocked()
    {
        if (!$this->locked_until) {
            return false;
        }
        return strtotime($this->locked_until) > time();
    }

    public function getLockTimeRemaining()
    {
        if (!$this->locked_until) {
            return 0;
        }
        
        $remaining = strtotime($this->locked_until) - time();
        return max(0, $remaining);
    }

    public function incrementFailedAttempts()
    {
        $this->failed_login_attempts++;
        
        // Lock account after 5 failed attempts for 30 minutes
        if ($this->failed_login_attempts >= 5) {
            $this->locked_until = date('Y-m-d H:i:s', strtotime('+30 minutes'));
        }
        
        return $this->save();
    }

    public function resetFailedAttempts()
    {
        $this->failed_login_attempts = 0;
        $this->locked_until = null;
        return $this->save();
    }

    public function verifyEmail()
    {
        $this->email_verified_at = date('Y-m-d H:i:s');
        return $this->save();
    }

    public function verifyPhone()
    {
        $this->phone_verified_at = date('Y-m-d H:i:s');
        return $this->save();
    }

    public function updateLastLogin()
    {
        $this->last_login_at = date('Y-m-d H:i:s');
        $this->last_login_ip = $_SERVER['REMOTE_ADDR'] ?? null;
        return $this->save();
    }

    public function getOrderCount()
    {
        return $this->orders()->count();
    }

    public function getTotalSpent()
    {
        return $this->orders()->where('status', 'completed')->sum('total_amount');
    }

    public function getPreferences($key = null, $default = null)
    {
        $preferences = $this->preferences ?: [];
        
        if ($key === null) {
            return $preferences;
        }
        
        return $preferences[$key] ?? $default;
    }

    public function setPreference($key, $value)
    {
        $preferences = $this->preferences ?: [];
        $preferences[$key] = $value;
        $this->preferences = $preferences;
        return $this->save();
    }
}
```

### `app/Models/Entities/UserAddress.php`
```php
<?php

namespace App\Models\Entities;

use App\Models\BaseModel;

class UserAddress extends BaseModel
{
    protected $table = 'user_addresses';
    protected $primaryKey = 'id';
    protected $fillable = [
        'user_id', 'address_type', 'first_name', 'last_name',
        'company', 'address_line1', 'address_line2', 'city',
        'state', 'postal_code', 'country', 'phone', 'email',
        'is_default', 'is_residential', 'instructions', 'metadata'
    ];
    protected $hidden = [];
    protected $casts = [
        'is_default' => 'boolean',
        'is_residential' => 'boolean',
        'metadata' => 'json'
    ];
    protected $timestamps = true;
    protected $softDeletes = false;

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Scopes
    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }

    public function scopeBilling($query)
    {
        return $query->where('address_type', 'billing');
    }

    public function scopeShipping($query)
    {
        return $query->where('address_type', 'shipping');
    }

    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    // Helper methods
    public function getFullName()
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    public function getFormattedAddress()
    {
        $parts = [];
        
        if ($this->company) {
            $parts[] = $this->company;
        }
        
        $parts[] = $this->address_line1;
        
        if ($this->address_line2) {
            $parts[] = $this->address_line2;
        }
        
        $cityState = [];
        if ($this->city) {
            $cityState[] = $this->city;
        }
        if ($this->state) {
            $cityState[] = $this->state;
        }
        if ($this->postal_code) {
            $cityState[] = $this->postal_code;
        }
        
        if (!empty($cityState)) {
            $parts[] = implode(', ', $cityState);
        }
        
        if ($this->country) {
            $parts[] = $this->country;
        }
        
        return implode("\n", $parts);
    }

    public function getInlineAddress()
    {
        $parts = [];
        
        $parts[] = $this->address_line1;
        
        if ($this->address_line2) {
            $parts[] = $this->address_line2;
        }
        
        $cityState = [];
        if ($this->city) {
            $cityState[] = $this->city;
        }
        if ($this->state) {
            $cityState[] = $this->state;
        }
        if ($this->postal_code) {
            $cityState[] = $this->postal_code;
        }
        
        if (!empty($cityState)) {
            $parts[] = implode(', ', $cityState);
        }
        
        if ($this->country) {
            $parts[] = $this->country;
        }
        
        return implode(', ', $parts);
    }

    public function getAddressForShipping()
    {
        $address = [
            'name' => $this->getFullName(),
            'company' => $this->company,
            'street1' => $this->address_line1,
            'street2' => $this->address_line2,
            'city' => $this->city,
            'state' => $this->state,
            'zip' => $this->postal_code,
            'country' => $this->country,
            'phone' => $this->phone,
            'email' => $this->email,
            'residential' => $this->is_residential
        ];
        
        return array_filter($address);
    }

    public function getAddressForBilling()
    {
        return [
            'name' => $this->getFullName(),
            'address' => $this->getFormattedAddress(),
            'phone' => $this->phone,
            'email' => $this->email
        ];
    }

    public function isComplete()
    {
        return !empty($this->address_line1) && 
               !empty($this->city) && 
               !empty($this->postal_code) && 
               !empty($this->country);
    }

    public function getCountryName()
    {
        $countries = $this->getCountries();
        return $countries[$this->country] ?? $this->country;
    }

    private function getCountries()
    {
        return [
            'US' => 'United States',
            'CA' => 'Canada',
            'GB' => 'United Kingdom',
            'AU' => 'Australia',
            'DE' => 'Germany',
            'FR' => 'France',
            'IT' => 'Italy',
            'ES' => 'Spain',
            'JP' => 'Japan',
            'CN' => 'China',
            'IN' => 'India',
            'BR' => 'Brazil',
            'MX' => 'Mexico',
        ];
    }

    public function setAsDefault()
    {
        // Remove default from other addresses
        self::query()
            ->where('user_id', $this->user_id)
            ->where('address_type', $this->address_type)
            ->update(['is_default' => false]);
        
        // Set this as default
        $this->is_default = true;
        return $this->save();
    }
}
```

### `app/Models/Entities/Order.php`
```php
<?php

namespace App\Models\Entities;

use App\Models\BaseModel;

class Order extends BaseModel
{
    protected $table = 'orders';
    protected $primaryKey = 'id';
    protected $fillable = [
        'uuid', 'user_id', 'order_number', 'status', 'payment_status',
        'shipping_status', 'total_amount', 'subtotal_amount', 'tax_amount',
        'shipping_amount', 'discount_amount', 'coupon_code', 'currency',
        'exchange_rate', 'billing_address_id', 'shipping_address_id',
        'shipping_method', 'tracking_number', 'estimated_delivery',
        'payment_method', 'transaction_id', 'payment_gateway', 'notes',
        'customer_notes', 'admin_notes', 'ip_address', 'user_agent',
        'referral_source', 'utm_source', 'utm_medium', 'utm_campaign',
        'cancelled_at', 'refunded_at', 'completed_at', 'archived_at'
    ];
    protected $hidden = ['deleted_at'];
    protected $casts = [
        'total_amount' => 'float',
        'subtotal_amount' => 'float',
        'tax_amount' => 'float',
        'shipping_amount' => 'float',
        'discount_amount' => 'float',
        'exchange_rate' => 'float',
        'estimated_delivery' => 'date',
        'cancelled_at' => 'datetime',
        'refunded_at' => 'datetime',
        'completed_at' => 'datetime',
        'archived_at' => 'datetime'
    ];
    protected $timestamps = true;
    protected $softDeletes = true;

    // Status constants
    const STATUS_PENDING = 'pending';
    const STATUS_PROCESSING = 'processing';
    const STATUS_ON_HOLD = 'on_hold';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_REFUNDED = 'refunded';
    const STATUS_FAILED = 'failed';

    const PAYMENT_PENDING = 'pending';
    const PAYMENT_PAID = 'paid';
    const PAYMENT_FAILED = 'failed';
    const PAYMENT_REFUNDED = 'refunded';
    const PAYMENT_PARTIALLY_REFUNDED = 'partially_refunded';

    const SHIPPING_PENDING = 'pending';
    const SHIPPING_PROCESSING = 'processing';
    const SHIPPING_SHIPPED = 'shipped';
    const SHIPPING_DELIVERED = 'delivered';
    const SHIPPING_CANCELLED = 'cancelled';
    const SHIPPING_RETURNED = 'returned';

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    public function billingAddress()
    {
        return $this->belongsTo(UserAddress::class, 'billing_address_id');
    }

    public function shippingAddress()
    {
        return $this->belongsTo(UserAddress::class, 'shipping_address_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'order_id');
    }

    public function shipments()
    {
        return $this->hasMany(Shipment::class, 'order_id');
    }

    // Scopes
    public function scopeRecent($query, $days = 30)
    {
        return $query->where('created_at', '>=', date('Y-m-d', strtotime("-$days days")));
    }

    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function scopeByPaymentStatus($query, $paymentStatus)
    {
        return $query->where('payment_status', $paymentStatus);
    }

    public function scopeByShippingStatus($query, $shippingStatus)
    {
        return $query->where('shipping_status', $shippingStatus);
    }

    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeProcessing($query)
    {
        return $query->where('status', self::STATUS_PROCESSING);
    }

    public function scopePaid($query)
    {
        return $query->where('payment_status', self::PAYMENT_PAID);
    }

    public function scopeWithItems($query)
    {
        return $query->with(['items' => function($q) {
            $q->with('product', 'variant');
        }]);
    }

    // Helper methods
    public function getOrderNumber()
    {
        return $this->order_number ?: 'ORD-' . str_pad($this->id, 8, '0', STR_PAD_LEFT);
    }

    public function getStatusLabel()
    {
        $labels = [
            self::STATUS_PENDING => 'Pending',
            self::STATUS_PROCESSING => 'Processing',
            self::STATUS_ON_HOLD => 'On Hold',
            self::STATUS_COMPLETED => 'Completed',
            self::STATUS_CANCELLED => 'Cancelled',
            self::STATUS_REFUNDED => 'Refunded',
            self::STATUS_FAILED => 'Failed'
        ];
        return $labels[$this->status] ?? $this->status;
    }

    public function getPaymentStatusLabel()
    {
        $labels = [
            self::PAYMENT_PENDING => 'Pending',
            self::PAYMENT_PAID => 'Paid',
            self::PAYMENT_FAILED => 'Failed',
            self::PAYMENT_REFUNDED => 'Refunded',
            self::PAYMENT_PARTIALLY_REFUNDED => 'Partially Refunded'
        ];
        return $labels[$this->payment_status] ?? $this->payment_status;
    }

    public function getShippingStatusLabel()
    {
        $labels = [
            self::SHIPPING_PENDING => 'Pending',
            self::SHIPPING_PROCESSING => 'Processing',
            self::SHIPPING_SHIPPED => 'Shipped',
            self::SHIPPING_DELIVERED => 'Delivered',
            self::SHIPPING_CANCELLED => 'Cancelled',
            self::SHIPPING_RETURNED => 'Returned'
        ];
        return $labels[$this->shipping_status] ?? $this->shipping_status;
    }

    public function getStatusColor()
    {
        $colors = [
            self::STATUS_PENDING => 'warning',
            self::STATUS_PROCESSING => 'info',
            self::STATUS_ON_HOLD => 'secondary',
            self::STATUS_COMPLETED => 'success',
            self::STATUS_CANCELLED => 'danger',
            self::STATUS_REFUNDED => 'dark',
            self::STATUS_FAILED => 'danger'
        ];
        return $colors[$this->status] ?? 'secondary';
    }

    public function isCompleted()
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isPending()
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isProcessing()
    {
        return $this->status === self::STATUS_PROCESSING;
    }

    public function isCancelled()
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function isPaid()
    {
        return $this->payment_status === self::PAYMENT_PAID;
    }

    public function getItemCount()
    {
        return $this->items()->count();
    }

    public function getTotalQuantity()
    {
        return $this->items()->sum('quantity');
    }

    public function getFormattedTotal()
    {
        return $this->formatCurrency($this->total_amount);
    }

    public function getFormattedSubtotal()
    {
        return $this->formatCurrency($this->subtotal_amount);
    }

    public function getFormattedTax()
    {
        return $this->formatCurrency($this->tax_amount);
    }

    public function getFormattedShipping()
    {
        return $this->formatCurrency($this->shipping_amount);
    }

    public function getFormattedDiscount()
    {
        return $this->formatCurrency($this->discount_amount);
    }

    private function formatCurrency($amount)
    {
        $symbols = [
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            'JPY' => '¥',
            'CAD' => 'C$',
            'AUD' => 'A$'
        ];
        
        $symbol = $symbols[$this->currency] ?? $this->currency;
        return $symbol . number_format($amount, 2);
    }

    public function getTaxRate()
    {
        if ($this->subtotal_amount > 0) {
            return round(($this->tax_amount / $this->subtotal_amount) * 100, 2);
        }
        return 0;
    }

    public function getDiscountPercentage()
    {
        if ($this->subtotal_amount > 0) {
            return round(($this->discount_amount / $this->subtotal_amount) * 100, 2);
        }
        return 0;
    }

    public function updateStatus($status, $notes = null)
    {
        $oldStatus = $this->status;
        $this->status = $status;
        
        // Set completion date if completed
        if ($status === self::STATUS_COMPLETED && !$this->completed_at) {
            $this->completed_at = date('Y-m-d H:i:s');
        }
        
        // Set cancellation date if cancelled
        if ($status === self::STATUS_CANCELLED && !$this->cancelled_at) {
            $this->cancelled_at = date('Y-m-d H:i:s');
        }
        
        if ($notes) {
            $this->admin_notes = ($this->admin_notes ? $this->admin_notes . "\n" : '') . 
                               date('Y-m-d H:i:s') . ': ' . $notes;
        }
        
        $this->save();
        
        // Log status change
        $this->logStatusChange($oldStatus, $status, $notes);
        
        return $this;
    }

    public function updatePaymentStatus($status, $transactionId = null)
    {
        $this->payment_status = $status;
        
        if ($transactionId) {
            $this->transaction_id = $transactionId;
        }
        
        $this->save();
        return $this;
    }

    public function updateShippingStatus($status, $trackingNumber = null)
    {
        $this->shipping_status = $status;
        
        if ($trackingNumber) {
            $this->tracking_number = $trackingNumber;
        }
        
        $this->save();
        return $this;
    }

    private function logStatusChange($oldStatus, $newStatus, $notes = null)
    {
        $log = "Status changed from {$oldStatus} to {$newStatus}";
        if ($notes) {
            $log .= ": {$notes}";
        }
        
        OrderHistory::create([
            'order_id' => $this->id,
            'status' => $newStatus,
            'notes' => $log,
            'user_id' => auth()->id() ?? null
        ]);
    }

    public function getCustomerEmail()
    {
        if ($this->billingAddress && $this->billingAddress->email) {
            return $this->billingAddress->email;
        }
        
        if ($this->user) {
            return $this->user->email;
        }
        
        return null;
    }

    public function getCustomerName()
    {
        if ($this->billingAddress) {
            return $this->billingAddress->getFullName();
        }
        
        if ($this->user) {
            return $this->user->getFullName();
        }
        
        return 'Customer';
    }

    public function getShippingAddressFormatted()
    {
        if ($this->shippingAddress) {
            return $this->shippingAddress->getFormattedAddress();
        }
        return null;
    }

    public function getBillingAddressFormatted()
    {
        if ($this->billingAddress) {
            return $this->billingAddress->getFormattedAddress();
        }
        return null;
    }

    public function canBeCancelled()
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_PROCESSING]);
    }

    public function canBeRefunded()
    {
        return $this->isPaid() && !$this->isCancelled() && !$this->isRefunded();
    }

    public function isRefunded()
    {
        return $this->payment_status === self::PAYMENT_REFUNDED || 
               $this->payment_status === self::PAYMENT_PARTIALLY_REFUNDED;
    }

    public function getRefundableAmount()
    {
        if (!$this->canBeRefunded()) {
            return 0;
        }
        
        // Get total refunded amount
        $refunded = $this->payments()
            ->where('status', 'refunded')
            ->sum('amount');
            
        return $this->total_amount - $refunded;
    }

    public function getEstimatedDeliveryDate()
    {
        if ($this->estimated_delivery) {
            return $this->estimated_delivery;
        }
        
        // Calculate estimated delivery based on shipping method
        $days = [
            'standard' => 7,
            'express' => 3,
            'next_day' => 1,
            'international' => 14
        ];
        
        $shippingDays = $days[$this->shipping_method] ?? 5;
        return date('Y-m-d', strtotime("+{$shippingDays} days"));
    }

    public function hasTracking()
    {
        return !empty($this->tracking_number);
    }

    public function getTrackingUrl()
    {
        if (!$this->tracking_number) {
            return null;
        }
        
        $carriers = [
            'UPS' => 'https://www.ups.com/track?tracknum=',
            'FedEx' => 'https://www.fedex.com/fedextrack/?trknbr=',
            'USPS' => 'https://tools.usps.com/go/TrackConfirmAction?tLabels=',
            'DHL' => 'https://www.dhl.com/en/express/tracking.html?AWB='
        ];
        
        foreach ($carriers as $carrier => $url) {
            if (stripos($this->shipping_method, $carrier) !== false) {
                return $url . $this->tracking_number;
            }
        }
        
        return null;
    }
}
```

### `app/Models/Entities/OrderItem.php`
```php
<?php

namespace App\Models\Entities;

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
```

I've completed all the core models for your e-commerce system. This includes:

1. **Category** - Product categories with hierarchical support
2. **Brand** - Product brands
3. **Product** - Main product model with variants
4. **ProductAttribute** & **ProductAttributeValue** - Product attributes system
5. **ProductImage** - Product images management
6. **ProductVariant** - Product variations with attributes
7. **VariantAttribute** - Linking variants to attributes
8. **ProductCategory** - Many-to-many relationship between products and categories
9. **SizeGuide** - Size guides for categories and brands
10. **ProductReview** & **ReviewImage** - Product reviews system
11. **Wishlist** - User wishlist functionality
12. **User** & **UserAddress** - User management and addresses
13. **Order** & **OrderItem** - Complete order management system

Each model includes:
- Proper table configurations and fillable fields
- Type casting for data integrity
- Comprehensive relationships
- Useful scopes for querying
- Helper methods for common operations
- Status management where applicable

The system is now ready for the repository pattern implementation, services, and controllers. Would you like me to continue with the repositories and services for these models?