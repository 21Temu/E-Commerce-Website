<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\WishlistController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\RatingController;

// ========== PUBLIC API ROUTES ==========
Route::get('/test', function () {
    return response()->json([
        'message' => 'API is working!',
        'status' => 'success',
        'timestamp' => now()->toDateTimeString()
    ]);
});

// Authentication API routes
Route::post('/register', [AuthController::class, 'registerApi']);
Route::post('/login', [AuthController::class, 'loginApi']);

// ========== PUBLIC NEWS API ROUTES ==========
Route::prefix('news')->group(function () {
    Route::get('/', [NewsController::class, 'apiIndex']);
    Route::get('/latest', [NewsController::class, 'apiLatest']);
    Route::get('/{news}', [NewsController::class, 'apiShow']);
});

// ========== PUBLIC PROMOTIONS API ROUTES ==========
Route::prefix('promotions')->group(function () {
    Route::get('/', [PromotionController::class, 'apiIndex']);
    Route::get('/featured', [PromotionController::class, 'apiFeatured']);
    Route::get('/stats', [PromotionController::class, 'apiStats']);
    Route::get('/{promotion}', [PromotionController::class, 'apiShow']);
});

// ========== PUBLIC CATEGORIES API ==========
Route::get('/categories', function () {
    return \App\Models\Category::withCount('products')->get();
});

// ========== PUBLIC VENDOR RATINGS API ==========
Route::get('/vendors/{vendor}/public-ratings', [RatingController::class, 'getVendorStats']);

// ========== PROTECTED API ROUTES (REQUIRE SANCTUM TOKEN) ==========
Route::middleware(['auth:sanctum'])->group(function () {
    
    // ===== AUTHENTICATION =====
    Route::post('/logout', [AuthController::class, 'logoutApi']);
    Route::get('/user', [AuthController::class, 'me']);
    
    // ===== CART API =====
    Route::prefix('cart')->group(function () {
        Route::get('/', [CartController::class, 'apiIndex']);
        Route::get('/count', [CartController::class, 'getCartCount']);
        Route::get('/total', [CartController::class, 'getCartTotal']);
        Route::post('/add', [CartController::class, 'apiAdd']);
        Route::post('/{id}', [CartController::class, 'apiUpdate']);
        Route::delete('/{id}', [CartController::class, 'apiRemove']);
        Route::delete('/clear', [CartController::class, 'apiClear']);
    });
    
    // ===== WISHLIST API =====
    Route::prefix('wishlist')->group(function () {
        Route::get('/', [WishlistController::class, 'apiIndex']);
        Route::get('/count', [WishlistController::class, 'getWishlistCount']);
        Route::post('/add', [WishlistController::class, 'apiAdd']);
        Route::post('/toggle', [WishlistController::class, 'apiToggle']);
        Route::delete('/{id}', [WishlistController::class, 'apiRemove']);
        Route::delete('/clear', [WishlistController::class, 'apiClear']);
        Route::post('/move-to-cart/{id}', [WishlistController::class, 'apiMoveToCart']);
    });
    
    // ===== MESSAGES API =====
    Route::prefix('messages')->group(function () {
        Route::get('/conversations', [MessageController::class, 'apiConversations']);
        Route::get('/unread-count', [MessageController::class, 'unreadCount']);
        Route::get('/shipment/{shipment}', [MessageController::class, 'apiGetMessages']);
        Route::post('/shipment/{shipment}/send', [MessageController::class, 'apiSendMessage']);
    });
    
    // ===== RATINGS API =====
    Route::prefix('ratings')->group(function () {
        Route::get('/vendors/{vendor}/stats', [RatingController::class, 'getVendorStats']);
        Route::get('/orders/{order}/can-rate', [RatingController::class, 'canRate']);
        Route::post('/orders/{order}/rate', [RatingController::class, 'submitRating']);
        Route::put('/{rating}', [RatingController::class, 'updateRating']);
    });
    
    // ===== VENDOR PROMOTIONS API (VERIFIED ONLY) =====
    Route::middleware(['verified'])->group(function () {
        Route::prefix('vendor/promotions')->group(function () {
            Route::get('/', [PromotionController::class, 'vendorApiIndex']);
            Route::post('/', [PromotionController::class, 'vendorApiStore']);
            Route::get('/{promotion}', [PromotionController::class, 'vendorApiShow']);
            Route::put('/{promotion}', [PromotionController::class, 'vendorApiUpdate']);
            Route::delete('/{promotion}', [PromotionController::class, 'vendorApiDestroy']);
        });
    });
    
    // ===== ADMIN API ROUTES =====
    Route::middleware(['admin'])->group(function () {
        Route::prefix('admin')->group(function () {
            // Admin News Management
            Route::prefix('news')->group(function () {
                Route::get('/', [NewsController::class, 'adminApiIndex']);
                Route::post('/', [NewsController::class, 'adminApiStore']);
                Route::put('/{news}', [NewsController::class, 'adminApiUpdate']);
                Route::delete('/{news}', [NewsController::class, 'adminApiDestroy']);
            });
            
            // Admin Promotions Management
            Route::prefix('promotions')->group(function () {
                Route::get('/', [PromotionController::class, 'adminApiIndex']);
                Route::get('/pending', [PromotionController::class, 'adminApiPending']);
                Route::post('/{promotion}/approve', [PromotionController::class, 'adminApiApprove']);
                Route::post('/{promotion}/reject', [PromotionController::class, 'adminApiReject']);
            });
        });
    });
});

// ========== FALLBACK FOR UNDEFINED API ROUTES ==========
Route::fallback(function () {
    return response()->json([
        'message' => 'API endpoint not found',
        'status' => 'error',
        'available_endpoints' => [
            'GET /api/test',
            'POST /api/register',
            'POST /api/login',
            'GET /api/news',
            'GET /api/news/latest',
            'GET /api/news/{id}',
            'GET /api/promotions',
            'GET /api/promotions/featured',
            'GET /api/promotions/stats',
            'GET /api/promotions/{id}',
            'GET /api/categories',
            'GET /api/vendors/{vendor}/public-ratings',
            '--- PROTECTED (Require Auth) ---',
            'POST /api/logout',
            'GET /api/user',
            'GET /api/cart/count',
            'GET /api/wishlist/count',
            'GET /api/messages/unread-count'
        ]
    ], 404);
});