<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ProductReview;
use Botble\Base\Enums\BaseStatusEnum;
use Botble\Ecommerce\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class ProductReviewController extends Controller
{
    /**
     * This function gets all the reviews for ONE specific product,
     * combining local KSA reviews and fetched UAE reviews with caching.
     */
    public function index(Product $product)
    {
        $cacheKey = "product_reviews_combined_{$product->id}";
        $cacheTtl = (int) env('PRODUCT_REVIEWS_CACHE_TTL', 21600); // 6 hours default

        $reviews = Cache::remember($cacheKey, $cacheTtl, function () use ($product) {
            return $this->fetchCombinedReviews($product);
        });

        return response()->json($reviews);
    }

    /**
     * Internal method to fetch, sanitize, and merge KSA + UAE reviews.
     */
    protected function fetchCombinedReviews(Product $product): array
    {
        // 1. Fetch published KSA reviews
        $ksaReviews = ProductReview::where('product_id', $product->id)
            ->where('status', BaseStatusEnum::PUBLISHED)
            ->select(['id', 'customer_name', 'star', 'comment', 'images', 'created_at'])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($r) {
                return [
                    'id'            => 'ksa_' . $r->id,
                    'customer_name' => $r->customer_name ?: 'Verified Customer',
                    'star'          => (float) $r->star,
                    'comment'       => $r->comment,
                    'country'       => 'SA',
                    'created_at'    => $r->created_at ? $r->created_at->toISOString() : null,
                    'images'        => $r->images ?? [],
                    'source'        => 'KSA',
                ];
            })
            ->toArray();

        // 2. Fetch UAE reviews via UAE review API
        $uaeReviews = [];
        $uaeApiUrl = env('UAE_REVIEW_API_URL', 'https://admin.ahmedalmaghribi.com/public/api/external/product-reviews');
        $timeout = (float) env('UAE_REVIEW_API_TIMEOUT', 3.0);

        if (!empty($uaeApiUrl)) {
            try {
                $params = array_filter([
                    'barcode' => $product->barcode,
                    'sku'     => $product->sku,
                    'name'    => $product->name,
                ]);

                $response = Http::timeout($timeout)->get($uaeApiUrl, $params);
                if ($response->successful()) {
                    $data = $response->json();
                    if (is_array($data)) {
                        $uaeReviews = $data;
                    }
                }
            } catch (\Throwable $e) {
                Log::warning("Could not fetch UAE reviews for product [{$product->id} - {$product->name}]: " . $e->getMessage());
            }
        }

        // 3. Merge and sort newest first
        $combined = array_merge($ksaReviews, $uaeReviews);
        usort($combined, function ($a, $b) {
            $dateA = strtotime($a['created_at'] ?? '1970-01-01');
            $dateB = strtotime($b['created_at'] ?? '1970-01-01');
            return $dateB <=> $dateA;
        });

        return $combined;
    }

    /**
     * This function saves a new review that comes from the React form.
     */
    public function store(Request $request)
    {
        // First, we check if the data sent to us is valid.
        $validator = Validator::make($request->all(), [
            'product_id' => 'required|exists:ec_products,id',
            'star' => 'required|integer|min:1|max:5',
            'comment' => 'required|string',
            'customer_name' => 'required|string|max:100',
            'customer_email' => 'required|email|max:100',
            'customer_phone' => 'required|string|max:50',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Get the validated data from the validator.
        $validatedData = $validator->validated();

        // **THIS IS THE CHANGE**: We force the status to 'pending'.
        $reviewData = array_merge($validatedData, ['status' => 'pending']);

        // Create the new review with our modified data.
        $review = ProductReview::create($reviewData);

        // Send back a success message.
        return response()->json($review, 201);
    }
}