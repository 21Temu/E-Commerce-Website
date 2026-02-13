<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Models\VendorRating;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class RatingController extends Controller
{
    /**
     * Get rating data for an order
     */
    public function getRatingData($orderId)
    {
        $order = Shipment::with(['vendor', 'product'])
            ->where('user_id', Auth::id())
            ->findOrFail($orderId);

        // Check if order is delivered
        if ($order->status !== 'delivered') {
            return response()->json([
                'error' => 'You can only rate vendors for delivered orders'
            ], 403);
        }

        // Check if already rated
        $existingRating = VendorRating::where('order_id', $orderId)
            ->where('customer_id', Auth::id())
            ->first();

        return response()->json([
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'product_name' => $order->product_name,
                'product_image' => $order->product_image_url,
                'vendor_id' => $this->getVendorId($order),
                'vendor_name' => $this->getVendorName($order),
                'delivered_at' => $order->updated_at,
            ],
            'can_rate' => !$existingRating,
            'existing_rating' => $existingRating
        ]);
    }

    /**
     * Submit a rating for a vendor
     */
    public function submitRating(Request $request, $orderId)
    {
        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'review' => 'nullable|string|max:500'
        ]);

        $order = Shipment::with(['vendor', 'product', 'product.user'])
            ->where('user_id', Auth::id())
            ->findOrFail($orderId);

        // Check if order is delivered
        if ($order->status !== 'delivered') {
            return response()->json([
                'error' => 'You can only rate vendors for delivered orders'
            ], 403);
        }

        // Check if already rated
        $existingRating = VendorRating::where('order_id', $orderId)
            ->where('customer_id', Auth::id())
            ->first();

        if ($existingRating) {
            return response()->json([
                'error' => 'You have already rated this order'
            ], 403);
        }

        // ✅ FIX: Get vendor_id from multiple sources
        $vendorId = $this->getVendorId($order);
        
        if (!$vendorId) {
            return response()->json([
                'error' => 'Cannot identify vendor for this order. Please contact support.'
            ], 400);
        }

        DB::beginTransaction();

        try {
            // Create rating
            $rating = VendorRating::create([
                'customer_id' => Auth::id(),
                'vendor_id' => $vendorId,
                'order_id' => $orderId,
                'rating' => $request->rating,
                'review' => $request->review,
                'is_approved' => true
            ]);

            // Update vendor's rating stats
            $vendor = User::find($vendorId);
            if ($vendor) {
                $vendor->updateRatingStats();
            }

            DB::commit();

            // ✅ Return Inertia response instead of JSON
            return redirect()->back()->with('success', 'Thank you for rating this vendor!');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Failed to submit rating: ' . $e->getMessage());
        }
    }

    /**
     * Update an existing rating
     */
    public function updateRating(Request $request, $ratingId)
    {
        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'review' => 'nullable|string|max:500'
        ]);

        $rating = VendorRating::where('customer_id', Auth::id())
            ->findOrFail($ratingId);

        DB::beginTransaction();

        try {
            $rating->update([
                'rating' => $request->rating,
                'review' => $request->review,
                'is_edited' => true
            ]);

            // Update vendor's rating stats
            if ($rating->vendor) {
                $rating->vendor->updateRatingStats();
            }

            DB::commit();

            return redirect()->back()->with('success', 'Rating updated successfully!');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Failed to update rating: ' . $e->getMessage());
        }
    }

    /**
     * Get vendor ID from order (fallback to product owner)
     */
    private function getVendorId($order)
    {
        // Try from order vendor_id
        if ($order->vendor_id) {
            return $order->vendor_id;
        }
        
        // Try from product relationship
        if ($order->product && $order->product->user_id) {
            return $order->product->user_id;
        }
        
        // Try from product user relationship
        if ($order->product && $order->product->user) {
            return $order->product->user->id;
        }
        
        // Try to load product directly
        $product = Product::find($order->product_id);
        if ($product && $product->user_id) {
            return $product->user_id;
        }
        
        return null;
    }

    /**
     * Get vendor name from order
     */
    private function getVendorName($order)
    {
        $vendorId = $this->getVendorId($order);
        
        if ($vendorId) {
            $vendor = User::find($vendorId);
            if ($vendor) {
                return $vendor->full_name ?? $vendor->name ?? 'Vendor';
            }
        }
        
        return 'Vendor';
    }

    /**
     * Check if user can rate an order
     */
    public function canRate($orderId)
    {
        $order = Shipment::where('user_id', Auth::id())
            ->findOrFail($orderId);

        $canRate = $order->status === 'delivered' && 
                  !VendorRating::where('order_id', $orderId)
                      ->where('customer_id', Auth::id())
                      ->exists();

        return response()->json([
            'can_rate' => $canRate,
            'order_status' => $order->status
        ]);
    }

    /**
     * Get vendor rating statistics
     */
    public function getVendorStats($vendorId)
    {
        $vendor = User::findOrFail($vendorId);

        $ratings = VendorRating::where('vendor_id', $vendorId)
            ->where('is_approved', true)
            ->get();

        $ratingDistribution = [
            5 => $ratings->where('rating', 5)->count(),
            4 => $ratings->where('rating', 4)->count(),
            3 => $ratings->where('rating', 3)->count(),
            2 => $ratings->where('rating', 2)->count(),
            1 => $ratings->where('rating', 1)->count()
        ];

        $recentRatings = VendorRating::with(['customer'])
            ->where('vendor_id', $vendorId)
            ->where('is_approved', true)
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($rating) {
                return [
                    'id' => $rating->rating_id,
                    'customer_name' => $rating->customer->full_name ?? 'Anonymous',
                    'rating' => $rating->rating,
                    'stars' => $rating->stars,
                    'review' => $rating->review,
                    'created_at' => $rating->created_at->diffForHumans(),
                    'is_edited' => $rating->is_edited
                ];
            });

        return response()->json([
            'vendor' => [
                'id' => $vendor->id,
                'name' => $vendor->full_name,
                'average_rating' => number_format($vendor->average_rating ?? 0, 1),
                'total_ratings' => $vendor->total_ratings ?? 0,
                'total_sold' => $vendor->total_sold ?? 0,
                'rating_stars' => $vendor->rating_stars ?? '☆☆☆☆☆',
                'rating_percentage' => $vendor->rating_percentage ?? 0
            ],
            'distribution' => $ratingDistribution,
            'recent_ratings' => $recentRatings
        ]);
    }

    /**
     * Vendor ratings page (for verified vendors)
     */
    public function vendorRatings()
    {
        $user = Auth::user();
        
        if (!$user->verified_at) {
            return redirect()->back()->with('error', 'Only verified vendors can view this page.');
        }

        $ratings = VendorRating::with(['customer'])
            ->where('vendor_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return Inertia::render('Vendor/Ratings', [
            'ratings' => $ratings,
            'stats' => [
                'average' => number_format($user->average_rating ?? 0, 1),
                'total' => $user->total_ratings ?? 0,
                'sold' => $user->total_sold ?? 0
            ]
        ]);
    }
}