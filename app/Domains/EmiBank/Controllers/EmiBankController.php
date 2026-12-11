<?php

declare(strict_types=1);

namespace App\Domains\EmiBank\Controllers;

use App\Domains\EmiBank\DTOs\EmiBankListData;
use App\Domains\EmiBank\Requests\ApproveEmiBankRequest;
use App\Domains\EmiBank\Requests\StoreEmiBankRequest;
use App\Domains\EmiBank\Requests\UpdateEmiBankRequest;
use App\Domains\EmiBank\Resources\EmiBankListResource;
use App\Domains\EmiBank\Resources\EmiBankResource;
use App\Domains\EmiBank\Services\EmiBankService;
use Illuminate\Routing\Controller;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class EmiBankController extends Controller
{
    public function __construct(
        private readonly EmiBankService $emiBankService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $data = EmiBankListData::fromArray($request->query());
        $paginator = $this->emiBankService->list($data);

        return response()->json([
            'data' => EmiBankListResource::collection($paginator->items()),
            'total' => $paginator->total(),
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
        ]);
    }

    public function show(string $id): JsonResponse
    {
        $record = $this->emiBankService->show($id);

        return response()->json(new EmiBankResource($record));
    }

    public function tenures(string $id): JsonResponse
    {
        return response()->json([
            'data' => $this->emiBankService->tenures($id),
        ]);
    }

    public function store(StoreEmiBankRequest $request): JsonResponse
    {
        // TODO: Create EMI bank.
        return response()->json([], 201);
    }

    public function update(string $id, UpdateEmiBankRequest $request): JsonResponse
    {
        $bank = \App\Domains\EmiBank\Models\EmiBank::query()->findOrFail($id);
        $validated = $request->validated();

        // the per-tenure charges keep the stored shape the storefront's EMI application already reads: {"month_6":"9.5", ...}
        $charges = [];
        foreach ($validated['tenures'] as $tenure) {
            if (! empty($tenure['offered'])) {
                $charges['month_' . (int) $tenure['months']] = (string) round((float) $tenure['charge_percent'], 2);
            }
        }

        $bank->fill([
            'name' => trim($validated['name']),
            'bank_code' => trim($validated['code']),
            'finance_amount_percentage' => $charges,
            'slug' => ($validated['slug'] ?? null) ?: null,
            'show_on_website' => (bool) $validated['show_on_website'],
            'card_url' => ($validated['card_url'] ?? null) ?: null,
            'card_url_direct' => (bool) $validated['card_url_direct'],
            'interest_percent' => (float) ($validated['interest_percent'] ?? 0),
            'min_finance' => $validated['min_finance'] ?? null,
            'max_finance' => $validated['max_finance'] ?? null,
            'limit_multiplier' => $validated['limit_multiplier'] ?? null,
            'offer_note' => isset($validated['offer_note']) ? (trim($validated['offer_note']) ?: null) : null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);
        $bank->save();

        return response()->json([
            'message' => 'EMI bank updated successfully.',
            'data' => new \App\Domains\EmiBank\Resources\EmiBankResource($bank->fresh()),
        ]);
    }

    public function approve(string $id, ApproveEmiBankRequest $request): JsonResponse
    {
        // TODO: Approve EMI bank.
        return response()->json(['id' => $id]);
    }
}
