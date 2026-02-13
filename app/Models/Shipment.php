<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shipment extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'shipments';

    protected $fillable = [
        'user_id',
        'payment_id',
        'product_id',
        'product_name',
        'product_image',
        'name',
        'email',
        'phone',
        'amount',
        'quantity',
        'shipment_address',
        'payment_image',
        'status',
        'cancellation_reason',
        'order_number',
        'vendor_id',
        'vendor_account_number',
        'payment_method',
        'payment_status',
        'payment_reference',
        'shipping_status',
        'tracking_number',
        'notes',
        'is_discounted',
        'discount_id',
        'original_price',
        'discount_name'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'quantity' => 'integer',
        'original_price' => 'decimal:2',
        'is_discounted' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    protected $appends = [
        'order_number_display',
        'can_rate',
        'rating_submitted'
    ];

    // ============================================
    // RATING SYSTEM - NEW RELATIONSHIP
    // ============================================
    
    /**
     * Get the rating for this order
     */
    public function rating()
    {
        return $this->hasOne(VendorRating::class, 'order_id');
    }

    /**
     * Check if order can be rated
     */
    public function getCanRateAttribute()
    {
        return $this->status === 'delivered' && 
               $this->vendor_id && 
               !$this->rating()->exists();
    }

    /**
     * Check if rating already submitted
     */
    public function getRatingSubmittedAttribute()
    {
        return $this->rating()->exists();
    }

    // ============================================
    // EXISTING RELATIONSHIPS
    // ============================================

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }

    public function vendor()
    {
        return $this->belongsTo(User::class, 'vendor_id');
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function messages()
    {
        return $this->hasMany(Message::class, 'shipment_id');
    }

    // ============================================
    // HELPER METHODS
    // ============================================

    public function getOtherUser($currentUserId)
    {
        if ($currentUserId === $this->user_id) {
            return $this->product->user ?? $this->vendor;
        } else {
            return $this->user;
        }
    }

    public static function statusOptions()
    {
        return [
            'pending' => 'Pending',
            'processing' => 'Processing',
            'shipped' => 'Shipped',
            'delivered' => 'Delivered',
            'cancelled' => 'Cancelled',
        ];
    }

    public function getStatusColorAttribute()
    {
        $colors = [
            'pending' => 'bg-yellow-100 text-yellow-800',
            'processing' => 'bg-blue-100 text-blue-800',
            'shipped' => 'bg-purple-100 text-purple-800',
            'delivered' => 'bg-green-100 text-green-800',
            'cancelled' => 'bg-red-100 text-red-800',
        ];

        return $colors[$this->status] ?? 'bg-gray-100 text-gray-800';
    }

    public function getProductImageUrlAttribute()
    {
        if (!$this->product_image) {
            return $this->product?->main_image_url ?? asset('images/default-product.png');
        }
        
        if (str_starts_with($this->product_image, 'http')) {
            return $this->product_image;
        }
        
        return asset('storage/' . $this->product_image);
    }

    public function getPaymentImageUrlAttribute()
    {
        if (!$this->payment_image) {
            return asset('images/default-payment.png');
        }
        
        if (str_starts_with($this->payment_image, 'http')) {
            return $this->payment_image;
        }
        
        return asset('storage/' . $this->payment_image);
    }

    public function getOrderNumberDisplayAttribute()
    {
        return $this->order_number ?? '#' . $this->id;
    }

    public function getFormattedAmountAttribute()
    {
        return number_format($this->amount, 2) . ' Birr';
    }

    public function getPaymentStatusTextAttribute()
    {
        $statuses = [
            'pending' => 'Pending',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
        ];
        
        return $statuses[$this->payment_status] ?? $this->payment_status;
    }

    public function getCanCancelAttribute()
    {
        return in_array($this->status, ['pending', 'processing']);
    }

    /**
     * Mark order as delivered and update vendor stats
     */
    public function markAsDelivered()
    {
        $this->status = 'delivered';
        $this->save();

        // Increment vendor's total sold
        if ($this->vendor) {
            $this->vendor->incrementSoldCount($this->quantity);
        }

        // Increment product's sold count
        if ($this->product) {
            $this->product->incrementSoldCount($this->quantity);
        }

        return $this;
    }
}