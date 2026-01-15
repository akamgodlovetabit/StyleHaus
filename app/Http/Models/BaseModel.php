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