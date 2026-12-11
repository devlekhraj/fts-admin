<?php

declare(strict_types=1);

namespace App\Domains\ProductBrand\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateBrandBannerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'image' => ['nullable', 'image', 'max:10240'],
            // a full http(s) URL, or a path on this site such as /emi or /category/mobile
            'redirect_url' => ['nullable', 'string', 'max:2048', 'regex:/^(https?:\/\/\S+|\/(?!\/)\S*)$/i'],
            'heading' => ['nullable', 'string', 'max:120'],
            'subtitle' => ['nullable', 'string', 'max:240'],
            'cta_label' => ['nullable', 'string', 'max:40'],
            'mobile_image' => ['nullable', 'image', 'max:10240'],
            'remove_mobile_image' => ['nullable', 'boolean'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['required', 'string', 'in:active,inactive'],
        ];
    }
}
