<?php

namespace App\Contracts;

interface GeneralSupportSettingInterface
{
    public function allocationPercentage(): int;

    public function updateAllocationPercentage(int $percentage): int;
}
