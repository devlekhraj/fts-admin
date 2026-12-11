<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The storefront's bank EMI pages (/emi-partners, /bank-emi/{slug}) used to hard-code each bank's link, limits and
 * notes. These columns let admin manage them, next to the per-tenure charges the EMI application already reads from
 * finance_amount_percentage, so the bank pages and the EMI application always show the same terms.
 *
 * Every column is new and optional; existing columns and the EMI application are not changed. The values below are the
 * ones the bank pages showed when this was written, so the pages look the same until admin edits them.
 */
return new class extends Migration
{
    private const SEED = [
        // bank_code => [slug, card_url, card_url_direct, extra]
        'Nabil' => ['nabil-bank', 'https://nbankhome.nabilbank.com/digital-form/credit-card', true, ['min_finance' => 20000, 'max_finance' => 200000]],
        'HBL' => ['himalayan-bank', 'https://himalayanbank.com/', false, [
            'max_finance' => 500000,
            'limit_multiplier' => 2.5,
            'offer_note' => 'Himalayan Bank advertises up to 2.5 times the card limit, capped at Rs. 5,00,000. Confirm your approved limit and repayment schedule with the bank.',
        ]],
        'KBL' => ['kumari-bank', 'https://www.kumaribank.com/kumari-credit-card', true, []],
        'GIBL' => ['global-ime-bank', 'https://www.globalimebank.com/products/cards/', true, []],
        'NMB' => ['nmb-bank', 'https://nmb.com.np/np/products/cards/nmb-bank-visa-credit-card', true, []],
        'NIMB' => ['nimb', 'https://nimb.com.np', false, []],
        'Sunrise' => ['laxmi-sunrise-bank', 'https://www.laxmisunrise.com/card-services/credit-card/', true, []],
        'Prabhu' => ['prabhu-bank', 'https://www.prabhubank.com/products/cards/credit-card', true, []],
        'MBL' => ['machhapuchchhre-bank', 'https://machbank.com', false, []],
        'CIBL' => ['citizens-bank', 'https://www.ctznbank.com/products/card/visa-credit-card-domestic', true, []],
        'PCBL' => ['prime-commercial-bank', 'https://primebank.com.np', false, []],
        'SBL' => ['siddhartha-bank', null, false, []],
        'SANIMA' => ['sanima-bank', null, false, []],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('emi_banks')) {
            return;
        }

        Schema::table('emi_banks', function (Blueprint $table): void {
            if (! Schema::hasColumn('emi_banks', 'slug')) {
                $table->string('slug', 120)->nullable()->unique()->after('bank_code');
            }
            if (! Schema::hasColumn('emi_banks', 'show_on_website')) {
                $table->boolean('show_on_website')->default(false)->after('slug');
            }
            if (! Schema::hasColumn('emi_banks', 'card_url')) {
                $table->string('card_url', 500)->nullable()->after('show_on_website');
            }
            if (! Schema::hasColumn('emi_banks', 'card_url_direct')) {
                $table->boolean('card_url_direct')->default(false)->after('card_url');
            }
            if (! Schema::hasColumn('emi_banks', 'interest_percent')) {
                $table->decimal('interest_percent', 5, 2)->default(0)->after('card_url_direct');
            }
            if (! Schema::hasColumn('emi_banks', 'min_finance')) {
                $table->decimal('min_finance', 12, 2)->nullable()->after('interest_percent');
            }
            if (! Schema::hasColumn('emi_banks', 'max_finance')) {
                $table->decimal('max_finance', 12, 2)->nullable()->after('min_finance');
            }
            if (! Schema::hasColumn('emi_banks', 'limit_multiplier')) {
                $table->decimal('limit_multiplier', 5, 2)->nullable()->after('max_finance');
            }
            if (! Schema::hasColumn('emi_banks', 'offer_note')) {
                $table->text('offer_note')->nullable()->after('limit_multiplier');
            }
            if (! Schema::hasColumn('emi_banks', 'sort_order')) {
                $table->unsignedInteger('sort_order')->default(0)->after('offer_note');
            }
        });

        $order = 0;
        foreach (self::SEED as $code => [$slug, $cardUrl, $direct, $extra]) {
            $order++;
            DB::table('emi_banks')
                ->where('bank_code', $code)
                ->whereNull('slug')
                ->update(array_merge([
                    'slug' => $slug,
                    'show_on_website' => true,
                    'card_url' => $cardUrl,
                    'card_url_direct' => $direct,
                    'sort_order' => $order,
                ], $extra));
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('emi_banks')) {
            return;
        }

        Schema::table('emi_banks', function (Blueprint $table): void {
            if (Schema::hasColumn('emi_banks', 'slug')) {
                $table->dropUnique(['slug']);
            }
            foreach (['slug', 'show_on_website', 'card_url', 'card_url_direct', 'interest_percent', 'min_finance', 'max_finance', 'limit_multiplier', 'offer_note', 'sort_order'] as $column) {
                if (Schema::hasColumn('emi_banks', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
