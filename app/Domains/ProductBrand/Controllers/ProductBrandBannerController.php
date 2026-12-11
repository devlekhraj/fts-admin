<?php

declare(strict_types=1);

namespace App\Domains\ProductBrand\Controllers;

use App\Domains\File\Models\FileUsage;
use App\Domains\File\Services\FileService;
use App\Domains\File\Actions\FileUploadAction;
use App\Domains\File\Models\File;
use App\Domains\ProductBrand\Models\ProductBrand;
use App\Domains\ProductBrand\Requests\StoreBrandBannerRequest;
use App\Domains\ProductBrand\Requests\UpdateBrandBannerRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

final class ProductBrandBannerController extends Controller
{
    private const USAGE_TYPE = 'product_brands';

    public function __construct(
        private readonly FileService $fileService,
        private readonly FileUploadAction $fileUploadAction,
    ) {}

    public function store(StoreBrandBannerRequest $request, string $id): JsonResponse
    {
        $brand = ProductBrand::query()->find($id);

        if (! $brand) {
            return response()->json([
                'message' => 'Brand not found.',
            ], 404);
        }

        $validated = $request->validated();
        $image = $request->file('image');

        $meta = $this->contentMeta([
            'type' => 'banner',
            'redirect_url' => trim((string) ($validated['redirect_url'] ?? '')),
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
            'status' => (string) $validated['status'],
        ], $validated);

        $mobileImage = $request->file('mobile_image');
        if ($mobileImage) {
            $meta = $this->withMobileImage($meta, $mobileImage);
        }

        $result = $this->fileService->assign([
            'source' => 'upload',
            'usage_type' => $brand->getTable(),
            'usage_id' => $brand->id,
            'alt_text' => '',
            'meta' => $meta,
        ], $image);

        return response()->json($result['body'], (int) $result['status']);
    }

    public function update(UpdateBrandBannerRequest $request, string $id, string $fileUsageId): JsonResponse
    {
        $brand = ProductBrand::query()->find($id);

        if (! $brand) {
            return response()->json([
                'message' => 'Brand not found.',
            ], 404);
        }

        $validated = $request->validated();
        $image = $request->file('image');

        $fileUsage = FileUsage::query()
            ->where('id', $fileUsageId)
            ->where('usage_type', self::USAGE_TYPE)
            ->where('usage_id', $brand->id)
            ->first();

        if (! $fileUsage) {
            return response()->json([
                'message' => 'Brand banner not found.',
            ], 404);
        }

        $meta = is_array($fileUsage->meta) ? $fileUsage->meta : [];
        $meta['type'] = 'banner';
        $meta['redirect_url'] = trim((string) ($validated['redirect_url'] ?? ''));
        $meta['start_date'] = $validated['start_date'] ?? null;
        $meta['end_date'] = $validated['end_date'] ?? null;
        $meta['status'] = (string) $validated['status'];
        $meta = $this->contentMeta($meta, $validated);

        $mobileImage = $request->file('mobile_image');
        if ($mobileImage) {
            $meta = $this->withMobileImage($meta, $mobileImage);
        } elseif ($request->boolean('remove_mobile_image')) {
            unset($meta['mobile_file_id'], $meta['mobile_url']);
        }

        DB::transaction(function () use ($fileUsage, $image, $meta): void {
            if ($image) {
                $uploadResult = $this->fileUploadAction->execute($image, self::USAGE_TYPE);
                $newFile = $uploadResult['fileModel'] ?? null;
                if ($newFile instanceof File) {
                    $newFile->update([
                        'is_public' => true,
                    ]);
                    $fileUsage->file_id = (int) $newFile->id;
                }
            }

            $fileUsage->title = null;
            $fileUsage->alt_text = '';
            $fileUsage->meta = $meta;
            $fileUsage->save();
        });

        return response()->json([
            'message' => 'Brand banner updated successfully.',
            'data' => [
                'id' => $fileUsage->id,
            ],
        ]);
    }

    public function delete(string $id, string $fileUsageId): JsonResponse
    {
        $brand = ProductBrand::query()->find($id);

        if (! $brand) {
            return response()->json([
                'message' => 'Brand not found.',
            ], 404);
        }

        $fileUsage = FileUsage::query()
            ->where('id', $fileUsageId)
            ->where('usage_type', self::USAGE_TYPE)
            ->where('usage_id', $brand->id)
            ->whereRaw("LOWER(REPLACE(CAST(JSON_EXTRACT(meta, '$.type') AS CHAR), '\"', '')) = 'banner'")
            ->first();

        if (! $fileUsage) {
            return response()->json([
                'message' => 'Brand banner not found.',
            ], 404);
        }

        $fileUsage->delete();

        return response()->json([
            'message' => 'Brand banner deleted successfully.',
            'data' => [
                'id' => $fileUsage->id,
            ],
        ]);
    }

    /**
     * The text the storefront shows over the brand banner. Empty values are dropped so the
     * storefront falls back to its default heading, subtitle and button text.
     *
     * @param array<string, mixed> $meta
     * @param array<string, mixed> $validated
     * @return array<string, mixed>
     */
    private function contentMeta(array $meta, array $validated): array
    {
        foreach (['heading', 'subtitle', 'cta_label'] as $key) {
            $value = trim((string) ($validated[$key] ?? ''));
            if ($value === '') {
                unset($meta[$key]);
            } else {
                $meta[$key] = $value;
            }
        }

        return $meta;
    }

    /**
     * Uploads the optional phone-sized banner and records it on the banner.
     *
     * @param array<string, mixed> $meta
     * @return array<string, mixed>
     */
    private function withMobileImage(array $meta, \Illuminate\Http\UploadedFile $mobileImage): array
    {
        $uploadResult = $this->fileUploadAction->execute($mobileImage, self::USAGE_TYPE);
        $mobileFile = $uploadResult['fileModel'] ?? null;
        if (! $mobileFile instanceof File) {
            return $meta;
        }

        $mobileFile->update(['is_public' => true]);
        $meta['mobile_file_id'] = (int) $mobileFile->id;
        $meta['mobile_url'] = $mobileFile->url;

        return $meta;
    }
}
