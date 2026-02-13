<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Models\User;
use App\Models\Wishlist;
use App\Models\Discount;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Carbon\Carbon;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        // Get search and category from URL parameters
        $searchTerm = $request->input('search', '');
        $categoryName = $request->input('category', '');
        
        // Get current time for discount validation
        $now = Carbon::now();
        
        // Query for REGULAR PRODUCTS (NO ACTIVE DISCOUNTS)
        $regularQuery = Product::with(['category', 'discount', 'user'])
            ->where('stock', '>', 0)
            // EXCLUDE products with active, non-expired discounts
            ->where(function ($q) use ($now) {
                $q->whereDoesntHave('discount')
                  ->orWhereHas('discount', function ($discountQuery) use ($now) {
                      // Include products with expired discounts or inactive status
                      $discountQuery->where('status', '!=', 'active')
                                   ->orWhere('end_date', '<=', $now)
                                   ->orWhereNull('end_date');
                  });
            });
        
        // Apply search filter if search term exists
        if ($searchTerm) {
            $regularQuery->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', "%{$searchTerm}%")
                  ->orWhere('description', 'like', "%{$searchTerm}%")
                  ->orWhere('reference', 'like', "%{$searchTerm}%");
            });
        }
        
        // Apply category filter if category exists
        if ($categoryName) {
            $category = Category::where('name', $categoryName)->first();
            if ($category) {
                $regularQuery->where('category_id', $category->category_id);
            }
        }
        
        // Get regular products WITHOUT active discounts
        $regularProducts = $regularQuery->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($product) use ($now) {
                $productData = [
                    'product_id' => $product->product_id,
                    'name' => $product->name,
                    'price' => floatval($product->price),
                    'image' => $product->image ? asset('storage/' . $product->image) : 'https://placehold.co/400x300/e0f2f1/065f46?text=Product',
                    'category_id' => $product->category_id,
                    'stock' => $product->stock,
                    'description' => $product->description,
                    'reference' => $product->reference,
                    'created_at' => $product->created_at,
                    'user_id' => $product->user_id,
                    'tags' => $product->tags ?? [],
                    'views' => $product->views ?? 0,
                    'sold_count' => $product->sold_count ?? 0,
                    // VENDOR DATA WITH RATING
                    'vendor' => $product->user ? [
                        'id' => $product->user->id,
                        'name' => $product->user->full_name,
                        'average_rating' => number_format($product->user->average_rating ?? 0, 1),
                        'total_ratings' => $product->user->total_ratings ?? 0,
                        'total_sold' => $product->user->total_sold ?? 0,
                        'rating_stars' => $product->user->rating_stars,
                        'rating_percentage' => $product->user->rating_percentage,
                        'is_verified' => $product->user->is_verified,
                        'formatted_rating' => $product->user->formatted_rating
                    ] : null
                ];
                
                return $productData;
            });
        
        // Get all categories
        $categories = Category::all()->map(function ($category) {
            return [
                'category_id' => $category->category_id,
                'name' => $category->name,
                'slug' => $category->slug ?? strtolower(str_replace(' ', '-', $category->name)),
                'description' => $category->description,
                'product_count' => $category->products()->where('stock', '>', 0)->count(),
            ];
        });
        
        // Get DISCOUNTED PRODUCTS (ACTIVE DISCOUNTS ONLY)
        $discountedProducts = Product::with(['category', 'discount', 'user'])
            ->whereHas('discount', function($query) use ($now) {
                $query->where('status', 'active')
                      ->where('start_date', '<=', $now)
                      ->where('end_date', '>', $now);
            })
            ->where('stock', '>', 0)
            ->orderBy('created_at', 'desc')
            ->limit(12)
            ->get()
            ->map(function ($product) use ($now) {
                $productData = [
                    'product_id' => $product->product_id,
                    'name' => $product->name,
                    'price' => floatval($product->price),
                    'image' => $product->image ? asset('storage/' . $product->image) : 'https://placehold.co/400x300/e0f2f1/065f46?text=Product',
                    'category_id' => $product->category_id,
                    'stock' => $product->stock,
                    'description' => $product->description,
                    'reference' => $product->reference,
                    'created_at' => $product->created_at,
                    'user_id' => $product->user_id,
                    'views' => $product->views ?? 0,
                    'sold_count' => $product->sold_count ?? 0,
                    // VENDOR DATA WITH RATING
                    'vendor' => $product->user ? [
                        'id' => $product->user->id,
                        'name' => $product->user->full_name,
                        'average_rating' => number_format($product->user->average_rating ?? 0, 1),
                        'total_ratings' => $product->user->total_ratings ?? 0,
                        'total_sold' => $product->user->total_sold ?? 0,
                        'rating_stars' => $product->user->rating_stars,
                        'rating_percentage' => $product->user->rating_percentage,
                        'is_verified' => $product->user->is_verified,
                        'formatted_rating' => $product->user->formatted_rating
                    ] : null
                ];
                
                if ($product->discount) {
                    $discountAmount = floatval($product->discount->discount_amount);
                    $originalPrice = floatval($product->price);
                    $discountedPrice = $originalPrice - ($originalPrice * $discountAmount / 100);
                    
                    $productData['discount_percent'] = $discountAmount;
                    $productData['discount_name'] = $product->discount->discount_name;
                    $productData['discounted_price'] = $discountedPrice;
                    $productData['discount_status'] = $product->discount->status;
                    $productData['discount_start_date'] = $product->discount->start_date;
                    $productData['discount_end_date'] = $product->discount->end_date;
                    $productData['is_discounted'] = true;
                }
                
                return $productData;
            });
        
        // Get TOP RATED VENDORS for sidebar
        $topRatedVendors = User::where('is_verified', true)
            ->where('total_ratings', '>', 0)
            ->orderBy('average_rating', 'desc')
            ->orderBy('total_ratings', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($vendor) {
                return [
                    'id' => $vendor->id,
                    'name' => $vendor->full_name,
                    'average_rating' => number_format($vendor->average_rating ?? 0, 1),
                    'total_ratings' => $vendor->total_ratings ?? 0,
                    'total_sold' => $vendor->total_sold ?? 0,
                    'profile_picture' => $vendor->profile_picture_url,
                    'rating_stars' => $vendor->rating_stars,
                    'formatted_rating' => $vendor->formatted_rating
                ];
            });
        
        // Get BEST SELLING VENDORS
        $bestSellingVendors = User::where('is_verified', true)
            ->orderBy('total_sold', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($vendor) {
                return [
                    'id' => $vendor->id,
                    'name' => $vendor->full_name,
                    'total_sold' => $vendor->total_sold ?? 0,
                    'average_rating' => number_format($vendor->average_rating ?? 0, 1),
                    'total_ratings' => $vendor->total_ratings ?? 0,
                    'profile_picture' => $vendor->profile_picture_url
                ];
            });
        
        return Inertia::render('HomePage', [
            // REGULAR products (no active discounts)
            'products' => $regularProducts,
            'categories' => $categories,
            // DISCOUNTED products (active discounts only)
            'discounted_products' => $discountedProducts,
            // Search and category filters
            'search' => $searchTerm,
            'category' => $categoryName,
            // Vendor stats
            'top_rated_vendors' => $topRatedVendors,
            'best_selling_vendors' => $bestSellingVendors,
            'stats' => [
                'total_products' => Product::count(),
                'in_stock' => Product::where('stock', '>', 0)->count(),
                'total_categories' => Category::count(),
                'discounted_products' => $discountedProducts->count(),
                'regular_products' => $regularProducts->count(),
                'active_discounts' => Discount::where('status', 'active')
                    ->where('start_date', '<=', $now)
                    ->where('end_date', '>', $now)
                    ->count(),
                'total_vendors' => User::where('is_verified', true)->count(),
                'vendors_with_ratings' => User::where('total_ratings', '>', 0)->count(),
            ],
            'flash' => [
                'success' => session('success'),
                'error' => session('error'),
            ]
        ]);
    }
    
    public function getRecentlyViewed(Request $request)
    {
        if (!Auth::check()) {
            return response()->json([]);
        }
        
        $recentlyViewed = session()->get('recently_viewed', []);
        
        if (empty($recentlyViewed)) {
            return response()->json([]);
        }
        
        $productIds = array_slice($recentlyViewed, 0, 10);
        
        $products = Product::with(['category', 'user'])
            ->whereIn('product_id', $productIds)
            ->where('stock', '>', 0)
            ->get()
            ->map(function ($product) use ($recentlyViewed) {
                $viewedAt = null;
                foreach ($recentlyViewed as $item) {
                    if ($item['product_id'] == $product->product_id) {
                        $viewedAt = $item['viewed_at'] ?? now();
                        break;
                    }
                }
                
                return [
                    'product_id' => $product->product_id,
                    'name' => $product->name,
                    'price' => floatval($product->price),
                    'image' => $product->image ? asset('storage/' . $product->image) : 'https://placehold.co/400x300/e0f2f1/065f46?text=Product',
                    'category_id' => $product->category_id,
                    'stock' => $product->stock,
                    'viewed_at' => $viewedAt,
                    'sold_count' => $product->sold_count ?? 0,
                    'vendor' => $product->user ? [
                        'name' => $product->user->full_name,
                        'average_rating' => number_format($product->user->average_rating ?? 0, 1),
                        'total_ratings' => $product->user->total_ratings ?? 0,
                        'rating_stars' => $product->user->rating_stars
                    ] : null
                ];
            });
        
        return response()->json($products);
    }
    
    public function search(Request $request)
    {
        $now = Carbon::now();
        
        $query = Product::with(['category', 'discount', 'user'])
            ->where('stock', '>', 0)
            ->whereDoesntHave('discount', function ($q) use ($now) {
                $q->where('status', 'active')
                  ->where('start_date', '<=', $now)
                  ->where('end_date', '>', $now);
            });
        
        if ($request->has('q') && $request->q) {
            $searchTerm = $request->q;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', "%{$searchTerm}%")
                  ->orWhere('description', 'like', "%{$searchTerm}%")
                  ->orWhere('reference', 'like', "%{$searchTerm}%");
            });
        }
        
        if ($request->has('category') && $request->category) {
            $query->whereHas('category', function ($q) use ($request) {
                $q->where('name', $request->category);
            });
        }
        
        $products = $query->paginate(12);
        
        return Inertia::render('SearchPage', [
            'products' => $products,
            'searchTerm' => $request->q ?? '',
            'category' => $request->category ?? '',
        ]);
    }
    
    public function categoryProducts($categorySlug)
    {
        $now = Carbon::now();
        
        $category = Category::where('slug', $categorySlug)->firstOrFail();
        
        $products = Product::with(['category', 'discount', 'user'])
            ->where('category_id', $category->category_id)
            ->where('stock', '>', 0)
            ->whereDoesntHave('discount', function ($q) use ($now) {
                $q->where('status', 'active')
                  ->where('start_date', '<=', $now)
                  ->where('end_date', '>', $now);
            })
            ->paginate(12);
        
        return Inertia::render('CategoryPage', [
            'category' => $category,
            'products' => $products,
        ]);
    }
    
    public function discountedProducts()
    {
        $now = Carbon::now();
        
        $products = Product::with(['category', 'discount', 'user'])
            ->whereHas('discount', function($query) use ($now) {
                $query->where('status', 'active')
                      ->where('start_date', '<=', $now)
                      ->where('end_date', '>', $now);
            })
            ->where('stock', '>', 0)
            ->paginate(12);
        
        return Inertia::render('DiscountedPage', [
            'products' => $products,
            'title' => 'Discounted Products',
            'description' => 'Special offers and discounts available now!',
        ]);
    }
}