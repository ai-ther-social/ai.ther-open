<?php

declare(strict_types=1);

namespace App\Services\Billing;

use App\Models\Account;

class SaveBillingAddress
{
    public function __construct(private readonly ZipCodeLookup $zipCodes) {}

    /** @param array<string, string> $attributes */
    public function handle(Account $account, array $attributes): Account
    {
        $zipcode = preg_replace('/\D/', '', $attributes['zipcode']) ?? '';

        $street = $attributes['street'];
        $neighborhood = $attributes['neighborhood'];
        $city = $attributes['city'];
        $state = $attributes['state'];

        $looked = $this->zipCodes->lookup($zipcode);

        if ($looked !== null) {
            $street = $street !== '' ? $street : $looked['street'];
            $neighborhood = $neighborhood !== '' ? $neighborhood : $looked['neighborhood'];
            $city = $looked['city'] !== '' ? $looked['city'] : $city;
            $state = $looked['state'] !== '' ? $looked['state'] : $state;
        }

        $account->update([
            'billing_tax_id' => preg_replace('/\D/', '', $attributes['tax_id']),
            'billing_zipcode' => $zipcode,
            'billing_street' => $street,
            'billing_number' => $attributes['number'],
            'billing_complement' => $attributes['complement'] ?? null,
            'billing_neighborhood' => $neighborhood,
            'billing_city' => $city,
            'billing_state' => strtoupper($state),
        ]);

        return $account;
    }
}
