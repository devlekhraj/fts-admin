<?php

declare(strict_types=1);

namespace App\Domains\EmiBank\Requests;

use App\Domains\EmiBank\Models\EmiBank;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmiBankRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'name' => ['required', 'string', 'max:191'],
            'code' => ['required', 'string', 'max:191'],
            'tenures' => ['required', 'array'],
            'tenures.*.months' => ['required', 'integer', Rule::in(EmiBank::TENURES)],
            'tenures.*.offered' => ['required', 'boolean'],
            'tenures.*.charge_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'slug' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('emi_banks', 'slug')->ignore($id)],
            'show_on_website' => ['required', 'boolean'],
            'card_url' => ['nullable', 'url', 'max:500'],
            'card_url_direct' => ['required', 'boolean'],
            'interest_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'min_finance' => ['nullable', 'numeric', 'min:0'],
            'max_finance' => ['nullable', 'numeric', 'min:0', 'gte:min_finance'],
            'limit_multiplier' => ['nullable', 'numeric', 'min:0.1', 'max:10'],
            'offer_note' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            foreach ((array) $this->input('tenures', []) as $index => $tenure) {
                if (! empty($tenure['offered']) && (! isset($tenure['charge_percent']) || $tenure['charge_percent'] === '' || $tenure['charge_percent'] === null)) {
                    $validator->errors()->add("tenures.$index.charge_percent", 'Enter the charge for an offered tenure (0 is allowed).');
                }
            }
            if ($this->boolean('show_on_website') && trim((string) $this->input('slug')) === '') {
                $validator->errors()->add('slug', 'A URL slug is needed to show this bank on the website.');
            }
        });
    }
}
