<?php

namespace App\Services;

use App\Contracts\AssistanceDisbursementInterface;
use App\Contracts\FinancialAssistanceApplicationInterface;
use App\Models\AssistanceDisbursement;
use App\Models\FinancialAssistanceApplication;
use App\Models\User;
use App\Notifications\AdminResponseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AssistanceDisbursementService
{
    public function __construct(
        private readonly AssistanceDisbursementInterface $disbursements,
        private readonly FinancialAssistanceApplicationInterface $applications,
        private readonly ProjectFundTotals $fundTotals,
        private readonly ActivityLogService $activityLogs,
        private readonly NotificationRecipientService $notificationRecipients
    ) {}

    public function disbursementData(array $filters = []): array
    {
        Gate::authorize('manage disbursements');

        $status = in_array($filters['status'] ?? null, ['awaiting', 'paid', 'all'], true)
            ? $filters['status']
            : 'awaiting';
        $search = is_string($filters['search'] ?? null)
            ? mb_substr(trim($filters['search']), 0, 100)
            : '';
        $summary = $this->disbursements->disbursementSummary();
        $assistanceTotals = $this->fundTotals->assistanceSummary();
        $summary['awaiting_amount'] = $assistanceTotals['awaiting_payment'];
        $summary['paid_amount'] = $assistanceTotals['paid_assistance'];

        return [
            'applications' => $this->disbursements->getDisbursements([
                'status' => $status,
                'search' => $search,
            ]),
            'disbursementSummary' => $summary,
            'filters' => ['status' => $status, 'search' => $search],
        ];
    }

    public function findForDisbursement(int $id): FinancialAssistanceApplication
    {
        Gate::authorize('manage disbursements');

        return $this->disbursements->findForDisbursement($id);
    }

    public function savePaymentSelection(
        int $id,
        User $user,
        array $data
    ): FinancialAssistanceApplication {
        return DB::transaction(function () use ($id, $user, $data): FinancialAssistanceApplication {
            $application = $this->applications->findForUpdate($id);

            abort_unless($application->isOwnedBy($user), 403);

            if ($application->status?->key !== 'approved') {
                throw ValidationException::withMessages([
                    'application' => 'Payment details can only be submitted for approved applications.',
                ]);
            }

            $disbursement = $this->disbursements->lockForApplication($application);

            if ($disbursement?->disbursed_at !== null) {
                throw ValidationException::withMessages([
                    'payment_method' => 'Payment details cannot be changed after the administrator has paid.',
                ]);
            }

            $application->update([
                'contact_phone' => $data['contact_phone'] ?? $application->contact_phone,
            ]);

            $application->disbursement()->updateOrCreate([], [
                'payment_method' => $data['payment_method'],
                'payment_provider' => $data['payment_provider'] ?? null,
                'payment_account_holder' => $data['account_holder'] ?? null,
                'payment_account_number' => $data['account_number'] ?? null,
                'collection_date' => $data['collection_date'] ?? null,
                'collection_instructions' => $data['collection_instructions'] ?? null,
            ]);

            return $this->applications->findById($id);
        });
    }

    public function markPaid(FinancialAssistanceApplication $application, User $reviewer): void
    {
        Gate::forUser($reviewer)->authorize('manage disbursements');

        DB::transaction(function () use ($application, $reviewer): void {
            $this->applications->lockProject((int) $application->project_id);
            $lockedApplication = $this->applications->findForUpdate(
                (int) $application->getKey()
            );
            $lockedApplication->load('status.category');
            $disbursement = $this->disbursements->lockForApplication($lockedApplication);

            if (
                $lockedApplication->status?->key !== 'approved'
                || $lockedApplication->status?->category?->key !== 'financial-assistance-application-status'
            ) {
                throw ValidationException::withMessages([
                    'payment' => 'Only approved applications can be marked as paid.',
                ]);
            }

            if ($disbursement?->disbursed_at !== null) {
                throw ValidationException::withMessages([
                    'payment' => 'This application has already been marked as paid.',
                ]);
            }

            if ($lockedApplication->approved_amount === null) {
                throw ValidationException::withMessages([
                    'payment' => 'An approved amount must be recorded before payment can be marked as paid.',
                ]);
            }

            if ($disbursement === null || ! $this->hasPaymentDetails($lockedApplication, $disbursement)) {
                throw ValidationException::withMessages([
                    'payment' => 'The applicant must choose and submit a payment method before payment.',
                ]);
            }

            $disbursement->update([
                'disbursed_at' => now(),
                'disbursed_by' => $reviewer->getKey(),
            ]);

            $paidApplication = $this->applications->findById((int) $application->getKey());
            $this->activityLogs->record(
                'Marked as Paid',
                'Assistance Disbursement',
                'Assistance payment marked as paid.',
                $paidApplication,
                [
                    'amount' => $paidApplication->approved_amount,
                    'project_id' => $paidApplication->project_id,
                ]
            );

            $paidApplication->loadMissing('project');
            $projectName = $paidApplication->project?->name ?? 'your project';
            $this->notifyApplicant(
                $paidApplication,
                'Financial assistance payment sent',
                "An administrator recorded payment for your approved financial assistance application for {$projectName}.",
                'assistance_disbursement.recorded'
            );
        });
    }

    public function confirmReceipt(FinancialAssistanceApplication $application, User $user): void
    {
        abort_unless($application->isOwnedBy($user), 403);

        DB::transaction(function () use ($application): void {
            $this->applications->lockProject((int) $application->project_id);
            $lockedApplication = $this->applications->findForUpdate(
                (int) $application->getKey()
            );
            $lockedApplication->load('status.category');
            $disbursement = $this->disbursements->lockForApplication($lockedApplication);

            if (
                $lockedApplication->status?->key !== 'approved'
                || $lockedApplication->status?->category?->key !== 'financial-assistance-application-status'
                || $disbursement === null
                || $disbursement->disbursed_at === null
            ) {
                throw ValidationException::withMessages([
                    'receipt' => 'You can confirm receipt after the administrator records payment.',
                ]);
            }

            if ($disbursement->received_at !== null) {
                throw ValidationException::withMessages([
                    'receipt' => 'Receipt has already been confirmed for this application.',
                ]);
            }

            $disbursement->update([
                'received_at' => now(),
            ]);
        });
    }

    private function notifyApplicant(
        FinancialAssistanceApplication $application,
        string $title,
        string $message,
        string $event
    ): void {
        $application->loadMissing('user');
        $this->notificationRecipients->notifyAfterCommit(
            $application->user,
            new AdminResponseNotification(
                $title,
                $message,
                route('financial-assistance-applications.show', ['id' => $application->getKey()]),
                $event
            )
        );
    }

    private function hasPaymentDetails(
        FinancialAssistanceApplication $application,
        ?AssistanceDisbursement $disbursement
    ): bool {
        if ($disbursement?->payment_method === 'transfer') {
            return filled($disbursement->payment_provider)
                && filled($disbursement->payment_account_holder)
                && filled($disbursement->payment_account_number);
        }

        return $disbursement?->payment_method === 'collection'
            && filled($application->contact_phone);
    }
}
