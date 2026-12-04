@extends('layouts.app')

@section('title', 'Role Applications')
@section('description', 'Review and decide on pending role requests.')

@section('content')
<section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm shadow-slate-900/[0.03]" aria-labelledby="role-applications-heading">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
        <div>
            <h2 id="role-applications-heading" class="text-sm font-semibold text-slate-800">Pending Applications</h2>
            <p class="mt-1 text-xs text-slate-500">{{ number_format($applications->total()) }} waiting for review</p>
        </div>
        <a href="{{ route('role.dashboard', ['roleSlug' => request()->route('roleSlug')]) }}"
            class="text-sm font-medium text-emerald-700 hover:text-emerald-800">Back to dashboard</a>
    </div>

    @if ($applications->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="w-full min-w-[52rem] text-left">
                <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3 sm:px-6">Applicant</th>
                        <th scope="col" class="px-4 py-3">Requested role</th>
                        <th scope="col" class="px-4 py-3">Submitted</th>
                        <th scope="col" class="px-4 py-3">Reason</th>
                        <th scope="col" class="px-5 py-3 text-right sm:px-6">Decision</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($applications as $application)
                        <tr id="application-{{ $application->id }}" class="align-top hover:bg-emerald-50/30">
                            <td class="px-5 py-4 sm:px-6">
                                <p class="text-sm font-medium text-slate-800">{{ $application->user->name ?: $application->user->email }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $application->user->email }}</p>
                            </td>
                            <td class="px-4 py-4 text-sm text-slate-600">{{ \Illuminate\Support\Str::headline($application->requestedRole->name) }}</td>
                            <td class="whitespace-nowrap px-4 py-4 text-sm text-slate-500">{{ $application->created_at?->format('M j, Y') }}</td>
                            <td class="max-w-sm px-4 py-4 text-sm leading-5 text-slate-600">
                                <p>{{ $application->request_reason }}</p>
                                @if ($application->detail)
                                    <dl class="mt-3 space-y-1 text-xs text-slate-500">
                                        @if ($application->detail->organization_name)
                                            <div><dt class="inline font-semibold">Organization:</dt> <dd class="inline">{{ $application->detail->organization_name }}</dd></div>
                                        @endif
                                        @if ($application->detail->job_title)
                                            <div><dt class="inline font-semibold">Job title:</dt> <dd class="inline">{{ $application->detail->job_title }}</dd></div>
                                        @endif
                                        @if ($application->detail->years_of_experience !== null)
                                            <div><dt class="inline font-semibold">Experience:</dt> <dd class="inline">{{ $application->detail->years_of_experience }} years</dd></div>
                                        @endif
                                        @if ($application->detail->education)
                                            <div><dt class="inline font-semibold">Education:</dt> <dd class="inline">{{ $application->detail->education }}</dd></div>
                                        @endif
                                    </dl>
                                    @if ($application->detail->experience_summary)
                                        <p class="mt-2 whitespace-pre-line text-xs leading-5 text-slate-500">{{ $application->detail->experience_summary }}</p>
                                    @endif
                                @endif
                                @if ($application->documents->isNotEmpty())
                                    <ul class="mt-3 space-y-1">
                                        @foreach ($application->documents as $document)
                                            <li>
                                                <a href="{{ route('role.role-applications.documents.download', [
                                                    'roleSlug' => request()->route('roleSlug'),
                                                    'roleRequestApplication' => $application,
                                                    'document' => $document,
                                                ]) }}" class="font-semibold text-emerald-700 hover:underline">
                                                    {{ $document->documentType?->label ?? $document->original_filename }}
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right sm:px-6">
                                <div class="flex flex-col items-end gap-2">
                                    <form method="POST" action="{{ route('role.role-applications.approve', ['roleSlug' => request()->route('roleSlug'), 'roleRequestApplication' => $application]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="inline-flex min-h-8 items-center rounded-md bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                                            Approve
                                        </button>
                                    </form>
                                    <details class="text-left">
                                        <summary class="cursor-pointer text-xs font-semibold text-rose-700 hover:text-rose-800">Reject</summary>
                                        <form method="POST" action="{{ route('role.role-applications.reject', ['roleSlug' => request()->route('roleSlug'), 'roleRequestApplication' => $application]) }}"
                                            class="mt-2 w-56 rounded-lg border border-slate-200 bg-white p-3 shadow-lg">
                                            @csrf
                                            @method('PATCH')
                                            <label for="review-note-{{ $application->id }}" class="mb-1.5 block text-xs font-medium text-slate-700">Reason for rejection</label>
                                            <textarea id="review-note-{{ $application->id }}" name="review_note" rows="3" required minlength="5" maxlength="2000"
                                                class="input-control text-xs" placeholder="Add a short explanation"></textarea>
                                            <button type="submit" class="mt-2 inline-flex min-h-8 items-center rounded-md bg-rose-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-rose-800">
                                                Confirm rejection
                                            </button>
                                        </form>
                                    </details>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
            {{ $applications->links() }}
        </div>
    @else
        <div class="px-6 py-14 text-center">
            <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-emerald-50 text-emerald-700">
                <x-icon name="check-circle" class="h-5 w-5" />
            </span>
            <h3 class="mt-3 text-sm font-semibold text-slate-800">No pending applications</h3>
            <p class="mt-1 text-sm text-slate-500">New role requests will appear here for review.</p>
        </div>
    @endif
</section>
@endsection
