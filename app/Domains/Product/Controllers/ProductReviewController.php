<?php

declare(strict_types=1);

namespace App\Domains\Product\Controllers;

use App\Domains\Product\Models\ProductReview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Admin side of product reviews: list them by status, approve, reject or delete.
 * Customers write reviews through the storefront API; a review is only shown there once approved.
 */
final class ProductReviewController extends Controller
{
    private const STATUS_BY_NAME = [
        'pending' => ProductReview::STATUS_PENDING,
        'approved' => ProductReview::STATUS_APPROVED,
        'rejected' => ProductReview::STATUS_REJECTED,
    ];

    public function adminList(Request $request): JsonResponse
    {
        $query = ProductReview::query()
            ->with(['user:id,name,email', 'product:id,name,slug,sku'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $status = (string) $request->query('status', 'pending');
        if (isset(self::STATUS_BY_NAME[$status])) {
            $query->where('status', self::STATUS_BY_NAME[$status]);
        }

        $rating = (int) $request->query('rating', 0);
        if ($rating >= 1 && $rating <= 5) {
            $query->where('rating', $rating);
        }

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('review', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                    ->orWhereHas('product', fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"));
            });
        }

        $perPage = max(1, min((int) $request->query('per_page', 15), 100));
        $paginator = $query->paginate($perPage);

        $counts = ProductReview::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return response()->json([
            'data' => collect($paginator->items())->map(fn (ProductReview $review): array => $this->present($review))->values(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
                'counts' => [
                    'pending' => (int) ($counts[ProductReview::STATUS_PENDING] ?? 0),
                    'approved' => (int) ($counts[ProductReview::STATUS_APPROVED] ?? 0),
                    'rejected' => (int) ($counts[ProductReview::STATUS_REJECTED] ?? 0),
                ],
            ],
        ]);
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:pending,approved,rejected'],
        ]);

        $review = ProductReview::query()->findOrFail($id);
        $review->status = self::STATUS_BY_NAME[$validated['status']];
        $review->save();

        return response()->json([
            'message' => 'Review ' . $validated['status'] . '.',
            'data' => $this->present($review->load(['user:id,name,email', 'product:id,name,slug,sku'])),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        ProductReview::query()->findOrFail($id)->delete();

        return response()->json(['message' => 'Review deleted.']);
    }

    /** @return array<string, mixed> */
    private function present(ProductReview $review): array
    {
        $statusName = array_search((int) $review->status, self::STATUS_BY_NAME, true);

        return [
            'id' => $review->id,
            'rating' => (int) $review->rating,
            'review' => (string) $review->review,
            'status' => $statusName === false ? 'pending' : $statusName,
            'created_at' => $review->created_at,
            'customer' => [
                'id' => $review->user_id,
                'name' => $review->user?->name,
                'email' => $review->user?->email,
            ],
            'product' => [
                'id' => $review->product_id,
                'name' => $review->product?->name,
                'slug' => $review->product?->slug,
                'sku' => $review->product?->sku,
            ],
        ];
    }
}
