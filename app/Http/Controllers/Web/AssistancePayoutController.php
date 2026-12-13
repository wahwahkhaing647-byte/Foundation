<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\FinancialAssistancePaymentSelectionRequest;
use App\Models\FinancialAssistanceApplication;
use App\Services\FinancialAssistanceApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AssistancePayoutController extends Controller
{
    public function __construct(
        private readonly FinancialAssistanceApplicationService $applications
    ) {
        parent::__construct($applications);
    }

    public function savePaymentSelection(
        FinancialAssistancePaymentSelectionRequest $request
    ): RedirectResponse {
        $application = $this->applications->savePaymentSelection(
            (int) $request->route('id'),
            $request->user(),
            $request->validated()
        );

        return redirect()
            ->route('financial-assistance-applications.show', ['id' => $application->getKey()])
            ->with('success', 'Payment method saved. The administrator will process the payment.');
    }

    public function markPaid(
        Request $request,
        FinancialAssistanceApplication $application
    ): RedirectResponse {
        return $this->markApplicationPaid($request, $application);
    }

    public function markPaidForRole(
        Request $request,
        string $roleSlug,
        FinancialAssistanceApplication $application
    ): RedirectResponse {
        return $this->markApplicationPaid($request, $application, $roleSlug);
    }

    private function markApplicationPaid(
        Request $request,
        FinancialAssistanceApplication $application,
        ?string $roleSlug = null
    ): RedirectResponse {
        $this->applications->markPaid($application, $request->user());

        return $this->redirectToReview($request, $application, $roleSlug)
            ->with('success', 'Payment recorded. The fund balance has been updated; receipt confirmation records delivery.');
    }

    public function confirmReceipt(
        Request $request,
        FinancialAssistanceApplication $application
    ): RedirectResponse {
        $this->applications->confirmReceipt($application, $request->user());

        return redirect()
            ->route('financial-assistance-applications.show', ['id' => $application->getKey()])
            ->with('success', 'Receipt confirmed. Thank you.');
    }

    private function redirectToReview(
        Request $request,
        FinancialAssistanceApplication $application,
        ?string $roleSlug = null
    ): RedirectResponse {
        $roleSlug ??= $request->route('roleSlug');
        $routePrefix = $roleSlug ? 'role.' : '';
        $parameters = $roleSlug
            ? ['roleSlug' => $roleSlug, 'id' => $application->getKey()]
            : ['id' => $application->getKey()];

        return redirect()->route($routePrefix.'financial-assistance-applications.review.show', $parameters);
    }
}
