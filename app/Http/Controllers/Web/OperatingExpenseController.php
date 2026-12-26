<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\OperatingExpensePaymentRequest;
use App\Http\Requests\OperatingExpenseRequest;
use App\Http\Requests\OperatingExpenseReviewRequest;
use App\Models\Media;
use App\Models\OperatingExpense;
use App\Models\OperatingExpensePayment;
use App\Models\User;
use App\Services\OperatingExpenses;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OperatingExpenseController extends Controller
{
    public function __construct(private readonly OperatingExpenses $expenses)
    {
        parent::__construct($expenses);
    }

    public function indexExpenses(Request $request, string $roleSlug): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:draft,pending,approved,rejected,paid,cancelled'],
        ]);

        return view('admin.operating-expenses.index', $this->expenses->indexData($filters));
    }

    public function createExpensePage(): View
    {
        $this->authorize('create', OperatingExpense::class);

        return view('admin.operating-expenses.create', $this->expenses->createData());
    }

    public function storeExpense(OperatingExpenseRequest $request, string $roleSlug): RedirectResponse
    {
        $this->authorize('create', OperatingExpense::class);
        $expense = $this->expenses->create($request->user(), $request->validated());

        return redirect()
            ->route('role.operating-expenses.show', [
                'roleSlug' => $request->route('roleSlug'),
                'operatingExpense' => $expense->getKey(),
            ])
            ->with('status', 'Operating expense draft created.');
    }

    public function edit(string $roleSlug, OperatingExpense $operatingExpense): View
    {
        $this->authorize('update', $operatingExpense);

        return view('admin.operating-expenses.edit', $this->expenses->editData((int) $operatingExpense->getKey()));
    }

    public function updateExpense(
        OperatingExpenseRequest $request,
        string $roleSlug,
        OperatingExpense $operatingExpense
    ): RedirectResponse {
        $expense = $this->expenses->update(
            (int) $operatingExpense->getKey(),
            $request->user(),
            $request->validated()
        );

        return $this->expenseRedirect($request, $expense)->with('status', 'Operating expense updated.');
    }

    public function showExpense(string $roleSlug, OperatingExpense $operatingExpense): View
    {
        return view('admin.operating-expenses.show', [
            ...$this->expenses->detailData((int) $operatingExpense->getKey()),
            'paymentMethods' => OperatingExpensePayment::METHODS,
        ]);
    }

    public function submit(
        OperatingExpenseRequest $request,
        string $roleSlug,
        OperatingExpense $operatingExpense
    ): RedirectResponse {
        $expense = $this->expenses->submit((int) $operatingExpense->getKey(), $request->user());

        return $this->expenseRedirect($request, $expense)->with('status', 'Operating expense submitted for approval.');
    }

    public function review(
        OperatingExpenseReviewRequest $request,
        string $roleSlug,
        OperatingExpense $operatingExpense
    ): RedirectResponse {
        $expense = $this->expenses->review(
            (int) $operatingExpense->getKey(),
            $request->user(),
            (string) $request->validated('decision'),
            $request->validated('review_note')
        );

        return $this->expenseRedirect($request, $expense)->with('status', 'Operating expense review recorded.');
    }

    public function cancel(
        OperatingExpenseRequest $request,
        string $roleSlug,
        OperatingExpense $operatingExpense
    ): RedirectResponse {
        $expense = $this->expenses->cancel(
            (int) $operatingExpense->getKey(),
            $request->user(),
            $request->validated('cancel_note')
        );

        return $this->expenseRedirect($request, $expense)->with('status', 'Operating expense cancelled.');
    }

    public function recordPayment(
        OperatingExpensePaymentRequest $request,
        string $roleSlug,
        OperatingExpense $operatingExpense
    ): RedirectResponse {
        $expense = $this->expenses->recordPayment(
            (int) $operatingExpense->getKey(),
            $request->user(),
            $request->validated()
        );

        return $this->expenseRedirect($request, $expense)->with('status', 'Operating expense payment recorded.');
    }

    public function downloadDocument(
        string $roleSlug,
        OperatingExpense $operatingExpense,
        Media $media
    ): StreamedResponse {
        $this->authorize('view', $operatingExpense);

        $belongsToExpense = $media->mediable_type === $operatingExpense->getMorphClass()
            && (int) $media->mediable_id === (int) $operatingExpense->getKey();
        $belongsToPayment = $operatingExpense->payment
            && $media->mediable_type === $operatingExpense->payment->getMorphClass()
            && (int) $media->mediable_id === (int) $operatingExpense->payment->getKey();

        abort_unless($belongsToExpense || $belongsToPayment, 404);
        abort_unless(Storage::disk('private')->exists($media->url), 404);

        return Storage::disk('private')->download(
            $media->url,
            $media->original_filename ?: basename($media->url),
            [
                'Content-Type' => $media->mime_type ?: 'application/octet-stream',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public function downloadSupportingDocument(
        string $roleSlug,
        OperatingExpense $operatingExpense,
        Media $media
    ): StreamedResponse {
        $document = $this->expenses->findSupportingDocumentForDownload($operatingExpense, $media);
        abort_unless(Storage::disk('private')->exists($document->url), 404);

        return Storage::disk('private')->download(
            $document->url,
            $document->original_filename ?: basename($document->url),
            [
                'Content-Type' => $document->mime_type ?: 'application/octet-stream',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public function notificationAction(
        Request $request,
        User $recipient,
        OperatingExpense $operatingExpense,
        string $action
    ): RedirectResponse {
        abort_unless($request->user()?->is($recipient), 403);
        $destination = $this->expenses->notificationActionDestination(
            $recipient,
            $operatingExpense,
            $request->session()->get('active_role_id'),
            $action
        );

        if ($destination === null) {
            return $this->notificationActionFallback();
        }

        return redirect()->to($destination);
    }

    private function expenseRedirect(
        Request $request,
        OperatingExpense $expense
    ): RedirectResponse {
        return redirect()->route('role.operating-expenses.show', [
            'roleSlug' => $request->route('roleSlug'),
            'operatingExpense' => $expense->getKey(),
        ]);
    }

    private function notificationActionFallback(): RedirectResponse
    {
        return redirect()->route('notifications.index')
            ->with('status', 'This expense action is not available for your active role.');
    }
}
