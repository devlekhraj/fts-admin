<?php

declare(strict_types=1);

namespace App\Domains\EmiBank\Models;

use App\Support\Eloquent\BaseModel;

final class EmiBank extends BaseModel
{
    protected $table = 'emi_banks';

    protected $fillable = [
        'name',
        'bank_code',
        'finance_amount_percentage',
        'slug',
        'show_on_website',
        'card_url',
        'card_url_direct',
        'interest_percent',
        'min_finance',
        'max_finance',
        'limit_multiplier',
        'offer_note',
        'sort_order',
    ];

    protected $casts = [
        'finance_amount_percentage' => 'array',
        'show_on_website' => 'boolean',
        'card_url_direct' => 'boolean',
        'interest_percent' => 'float',
        'min_finance' => 'float',
        'max_finance' => 'float',
        'limit_multiplier' => 'float',
        'sort_order' => 'integer',
    ];

    /** The tenures (months) a bank offers, in the order the EMI application lists them. */
    public const TENURES = [6, 9, 12, 18, 24, 36];
}
