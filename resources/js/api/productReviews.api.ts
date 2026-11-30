import { http } from './http';

export type ReviewStatus = 'pending' | 'approved' | 'rejected';

export type ProductReviewItem = {
  id: number;
  rating: number;
  review: string;
  status: ReviewStatus;
  created_at?: string | null;
  customer: { id?: number | string | null; name?: string | null; email?: string | null };
  product: { id?: number | string | null; name?: string | null; slug?: string | null; sku?: string | null };
};

export type ProductReviewListResponse = {
  data: ProductReviewItem[];
  meta?: {
    current_page?: number;
    per_page?: number;
    total?: number;
    last_page?: number;
    counts?: Record<ReviewStatus, number>;
  };
};

export type ListProductReviewsParams = {
  page?: number;
  per_page?: number;
  search?: string;
  status?: ReviewStatus | 'all';
  rating?: number;
};

export async function listProductReviews(params?: ListProductReviewsParams): Promise<ProductReviewListResponse> {
  const response = await http.get('/admin/product-reviews', { params });
  return response as unknown as ProductReviewListResponse;
}

export async function setProductReviewStatus(id: number, status: ReviewStatus): Promise<void> {
  await http.put(`/admin/product-reviews/${id}/status`, { status });
}

export async function deleteProductReview(id: number): Promise<void> {
  await http.delete(`/admin/product-reviews/${id}`);
}
