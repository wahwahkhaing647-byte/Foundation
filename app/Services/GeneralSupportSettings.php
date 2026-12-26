<?php

namespace App\Services;

use App\Contracts\GeneralSupportSettingInterface;
use Illuminate\Validation\ValidationException;

class GeneralSupportSettings
{
    public function __construct(private readonly GeneralSupportSettingInterface $settings) {}

    public function allocationPercentage(): int
    {
        return $this->settings->allocationPercentage();
    }

    public function updateAllocationPercentage(int $percentage): int
    {
        if ($percentage < 10 || $percentage > 100) {
            throw ValidationException::withMessages([
                'allocation_percentage' => 'The allocation percentage must be between 10 and 100.',
            ]);
        }

        return $this->settings->updateAllocationPercentage($percentage);
    }
}
