<?php

namespace App\Repositories;

use App\Contracts\GeneralSupportSettingInterface;
use App\Models\GeneralSupportSetting;
use Illuminate\Support\Facades\DB;

class GeneralSupportSettingRepository implements GeneralSupportSettingInterface
{
    private const SETTING_ID = 1;

    public function allocationPercentage(): int
    {
        return (int) (GeneralSupportSetting::query()
            ->whereKey(self::SETTING_ID)
            ->value('allocation_percentage')
            ?? GeneralSupportSetting::DEFAULT_ALLOCATION_PERCENTAGE);
    }

    public function updateAllocationPercentage(int $percentage): int
    {
        return DB::transaction(function () use ($percentage): int {
            $setting = GeneralSupportSetting::query()->lockForUpdate()->find(self::SETTING_ID);

            if ($setting === null) {
                $setting = new GeneralSupportSetting(['allocation_percentage' => $percentage]);
                $setting->setAttribute($setting->getKeyName(), self::SETTING_ID);
            } else {
                $setting->allocation_percentage = $percentage;
            }

            $setting->save();

            return (int) $setting->allocation_percentage;
        });
    }
}
