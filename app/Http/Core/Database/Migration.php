<?php

namespace App\Core\Database;

use PDO;
use Exception;

abstract class Migration
{
    protected $db;

    public function __construct()
    {
        $this->db = Connection::getInstance();
    }

    abstract public function up();
    abstract public function down();

    protected function execute($sql)
    {
        try {
            return $this->db->exec($sql);
        } catch (Exception $e) {
            error_log("Migration error: " . $e->getMessage());
            throw $e;
        }
    }

    protected function tableExists($tableName): bool
    {
        try {
            $sql = "SHOW TABLES LIKE :table";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':table' => $tableName]);
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            return false;
        }
    }
}