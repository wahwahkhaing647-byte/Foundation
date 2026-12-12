<?php
namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\DonationReviewRequest;
use App\Http\Requests\DonationsRequest;
use App\Models\Donation;
use App\Models\Project;
use App\Services\Donations;
use App\Services\Projects;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DonationController extends Controller
{
    public function __construct(
        private readonly Donations $donations,
        private readonly Projects $projects
    ) {
        parent::__construct($donations);
    }

    public function create(Project $project): View
    {
        $this->authorize('create', Donation::class);
        $project = $this->projects->findPubliclyVisible($project->id);
        abort_unless($project && $project->isDonationOpen(), 404);

        return view('user.donations.create', compact('project'));
    }

    public function userStore(DonationsRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('create', Donation::class);
        $project = $this->projects->findPubliclyVisible($project->id);
        abort_unless($project, 404);

        $donation = $this->donations->store($request->user(), $project, $request->validated());

        $messageKey = $donation->paymentRecord?->method === 'cash'
            ? 'DONATION_CASH_SUBMITTED'
            : 'DONATION_SUBMITTED';

        return redirect()->route('donations.mine')
            ->with('status', $this->donationMessage($messageKey));
    }

    public function userDonationHistory(Request $request): View
    {
        $this->authorize('viewAny', Donation::class);

        return view('user.donations.index', [
            'donations' => $this->donations->forUser($request->user()),
        ]);
    }

    public function userResubmitPage(Donation $donation): View
    {
        $this->authorize('resubmit', $donation);
        $donation = $this->donations->findForReview($donation->id);

        return view('user.donations.resubmit', compact('donation'));
    }

    public function userResubmit(DonationsRequest $request, Donation $donation): RedirectResponse
    {
        $this->authorize('resubmit', $donation);
        $this->donations->resubmit($donation, $request->validated());

        return redirect()->route('donations.mine')
            ->with('status', $this->donationMessage('DONATION_RESUBMITTED'));
    }

    public function approve(DonationReviewRequest $request, string $roleSlug, string $donation): RedirectResponse
    {
        $this->donations->approve(
            (int) $donation,
            $request->user(),
            $request->validated('review_note')
        );

        return back()->with('status', $this->donationMessage('DONATION_APPROVED'));
    }

    public function reject(DonationReviewRequest $request, string $roleSlug, string $donation): RedirectResponse
    {
        $this->donations->reject(
            (int) $donation,
            $request->user(),
            $request->validated('review_note')
        );

        return back()->with('status', $this->donationMessage('DONATION_REJECTED'));
    }

    public function confirm(string $roleSlug, string $donation): RedirectResponse
    {
        $this->authorize('manage', Donation::class);
        $this->donations->confirm($this->donations->findById((int) $donation), request()->user());

        return back()->with('status', $this->donationMessage('DONATION_APPROVED'));
    }

    private function donationMessage(string $key): string
    {
        return $this->customMessages->getMessage($this->customVariables->get($key));
    }
}
