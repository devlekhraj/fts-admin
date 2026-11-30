<?php

declare(strict_types=1);

use App\Domains\Product\Controllers\ProductReviewController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:admin_api'])->prefix('admin')->group(function () {
    Route::get('product-reviews', [ProductReviewController::class, 'adminList'])->name('admin.product-reviews.list');
    Route::put('product-reviews/{id}/status', [ProductReviewController::class, 'updateStatus'])->whereNumber('id')->name('admin.product-reviews.status');
    Route::delete('product-reviews/{id}', [ProductReviewController::class, 'destroy'])->whereNumber('id')->name('admin.product-reviews.delete');
});
