<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\WishlistController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\VerificationController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\DiscountController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\AdditionalImageController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\PromotionController;

// ========== PUBLIC ROUTES ==========
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/search', [HomeController::class, 'search'])->name('search');
Route::get('/category/{categorySlug}', [HomeController::class, 'categoryProducts'])->name('category.products');

// Product Details Route - Public (for customers)
Route::get('/product/{id}', [ProductController::class, 'showDetails'])->name('product.details');

// Product routes (public)
Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');
Route::get('/public-products', [ProductController::class, 'publicIndex'])->name('public.products');

// ========== PUBLIC NEWS ROUTES ==========
Route::prefix('news')->name('news.')->group(function () {
    Route::get('/', [NewsController::class, 'index'])->name('index');
    Route::get('/{news}', [NewsController::class, 'show'])->name('show');
});

// ========== PUBLIC PROMOTIONS ROUTES ==========
Route::prefix('promotions')->name('promotions.')->group(function () {
    Route::get('/', [PromotionController::class, 'index'])->name('index');
    Route::get('/{promotion}', [PromotionController::class, 'show'])->name('show');
});

// ========== GUEST ROUTES ==========
Route::middleware(['guest'])->group(function () {
    // Register
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');
    
    // Login
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');

    Route::post('/forgot-password-otp', [AuthController::class, 'sendOtp'])->name('password.otp.send');
    Route::post('/verify-login-otp', [AuthController::class, 'verifyOtp'])->name('password.otp.verify');
});

// ========== AUTHENTICATED ROUTES ==========
Route::middleware(['auth'])->group(function () {
    // Logout
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    
    // Check session
    Route::get('/check-session', [AuthController::class, 'checkSession']);
    
    // Profile
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile');
    Route::match(['put', 'post'], '/upload-profile-picture', [ProfileController::class, 'uploadProfilePicture'])->name('profile.upload-picture');
    
    // ============================================
    // VENDOR ORDERS - NO VERIFICATION REQUIRED
    // ============================================
    Route::get('/orders/manage-orders', [ShipmentController::class, 'vendorOrders'])->name('orders.vendor');
    Route::match(['put', 'post'], '/orders/{order}/status', [ShipmentController::class, 'updateStatus'])->name('orders.update-status');
    Route::post('/orders/{order}/cancel', [ShipmentController::class, 'cancel'])->name('orders.cancel');
    
    // ============================================
    // CUSTOMER ORDERS
    // ============================================
    Route::get('/orders/my-orders', [ShipmentController::class, 'customerOrders'])->name('orders.customer');
    Route::get('/orders/{order}', [ShipmentController::class, 'show'])->name('orders.show');
    
    // ============================================
    // RATING SYSTEM ROUTES
    // ============================================
    Route::get('/orders/{order}/rating', [RatingController::class, 'getRatingData'])->name('orders.rating.data');
    Route::post('/orders/{order}/rating', [RatingController::class, 'submitRating'])->name('orders.rating.submit');
    Route::post('/orders/{order}/rate', [RatingController::class, 'submitRating'])->name('orders.rate');
    Route::get('/orders/{order}/can-rate', [RatingController::class, 'canRate'])->name('orders.can-rate');
    Route::put('/ratings/{rating}', [RatingController::class, 'updateRating'])->name('ratings.update');
    Route::get('/vendors/{vendor}/ratings', [RatingController::class, 'getVendorStats'])->name('vendors.ratings');
    
    // ============================================
    // CART ROUTES
    // ============================================
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
    Route::delete('/cart/clear', [CartController::class, 'clear'])->name('cart.clear');
    Route::put('/cart/{id}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/{id}', [CartController::class, 'destroy'])->name('cart.destroy');
    Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
    Route::delete('/cart/remove/{id}', [CartController::class, 'remove'])->name('cart.remove');
    
    // ============================================
    // WISHLIST ROUTES
    // ============================================
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist', [WishlistController::class, 'store'])->name('wishlist.store');
    Route::delete('/wishlist/clear', [WishlistController::class, 'clear'])->name('wishlist.clear');
    Route::delete('/wishlist/{id}', [WishlistController::class, 'destroy'])->name('wishlist.destroy');
    Route::delete('/wishlist/remove/{product_id}', [WishlistController::class, 'remove'])->name('wishlist.remove');
    Route::post('/wishlist/add', [WishlistController::class, 'add'])->name('wishlist.add');
    Route::post('/wishlist/toggle', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
    Route::post('/wishlist/move-to-cart/{id}', [WishlistController::class, 'moveToCart'])->name('wishlist.move-to-cart');

    // ============================================
    // PAYMENT ROUTES
    // ============================================
    Route::prefix('payment')->name('payment.')->group(function () {
        Route::get('/', [PaymentController::class, 'show'])->name('show');
        Route::post('/process', [PaymentController::class, 'process'])->name('process');
        Route::get('/success', [PaymentController::class, 'success'])->name('success');
        Route::get('/cancel', [PaymentController::class, 'cancel'])->name('cancel');
        Route::post('/webhook', [PaymentController::class, 'webhook'])->name('webhook');
    });

    // ============================================
    // MESSAGE ROUTES
    // ============================================
    Route::prefix('messages')->name('messages.')->group(function () {
        Route::get('/conversations', [MessageController::class, 'conversations'])->name('conversations');
        Route::get('/shipment/{shipment}', [MessageController::class, 'show'])->name('show');
        Route::post('/shipment/{shipment}/send', [MessageController::class, 'sendMessage'])->name('send');
        Route::get('/shipment/{shipment}/list', [MessageController::class, 'getMessages'])->name('list');
        Route::get('/unread-count', [MessageController::class, 'unreadCount'])->name('unread-count');
    });
    
    // ============================================
    // SETTINGS ROUTES
    // ============================================
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/', [SettingsController::class, 'index'])->name('page');
        Route::post('/verify-password', [SettingsController::class, 'verifyPassword'])->name('verify-password');
        Route::match(['put', 'post'], '/profile', [SettingsController::class, 'updateProfile'])->name('profile.update');
        Route::match(['put', 'post'], '/account-number', [SettingsController::class, 'updateAccountNumber'])->name('account-number.update');
        Route::match(['put', 'post'], '/password', [SettingsController::class, 'updatePassword'])->name('password.update');
        Route::match(['put', 'post'], '/profile-picture', [SettingsController::class, 'updateProfilePicture'])->name('profile-picture.update');
        Route::delete('/account', [SettingsController::class, 'deleteAccount'])->name('account.delete');
    });
    
    // ============================================
    // VERIFICATION REQUEST (Accessible while unverified)
    // ============================================
    Route::prefix('verification')->name('verification.')->group(function () {
        Route::get('/request', [VerificationController::class, 'create'])->name('request');
        Route::post('/submit', [VerificationController::class, 'store'])->name('submit');
        Route::post('/upload-id-image', [VerificationController::class, 'uploadIdImage'])->name('upload-id-image');
    });
    
    // -----------------------------------------------------------------
    // VERIFIED ONLY ROUTES - ONLY FOR VERIFIED VENDORS
    // -----------------------------------------------------------------
    Route::middleware(['verified'])->group(function () {
        
        // Products Management - ONLY VERIFIED VENDORS
        Route::prefix('products')->name('products.')->group(function () {
            Route::get('/', [ProductController::class, 'index'])->name('index');
            Route::get('/create', [ProductController::class, 'create'])->name('create');
            Route::post('/', [ProductController::class, 'store'])->name('store');
            Route::get('/{product}/edit', [ProductController::class, 'edit'])->name('edit');
            Route::match(['put', 'post'], '/{product}', [ProductController::class, 'update'])->name('update');
            Route::delete('/{product}', [ProductController::class, 'destroy'])->name('destroy');
            Route::get('/my-products/{product}', [ProductController::class, 'showMyProduct'])->name('show.my');
            Route::get('/{product}/add-images', [ProductController::class, 'showAddImages'])->name('add.images');
        });

        // Discount Management Routes - ONLY VERIFIED VENDORS
        Route::prefix('discounts')->name('discounts.')->group(function () {
            Route::get('/', [DiscountController::class, 'index'])->name('index');
            Route::post('/', [DiscountController::class, 'store'])->name('store');
            Route::match(['put', 'post'], '/{id}', [DiscountController::class, 'update'])->name('update');
            Route::delete('/{id}', [DiscountController::class, 'destroy'])->name('destroy');
        });

        // Vendor can view their ratings - ONLY VERIFIED VENDORS
        Route::get('/vendor/ratings', [RatingController::class, 'vendorRatings'])->name('vendor.ratings');
        
        // ============================================
        // VENDOR PROMOTIONS MANAGEMENT - COMPLETE WITH ALL ROUTES
        // ============================================
        Route::prefix('vendor/promotions')->name('vendor.promotions.')->group(function () {
            // View routes
            Route::get('/', [PromotionController::class, 'vendorIndex'])->name('index');
            Route::get('/create', [PromotionController::class, 'create'])->name('create');
            
            // ✅ POST route for creating promotions - FIXED
            Route::post('/', [PromotionController::class, 'store'])->name('store');
            
            // Edit, Update, Delete routes
            Route::get('/{promotion}/edit', [PromotionController::class, 'edit'])->name('edit');
            Route::match(['put', 'post'], '/{promotion}', [PromotionController::class, 'update'])->name('update');
            Route::delete('/{promotion}', [PromotionController::class, 'destroy'])->name('destroy');
            
            // ✅ ADD THESE MISSING ROUTES FOR API CALLS
            Route::get('/active', [PromotionController::class, 'activePromotions'])->name('active');
            Route::get('/pending-count', [PromotionController::class, 'pendingCount'])->name('pending-count');
        });
        
        // ============================================
        // API-LIKE ROUTES FOR ADDITIONAL IMAGES
        // ============================================
        Route::prefix('api')->group(function () {
            Route::post('/product/{id}/additional-images', [AdditionalImageController::class, 'store'])->name('api.product.additional.images.store');
            Route::get('/product/{id}/additional-images', [AdditionalImageController::class, 'index'])->name('api.product.additional.images');
            Route::delete('/additional-images/{id}', [AdditionalImageController::class, 'destroy'])->name('api.additional.images.destroy');
            Route::post('/product/{id}/additional-images/order', [AdditionalImageController::class, 'updateOrder'])->name('api.product.additional.images.order');
            Route::post('/additional-images/{id}/select', [AdditionalImageController::class, 'setSelected'])->name('api.additional.images.select');
            
            // ✅ ADD THIS FOR VENDOR PRODUCTS
            Route::get('/user/products', [ProductController::class, 'getUserProducts'])->name('api.user.products');
        });
    });

    // -----------------------------------------------------------------
    // VERIFICATION APPROVAL ROUTES (For Admin)
    // -----------------------------------------------------------------
    Route::prefix('admin/verifications')->name('admin.verifications.')->group(function () {
        Route::get('/', [VerificationController::class, 'adminIndex'])->name('index');
        Route::post('/{verificationRequest}/approve', [VerificationController::class, 'approve'])->name('approve');
        Route::post('/{verificationRequest}/reject', [VerificationController::class, 'reject'])->name('reject');
    });
});

// ========== FALLBACK ==========
Route::fallback(function () {
    return redirect('/');
});