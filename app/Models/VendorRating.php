<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class VendorRating extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'vendor_ratings';
    protected $primaryKey = 'rating_id';

    protected $fillable = [
        'customer_id',
        'vendor_id',
        'order_id',
        'rating',
        'review',
        'is_approved',
        'is_edited'
    ];

    protected $casts = [
        'rating' => 'integer',
        'is_approved' => 'boolean',
        'is_edited' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * Get the customer who gave the rating
     */
    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /**
     * Get the vendor who received the rating
     */
    public function vendor()
    {
        return $this->belongsTo(User::class, 'vendor_id');
    }

    /**
     * Get the order associated with this rating
     */
    public function order()
    {
        return $this->belongsTo(Shipment::class, 'order_id');
    }

    /**
     * Scope for approved ratings only
     */
    public function scopeApproved($query)
    {
        return $query->where('is_approved', true);
    }

    /**
     * Scope for ratings of a specific vendor
     */
    public function scopeForVendor($query, $vendorId)
    {
        return $query->where('vendor_id', $vendorId);
    }

    /**
     * Scope for ratings from a specific customer
     */
    public function scopeFromCustomer($query, $customerId)
    {
        return $query->where('customer_id', $customerId);
    }

    /**
     * Scope for ratings of a specific order
     */
    public function scopeForOrder($query, $orderId)
    {
        return $query->where('order_id', $orderId);
    }

    /**
     * Get rating stars as HTML
     */
    public function getStarsAttribute()
    {
        $fullStars = floor($this->rating);
        $halfStar = ($this->rating - $fullStars) >= 0.5;
        $emptyStars = 5 - $fullStars - ($halfStar ? 1 : 0);

        $stars = str_repeat('⭐', $fullStars);
        $stars .= $halfStar ? '✨' : '';
        $stars .= str_repeat('☆', $emptyStars);
        
        return $stars;
    }

    /**
     * Get formatted rating text
     */
    public function getRatingTextAttribute()
    {
        $texts = [
            1 => 'Poor',
            2 => 'Fair',
            3 => 'Good',
            4 => 'Very Good',
            5 => 'Excellent'
        ];

        return $texts[$this->rating] ?? 'Unknown';
    }
}