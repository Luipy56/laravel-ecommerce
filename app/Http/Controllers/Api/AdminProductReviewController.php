<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminProductReviewResource;
use App\Models\ProductReview;
use App\Support\CaseInsensitiveLike;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminProductReviewController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min(100, (int) $request->get('per_page', 20)));

        $query = ProductReview::query()
            ->with(['client.contacts', 'product'])
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', $request->get('status'));
        }

        if ($request->filled('product_id')) {
            $query->where('product_id', (int) $request->get('product_id'));
        }

        if ($request->filled('search')) {
            $term = CaseInsensitiveLike::containsPattern((string) $request->get('search'));
            $op = CaseInsensitiveLike::operator();
            $query->where(function ($q) use ($term, $op) {
                $q->where('comment', $op, $term)
                    ->orWhereHas('client', function ($cq) use ($term, $op) {
                        $cq->where('login_email', $op, $term)
                            ->orWhereHas('contacts', function ($ccq) use ($term, $op) {
                                $ccq->where('name', $op, $term)
                                    ->orWhere('surname', $op, $term);
                            });
                    });
            });
        }

        $reviews = $query->paginate($perPage);

        $hiddenCount = ProductReview::hidden()->count();

        return response()->json([
            'success' => true,
            'data' => AdminProductReviewResource::collection($reviews),
            'meta' => [
                'current_page' => $reviews->currentPage(),
                'last_page' => $reviews->lastPage(),
                'per_page' => $reviews->perPage(),
                'total' => $reviews->total(),
                'hidden_count' => $hiddenCount,
            ],
        ]);
    }

    public function show(ProductReview $review): JsonResponse
    {
        $review->load(['client.contacts', 'product']);

        return response()->json([
            'success' => true,
            'data' => new AdminProductReviewResource($review),
        ]);
    }

    /**
     * Toggle visibility: published ↔ hidden.
     */
    public function toggleVisibility(ProductReview $review): JsonResponse
    {
        $newStatus = $review->status === ProductReview::STATUS_HIDDEN
            ? ProductReview::STATUS_PUBLISHED
            : ProductReview::STATUS_HIDDEN;

        $review->update(['status' => $newStatus]);

        return response()->json([
            'success' => true,
            'data' => new AdminProductReviewResource($review->fresh()->load(['client.contacts', 'product'])),
        ]);
    }

    public function destroy(ProductReview $review): JsonResponse
    {
        $review->delete();

        return response()->json(['success' => true]);
    }
}
