<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\ContactMessageSubmissionRequest;
use App\Http\Requests\ContactMessageFilterRequest;
use App\Http\Requests\ContactMessageStatusUpdateRequest;
use App\Services\ContactMessages;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Http\Request;

class ContactMessageController extends Controller
{
    public function __construct(private readonly ContactMessages $contactMessages)
    {
        parent::__construct($contactMessages);
    }

    public function index(): View
    {
        return view('pages.contact');
    }

    public function submit(ContactMessageSubmissionRequest $request): RedirectResponse
    {
        $this->contactMessages->submit(
            $request->user(),
            $request->validated()
        );

        return redirect()
            ->route('public.contact')
            ->with('success', 'Thank you. Your message has been submitted successfully.');
    }

    public function adminIndex(ContactMessageFilterRequest $request): View
    {
        $this->authorize('viewAny', \App\Models\ContactMessage::class);

        return view('admin.contact-messages.index', [
            ...$this->contactMessages->getAdminIndexData($request->validated()),
        ]);
    }

    public function adminShow(Request $request): View
    {
        $contactMessage = (int) $request->route('contactMessage');
        $message = $this->contactMessages->findForAdmin($contactMessage);
        $this->authorize('view', $message);

        return view('admin.contact-messages.show', [
            'contactMessage' => $message,
            'validNextStatuses' => $this->contactMessages->validNextStatuses($message),
        ]);
    }

    public function adminUpdateStatus(
        ContactMessageStatusUpdateRequest $request
    ): RedirectResponse {
        $contactMessageId = (int) $request->route('contactMessage');
        $message = $this->contactMessages->findForAdmin($contactMessageId);
        $this->authorize('update', $message);

        $this->contactMessages->updateStatus(
            $contactMessageId,
            (int) $request->validated('status_id'),
            $request->user()
        );

        return redirect()
            ->back()
            ->with('success', 'Contact message status has been updated successfully.');
    }
}
