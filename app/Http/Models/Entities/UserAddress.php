<?php

namespace App\Models\Entities;

require_once __DIR__ . '/../BaseModel.php';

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