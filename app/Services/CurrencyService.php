<?php

namespace App\Services;

use RuntimeException;

class CurrencyService
{
    private ?string $code = null;

    public function __construct(private readonly MasterDataItems $masterDataItems) {}

    public function code(): string
    {
        if ($this->code !== null) {
            return $this->code;
        }

        $currency = $this->masterDataItems->optionsForCategory('currency')->first();

        if (! $currency || ! filled($currency->value)) {
            throw new RuntimeException('An active currency must be configured in master data.');
        }

        return $this->code = trim($currency->value);
    }

    public function format(int|float|string $amount, int $decimals = 2): string
    {
        return $this->code().' '.number_format((float) $amount, $decimals);
    }
}
