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

    public function pledge(DonationsRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('create', Donation::class);
        $project = $this->projects->findPubliclyVisible($project->id);
        abort_unless($project, 404);

        $donation = $this->donations->pledge($request->user(), $project, $request->validated());

        return redirect()->route('donations.mine')->with(
            'status',
            $donation->paymentRecord?->method === 'cash'
                ? 'Donation submitted and awaiting cash review (testing workflow only).'
                : 'Donation and payment details submitted for admin review (testing workflow only).'
        );
    }

    public function mine(Request $request): View
    {
        $this->authorize('viewAny', Donation::class);

        return view('user.donations.index', [
            'donations' => $this->donations->forUser($request->user()),
        ]);
    }

    public function resubmitPage(Donation $donation): View
    {
        $this->authorize('resubmit', $donation);
        $donation = $this->donations->findForReview($donation->id);

        return view('user.donations.resubmit', compact('donation'));
    }

    public function resubmit(DonationsRequest $request, Donation $donation): RedirectResponse
    {
        $this->authorize('resubmit', $donation);
        $this->donations->resubmit($donation, $request->validated());

        return redirect()->route('donations.mine')
            ->with('status', 'Donation resubmitted for admin review (testing workflow only).');
    }

    public function show($id): View
    {
        $donationId = request()->route('id') ?? $id;
        $donation = $this->donations->findForReview((int) $donationId);
        $this->authorize('view', $donation);

        return view('admin.donations.show', ['data' => $donation]);
    }

    public function approve(DonationReviewRequest $request, string $roleSlug, string $donation): RedirectResponse
    {
        $this->donations->approve(
            (int) $donation,
            $request->user(),
            $request->validated('review_note')
        );

        return back()->with('status', 'Donation approved and marked received (testing workflow only).');
    }

    public function reject(DonationReviewRequest $request, string $roleSlug, string $donation): RedirectResponse
    {
        $this->donations->reject(
            (int) $donation,
            $request->user(),
            $request->validated('review_note')
        );

        return back()->with('status', 'Donation rejected. The donor can update and resubmit it.');
    }

    public function confirm(string $roleSlug, string $donation): RedirectResponse
    {
        $this->authorize('manage', Donation::class);
        $this->donations->confirm($this->donations->findById((int) $donation), request()->user());

        return back()->with('status', 'Donation approved and marked received (testing workflow only).');
    }
}
