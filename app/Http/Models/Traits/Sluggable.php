<?php

namespace App\Models\Traits;

trait Sluggable
{
    /**
     * Generate a slug from a string
     */
    public function generateSlug(string $string, string $separator = '-'): string
    {
        // Convert to lowercase
        $slug = strtolower($string);
        
        // Replace spaces and special characters
        $slug = preg_replace('/[^a-z0-9]+/', $separator, $slug);
        
        // Trim separators from start and end
        $slug = trim($slug, $separator);
        
        return $slug;
    }

    /**
     * Generate a unique slug
     */
    public function generateUniqueSlug(string $string, string $table, string $column = 'slug', string $separator = '-'): string
    {
        $baseSlug = $this->generateSlug($string, $separator);
        $slug = $baseSlug;
        $counter = 1;
        
        // Check if slug exists in database
        $db = \App\Core\Database\Connection::getInstance();
        
        while ($this->slugExists($slug, $table, $column)) {
            $slug = $baseSlug . $separator . $counter;
            $counter++;
        }
        
        return $slug;
    }

    /**
     * Check if slug exists in database
     */
    private function slugExists(string $slug, string $table, string $column): bool
    {
        try {
            $db = \App\Core\Database\Connection::getInstance();
            $sql = "SELECT COUNT(*) as count FROM {$table} WHERE {$column} = :slug";
            $stmt = $db->prepare($sql);
            $stmt->bindValue(':slug', $slug);
            $stmt->execute();
            
            $result = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $result['count'] > 0;
        } catch (\Exception $e) {
            return false;
        }
    }
}