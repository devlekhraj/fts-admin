<?php

declare(strict_types=1);

namespace App\Domains\EmiBank\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class EmiBankListResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->bank_code,
            'slug' => $this->slug,
            'show_on_website' => (bool) $this->show_on_website,
            'created_at' => $this->created_at,
        ];
    }
}
