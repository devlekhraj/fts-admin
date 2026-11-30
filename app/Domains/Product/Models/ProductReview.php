<?php

declare(strict_types=1);

namespace App\Domains\Product\Models;

use App\Domains\User\Models\User;
use App\Support\Eloquent\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A customer's review of a product. The storefront saves it as PENDING and only shows APPROVED ones.
 */
final class ProductReview extends BaseModel
{
    public const STATUS_PENDING = 0;
    public const STATUS_APPROVED = 1;
    public const STATUS_REJECTED = 2;

    protected $table = 'product_reviews';

    protected $fillable = ['product_id', 'user_id', 'rating', 'review', 'status'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
