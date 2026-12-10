<?php
namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\MasterDataItem;
use App\Models\Role;
use App\Services\RoleRequestApplicationService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RoleRequestApplicationController extends Controller
{
    public function __construct(
        RoleRequestApplicationService $service
    ) {
        parent::__construct($service);
    }

    protected function buildFormData(?Model $model = null): array
    {
        return [
            ...parent::buildFormData($model),
            'roles' => Role::query()
                ->where('guard_name', 'web')
                ->whereIn('name', config('foundation.roles.approval_required', []))
                ->orderBy('name')
                ->get(),
            'documentTypes' => MasterDataItem::query()
                ->where('is_active', true)
                ->whereHas('category', fn ($query) => $query
                    ->where('key', 'document_type')
                    ->where('is_active', true))
                ->orderBy('sort_order')
                ->get(),
        ];
    }

    /**
     * Submit a role request application.
     */
    public function submit(Request $request): RedirectResponse
    {
        $data = $this->getValidatedData($request);

        $this->service->submit(
            $request->user(),
            $data
        );

        return redirect()
            ->back()
            ->with('success', 'Your role application has been submitted successfully.');
    }

    /**
     * Approve a role request application.
     */
    public function approve(
        Request $request,
        int $roleRequestApplication
    ): RedirectResponse {
        $data = $this->getValidatedData($request);

        $this->service->approve(
            $roleRequestApplication,
            $request->user(),
            $data['review_note'] ?? null
        );

        return redirect()
            ->back()
            ->with('success', 'Role application approved successfully.');
    }

    /**
     * Reject a role request application.
     */
    public function reject(
        Request $request,
        int $roleRequestApplication): RedirectResponse {
        $data = $this->getValidatedData($request);

        $this->service->reject(
            $roleRequestApplication,
            $request->user(),
            $data['review_note'] ?? null
        );

        return redirect()
            ->back()
            ->with('success', 'Role application rejected successfully.');
    }
}
