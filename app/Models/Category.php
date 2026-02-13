<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'category_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'description', // ADD THIS - exists in table!
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the products for the category.
     */
    public function products()
    {
        // Since Product model uses 'category_id' as foreign key
        // and Category uses 'category_id' as primary key
        return $this->hasMany(Product::class, 'category_id', 'category_id');
    }

    /**
     * Get the promotions for the category.
     */
    public function promotions()
    {
        return $this->hasMany(Promotion::class, 'category_id', 'category_id');
    }

    /**
     * Get active promotions for the category.
     */
    public function activePromotions()
    {
        return $this->promotions()
                    ->approved()
                    ->active()
                    ->latest('published_at');
    }

    /**
     * Scope to get categories with products.
     */
    public function scopeWithProducts($query)
    {
        return $query->with(['products' => function ($query) {
            $query->select('product_id', 'name', 'price', 'category_id');
        }]);
    }

    /**
     * Scope to get categories with promotions.
     */
    public function scopeWithPromotions($query)
    {
        return $query->with(['promotions' => function ($query) {
            $query->approved()
                  ->active()
                  ->with(['user', 'product'])
                  ->latest('published_at')
                  ->limit(5);
        }]);
    }

    /**
     * Scope to search categories by name.
     */
    public function scopeSearch($query, $search)
    {
        return $query->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
    }

    /**
     * Get the total products count in this category.
     */
    public function getProductsCountAttribute(): int
    {
        return $this->products()->count();
    }

    /**
     * Get the total active promotions count in this category.
     */
    public function getActivePromotionsCountAttribute(): int
    {
        return $this->promotions()
                    ->approved()
                    ->active()
                    ->count();
    }

    /**
     * Get the total pending promotions count in this category.
     */
    public function getPendingPromotionsCountAttribute(): int
    {
        return $this->promotions()
                    ->pending()
                    ->count();
    }

    /**
     * Get the featured promotion for this category.
     */
    public function getFeaturedPromotionAttribute()
    {
        return $this->promotions()
                    ->approved()
                    ->active()
                    ->inRandomOrder()
                    ->with(['user', 'product'])
                    ->first();
    }

    /**
     * Scope to get categories that have active promotions.
     */
    public function scopeHasActivePromotions($query)
    {
        return $query->whereHas('promotions', function ($query) {
            $query->approved()->active();
        });
    }

    /**
     * Scope to get categories with their promotion counts.
     */
    public function scopeWithPromotionCounts($query)
    {
        return $query->withCount([
            'promotions as total_promotions_count',
            'promotions as active_promotions_count' => function ($query) {
                $query->approved()->active();
            },
            'promotions as pending_promotions_count' => function ($query) {
                $query->pending();
            }
        ]);
    }

    /**
     * Scope to get popular categories based on active promotions.
     */
    public function scopePopularPromotions($query, $limit = 10)
    {
        return $query->has('promotions', '>', 0)
                    ->withCount(['promotions as active_promotions_count' => function ($query) {
                        $query->approved()->active();
                    }])
                    ->orderByDesc('active_promotions_count')
                    ->limit($limit);
    }
}