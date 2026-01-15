<?php

namespace App\Models\Entities;

require_once __DIR__ . '/../BaseModel.php';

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