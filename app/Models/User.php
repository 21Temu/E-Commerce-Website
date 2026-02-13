<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'full_name',
        'email',
        'phone',
        'password',
        'profile_picture',
        'account_number',
        'is_verified',
        'verified_at',
        'national_id',             
        'remember_token',
        'otp',              
        'otp_expires_at',
        'average_rating',
        'total_ratings',
        'total_sold',
        'total_products'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'profile_picture_url',
        'is_identity_verified',
        'has_pending_verification',
        'rating_stars',
        'rating_percentage'
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'verified_at' => 'datetime',
            'password' => 'hashed',
            'is_verified' => 'boolean',
            'average_rating' => 'float',
            'total_ratings' => 'integer',
            'total_sold' => 'integer',
            'total_products' => 'integer'
        ];
    }

    // ============================================
    // RATING SYSTEM - NEW METHODS
    // ============================================
    
    /**
     * Get all ratings received as vendor
     */
    public function receivedRatings()
    {
        return $this->hasMany(VendorRating::class, 'vendor_id');
    }

    /**
     * Get all ratings given as customer
     */
    public function givenRatings()
    {
        return $this->hasMany(VendorRating::class, 'customer_id');
    }

    /**
     * Check if user has rated a specific vendor for an order
     */
    public function hasRatedOrder($orderId, $vendorId)
    {
        return VendorRating::where('customer_id', $this->id)
            ->where('order_id', $orderId)
            ->where('vendor_id', $vendorId)
            ->exists();
    }

    /**
     * Get rating for a specific order
     */
    public function getRatingForOrder($orderId, $vendorId)
    {
        return VendorRating::where('customer_id', $this->id)
            ->where('order_id', $orderId)
            ->where('vendor_id', $vendorId)
            ->first();
    }

    /**
     * Calculate and update vendor's average rating
     */
    public function updateRatingStats()
    {
        $stats = VendorRating::where('vendor_id', $this->id)
            ->where('is_approved', true)
            ->selectRaw('AVG(rating) as avg_rating, COUNT(*) as total')
            ->first();

        $this->average_rating = round($stats->avg_rating ?? 0, 1);
        $this->total_ratings = $stats->total ?? 0;
        $this->save();

        return $this;
    }

    /**
     * Increment total sold count
     */
    public function incrementSoldCount($quantity = 1)
    {
        $this->total_sold = ($this->total_sold ?? 0) + $quantity;
        $this->save();
    }

    /**
     * Get rating stars for display
     */
    public function getRatingStarsAttribute()
    {
        $rating = $this->average_rating ?? 0;
        $fullStars = floor($rating);
        $halfStar = ($rating - $fullStars) >= 0.5;
        $emptyStars = 5 - $fullStars - ($halfStar ? 1 : 0);

        $stars = str_repeat('⭐', $fullStars);
        $stars .= $halfStar ? '✨' : '';
        $stars .= str_repeat('☆', $emptyStars);
        
        return $stars;
    }

    /**
     * Get rating as percentage
     */
    public function getRatingPercentageAttribute()
    {
        return ($this->average_rating ?? 0) * 20;
    }

    /**
     * Get formatted rating with total
     */
    public function getFormattedRatingAttribute()
    {
        if ($this->total_ratings === 0) {
            return 'No ratings yet';
        }
        
        return number_format($this->average_rating, 1) . ' (' . $this->total_ratings . ' ' . 
               ($this->total_ratings === 1 ? 'rating' : 'ratings') . ')';
    }

    // ============================================
    // VERIFICATION SYSTEM
    // ============================================
    
    public function verificationRequest()
    {
        return $this->hasOne(VerificationRequest::class);
    }

    public function isVerifiedVendor(): bool
    {
        return $this->verificationRequest && $this->verificationRequest->isApproved();
    }

    public function hasPendingVerification(): bool
    {
        return $this->verificationRequest && $this->verificationRequest->isPending();
    }

    /**
     * Get is_identity_verified attribute for frontend
     */
    public function getIsIdentityVerifiedAttribute(): bool
    {
        return $this->isVerifiedVendor();
    }

    /**
     * Get has_pending_verification attribute for frontend
     */
    public function getHasPendingVerificationAttribute(): bool
    {
        return $this->hasPendingVerification();
    }

    /**
     * Check if user is verified (general verification)
     */
    public function isVerified(): bool
    {
        return $this->is_verified && !is_null($this->verified_at);
    }

    /**
     * Check if user can sell products
     */
    public function canSell(): bool
    {
        return $this->isVerified();
    }

    // ============================================
    // PRODUCT RELATIONSHIPS
    // ============================================

    /**
     * Get all products by this user
     */
    public function products()
    {
        return $this->hasMany(Product::class, 'user_id');
    }

    /**
     * Get active products count
     */
    public function updateProductCount()
    {
        $this->total_products = $this->products()
            ->where('status', 'active')
            ->where('stock', '>', 0)
            ->count();
        $this->save();
    }

    // ============================================
    // ORDER RELATIONSHIPS
    // ============================================

    /**
     * Get orders as customer
     */
    public function orders()
    {
        return $this->hasMany(Shipment::class, 'user_id');
    }

    /**
     * Get orders as vendor
     */
    public function sales()
    {
        return $this->hasMany(Shipment::class, 'vendor_id');
    }

    // ============================================
    // PROFILE PICTURE
    // ============================================
    
    public function getProfilePictureUrlAttribute()
    {
        if (!$this->profile_picture) {
            return asset('images/default-avatar.png');
        }
        
        if (str_starts_with($this->profile_picture, 'http')) {
            return $this->profile_picture;
        }
        
        return asset('storage/' . $this->profile_picture);
    }

    // ============================================
    // ACCOUNT HELPERS
    // ============================================

    public function hasBankAccount(): bool
    {
        return !empty($this->account_number);
    }

    public function getMaskedAccountNumberAttribute(): string
    {
        if (!$this->account_number) {
            return 'Not Set';
        }
        
        $length = strlen($this->account_number);
        if ($length <= 4) {
            return $this->account_number;
        }
        
        return substr($this->account_number, 0, 4) . str_repeat('*', $length - 4);
    }

    // ============================================
    // QUERY SCOPES
    // ============================================

    public function scopeVerified($query)
    {
        return $query->where('is_verified', true)
                    ->whereNotNull('verified_at');
    }

    public function scopeHasNationalId($query)
    {
        return $query->whereNotNull('national_id');
    }

    public function scopeHasBankAccount($query)
    {
        return $query->whereNotNull('account_number');
    }

    public function scopeHasRatings($query)
    {
        return $query->where('total_ratings', '>', 0);
    }

    public function scopeTopRated($query, $limit = 10)
    {
        return $query->where('total_ratings', '>', 0)
                    ->orderBy('average_rating', 'desc')
                    ->orderBy('total_ratings', 'desc')
                    ->limit($limit);
    }

    public function scopeBestSellers($query, $limit = 10)
    {
        return $query->orderBy('total_sold', 'desc')
                    ->limit($limit);
    }

    // ============================================
    // STATISTICS & REPORTING
    // ============================================

    public function getRegistrationDateAttribute(): string
    {
        return $this->created_at->format('F j, Y');
    }

    public function getAccountAgeAttribute(): string
    {
        return $this->created_at->diffForHumans();
    }

    public function getIsNewUserAttribute(): bool
    {
        return $this->created_at->gt(now()->subDays(7));
    }
}