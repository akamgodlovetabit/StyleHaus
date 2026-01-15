<?php
namespace App\Core\Database;

require_once __DIR__. '/Connection.php';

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