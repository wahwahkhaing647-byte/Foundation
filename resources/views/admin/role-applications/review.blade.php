@extends('layouts.app')

@section('title', request()->filled('view') ? 'Review Role Application' : 'Role Applications')
@section('description', 'Review and decide on pending role requests.')

@section('content')
@php
    $selectedApplication = $applications->firstWhere('id', (int) request()->query('view'));
    $reviewUrl = route('role.role-applications.review', ['roleSlug' => request()->route('roleSlug')]);
    $selectedStatusKey = $selectedApplication?->status?->key;
    $selectedStatusLabel = $selectedApplication?->status?->label
        ?? $selectedApplication?->status?->value
        ?? \Illuminate\Support\Str::headline($selectedStatusKey ?? 'Unknown');
@endphp

@if ($selectedApplication)
    <section class="bg-[#f5f8f6] py-8 sm:py-10">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <a href="{{ $reviewUrl }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-[#1F4730]">
                <x-icon name="arrow-left" class="h-4 w-4" />
                Back to review queue
            </a>

            <div class="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 p-5 sm:p-7">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-[#1F4730]">Role application</p>
                        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-950">{{ \Illuminate\Support\Str::headline($selectedApplication->requestedRole->name) }}</h1>
                        <p class="mt-2 text-sm text-slate-500">Submitted {{ $selectedApplication->created_at?->format('M j, Y \\a\\t g:i A') }}</p>
                    </div>
                    <span @class([
                        'inline-flex rounded-full px-3 py-1.5 text-sm font-semibold',
                        'bg-amber-100 text-amber-900' => $selectedStatusKey === 'pending',
                        'bg-emerald-100 text-emerald-900' => $selectedStatusKey === 'approved',
                        'bg-rose-100 text-rose-900' => $selectedStatusKey === 'rejected',
                        'bg-slate-100 text-slate-700' => ! in_array($selectedStatusKey, ['pending', 'approved', 'rejected'], true),
                    ])>{{ $selectedStatusLabel }}</span>
                </div>

                <div class="grid gap-0 lg:grid-cols-[minmax(0,1fr)_22rem]">
                    <div class="space-y-7 p-5 sm:p-7">
                        <section>
                            <h2 class="text-lg font-bold text-slate-900">Applicant details</h2>
                            <dl class="mt-4 grid gap-5 sm:grid-cols-2">
                                <div>
                                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Name</dt>
                                    <dd class="mt-1 text-sm font-medium text-slate-800">{{ $selectedApplication->user->name ?: 'Not provided' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Email</dt>
                                    <dd class="mt-1 break-words text-sm font-medium text-slate-800">{{ $selectedApplication->user->email }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Requested role</dt>
                                    <dd class="mt-1 text-sm font-medium text-slate-800">{{ \Illuminate\Support\Str::headline($selectedApplication->requestedRole->name) }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Submitted</dt>
                                    <dd class="mt-1 text-sm font-medium text-slate-800">{{ $selectedApplication->created_at?->format('M j, Y') }}</dd>
                                </div>
                            </dl>
                        </section>

                        <div class="space-y-5 border-t border-slate-100 pt-6">
                            <x-role-applications.application-details
                                :application="$selectedApplication"
                                download-route="role.role-applications.documents.download"
                                :role-slug="request()->route('roleSlug')"
                            />
                        </div>
                    </div>

                    <aside class="space-y-5 border-t border-slate-200 bg-slate-50/70 p-5 sm:p-7 lg:border-l lg:border-t-0">
                        <section class="rounded-2xl bg-[#163f32] p-5 text-white shadow-sm">
                            <p class="text-xs font-bold uppercase tracking-wide text-emerald-100/75">Application</p>
                            <p class="mt-2 text-2xl font-bold tracking-tight">Case #{{ $selectedApplication->getKey() }}</p>
                            <p class="mt-2 text-sm text-emerald-50/85">{{ \Illuminate\Support\Str::headline($selectedApplication->requestedRole->name) }}</p>
                        </section>

                        @if ($selectedStatusKey === 'pending')
                            <section class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5">
                                <div>
                                    <h2 class="text-base font-bold text-slate-900">Review decision</h2>
                                    <p class="mt-1 text-sm text-slate-500">Approve the request or provide a reason for rejection.</p>
                                </div>

                                <form method="POST" action="{{ route('role.role-applications.approve', ['roleSlug' => request()->route('roleSlug'), 'roleRequestApplication' => $selectedApplication]) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="inline-flex min-h-10 w-full items-center justify-center rounded-lg bg-emerald-700 px-4 text-sm font-semibold text-white hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">Approve application</button>
                                </form>

                                <form method="POST" action="{{ route('role.role-applications.reject', ['roleSlug' => request()->route('roleSlug'), 'roleRequestApplication' => $selectedApplication]) }}" class="space-y-3 border-t border-slate-100 pt-5">
                                    @csrf
                                    @method('PATCH')
                                    <label for="review-note" class="block text-sm font-semibold text-slate-700">Reason for rejection <span class="text-rose-600">*</span></label>
                                    <textarea id="review-note" name="review_note" rows="4" minlength="5" maxlength="2000" required class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm leading-6 outline-none focus:border-rose-600 focus:ring-4 focus:ring-rose-900/10">{{ old('review_note') }}</textarea>
                                    @error('review_note')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                                    <button type="submit" class="inline-flex min-h-10 w-full items-center justify-center rounded-lg border border-rose-200 px-4 text-sm font-semibold text-rose-700 hover:bg-rose-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-600 focus-visible:ring-offset-2">Reject application</button>
                                </form>
                            </section>
                        @else
                            <section class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5">
                                <h2 class="text-base font-bold text-slate-900">Review outcome</h2>
                                <p class="text-sm text-slate-600">
                                    This application was {{ strtolower($selectedStatusLabel) }}.
                                </p>
                                @if ($selectedApplication->reviewed_at)
                                    <p class="text-xs text-slate-500">
                                        Reviewed {{ $selectedApplication->reviewed_at->format('M j, Y \\a\\t g:i A') }}
                                    </p>
                                @endif
                                @if ($selectedApplication->review_note)
                                    <div class="border-t border-slate-100 pt-3">
                                        <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">Review note</h3>
                                        <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $selectedApplication->review_note }}</p>
                                    </div>
                                @endif
                            </section>
                        @endif
                    </aside>
                </div>
            </div>
        </div>
    </section>
@else
    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm shadow-slate-900/[0.03]" aria-labelledby="role-applications-heading">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
            <div>
                <h2 id="role-applications-heading" class="text-base font-semibold text-slate-900">Role applications</h2>
                <p class="mt-1 text-sm text-slate-500">{{ number_format($applications->total()) }} {{ \Illuminate\Support\Str::plural('application', $applications->total()) }} in total</p>
            </div>
            <a href="{{ route('role.dashboard', ['roleSlug' => request()->route('roleSlug')]) }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-800">Back to dashboard</a>
        </div>

        @if ($applications->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[60rem] table-fixed text-left">
                    <caption class="sr-only">All role applications and their review status</caption>
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="w-[21%] px-5 py-3 sm:px-6">Applicant</th>
                            <th scope="col" class="w-[15%] px-4 py-3">Requested role</th>
                            <th scope="col" class="w-[12%] px-4 py-3">Status</th>
                            <th scope="col" class="w-[12%] px-4 py-3">Submitted</th>
                            <th scope="col" class="w-[26%] px-4 py-3">Reason</th>
                            <th scope="col" class="w-[14%] px-5 py-3 text-right sm:px-6">Details</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($applications as $application)
                            <tr id="application-{{ $application->id }}" class="align-middle hover:bg-emerald-50/30">
                                <td class="px-5 py-4 sm:px-6">
                                    <p class="font-medium text-slate-900">{{ $application->user->name ?: $application->user->email }}</p>
                                    <p class="mt-0.5 text-sm text-slate-500">{{ $application->user->email }}</p>
                                </td>
                                <td class="px-4 py-4 text-sm font-medium text-slate-700">{{ \Illuminate\Support\Str::headline($application->requestedRole->name) }}</td>
                                @php($statusKey = $application->status?->key)
                                <td class="px-4 py-4">
                                    <span @class([
                                        'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                        'bg-amber-100 text-amber-900' => $statusKey === 'pending',
                                        'bg-emerald-100 text-emerald-900' => $statusKey === 'approved',
                                        'bg-rose-100 text-rose-900' => $statusKey === 'rejected',
                                        'bg-slate-100 text-slate-700' => ! in_array($statusKey, ['pending', 'approved', 'rejected'], true),
                                    ])>
                                        {{ $application->status?->label ?? $application->status?->value ?? \Illuminate\Support\Str::headline($statusKey ?? 'Unknown') }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-sm text-slate-600">{{ $application->created_at?->format('M j, Y') }}</td>
                                <td class="overflow-hidden px-4 py-4 text-sm text-slate-600">
                                    <p class="truncate" title="{{ $application->request_reason }}">{{ $application->request_reason }}</p>
                                </td>
                                <td class="px-5 py-4 text-right sm:px-6">
                                    <a href="{{ $reviewUrl.'?'.http_build_query(['view' => $application->getKey(), 'page' => $applications->currentPage()]) }}"
                                        class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-md border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                                        View
                                        <x-icon name="eye" class="h-3.5 w-3.5" />
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-4 sm:px-6">{{ $applications->links() }}</div>
        @else
            <div class="px-6 py-14 text-center">
                <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-emerald-50 text-emerald-700"><x-icon name="check-circle" class="h-5 w-5" /></span>
                <h3 class="mt-3 font-semibold text-slate-900">No role applications yet</h3>
                <p class="mt-1 text-sm text-slate-500">New role requests and their review outcomes will appear here.</p>
            </div>
        @endif
    </section>
@endif
@endsection
