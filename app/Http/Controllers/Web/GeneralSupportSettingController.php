<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\GeneralSupportSettingRequest;
use App\Models\GeneralSupportSetting;
use App\Services\GeneralSupportSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class GeneralSupportSettingController extends Controller
{
    public function __construct(private readonly GeneralSupportSettings $settings)
    {
        parent::__construct($settings);
    }

    public function edit(): View
    {
        $this->authorize('viewAny', GeneralSupportSetting::class);

        return view('admin.settings.general-support', [
            'allocationPercentage' => $this->settings->allocationPercentage(),
        ]);
    }

    public function save(GeneralSupportSettingRequest $request): RedirectResponse
    {
        $this->authorize('update', new GeneralSupportSetting);
        $this->settings->updateAllocationPercentage(
            (int) $request->validated('allocation_percentage')
        );

        return redirect()
            ->route('role.settings.general-support.edit', ['roleSlug' => $request->route('roleSlug')])
            ->with('status', 'General Support allocation setting updated.');
    }
}
