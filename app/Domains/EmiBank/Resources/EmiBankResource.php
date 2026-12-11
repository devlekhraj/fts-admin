<?php

declare(strict_types=1);

namespace App\Domains\EmiBank\Resources;

use App\Domains\EmiBank\Models\EmiBank;
use Illuminate\Http\Resources\Json\JsonResource;

class EmiBankResource extends JsonResource
{
    public function toArray($request): array
    {
        $charges = is_array($this->finance_amount_percentage) ? $this->finance_amount_percentage : [];
        $tenures = [];
        foreach (EmiBank::TENURES as $months) {
            $raw = $charges['month_' . $months] ?? null;
            // a month is offered when it has a charge set, including an explicit 0
            $tenures[] = [
                'months' => $months,
                'offered' => $raw !== null && trim((string) $raw) !== '',
                'charge_percent' => $raw !== null && trim((string) $raw) !== '' ? (float) $raw : null,
            ];
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->bank_code,
            'tenures' => $tenures,
            'slug' => $this->slug,
            'show_on_website' => (bool) $this->show_on_website,
            'card_url' => $this->card_url,
            'card_url_direct' => (bool) $this->card_url_direct,
            'interest_percent' => (float) ($this->interest_percent ?? 0),
            'min_finance' => $this->min_finance,
            'max_finance' => $this->max_finance,
            'limit_multiplier' => $this->limit_multiplier,
            'offer_note' => $this->offer_note,
            'sort_order' => (int) ($this->sort_order ?? 0),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
