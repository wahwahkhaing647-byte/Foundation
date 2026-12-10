@php
    $application = $application ?? $data;
    $canReview = auth()->user()->can('review assistance applications');
    $applicationRoutePrefix = request()->routeIs('role.*') ? 'role.' : '';
    $applicationRouteParams = $applicationRoutePrefix
        ? ['roleSlug' => request()->route('roleSlug')]
        : [];
@endphp

@extends('layouts.app')

@section('title', 'Review Assistance Application')
@section('description', 'Review applicant details, supporting documents, and the funding decision.')

@section('content')
@inject('currency', 'App\Services\CurrencyService')
<section class="bg-[#f5f8f6] py-10 sm:py-14">
    <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
        <a href="{{ route($applicationRoutePrefix.'financial-assistance-applications.review', $applicationRouteParams) }}"
            class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-[#1F4730]">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Back to review queue
        </a>

        <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 p-5 sm:p-7">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-[#1F4730]">Financial assistance application</p>
                    <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-950">{{ $application->project?->name }}</h1>
                    <p class="mt-2 text-sm text-slate-500">
                        Submitted {{ $application->created_at?->format('M j, Y \a\t g:i A') }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <span @class([
                        'inline-flex rounded-full px-3 py-1.5 text-sm font-semibold',
                        'bg-amber-100 text-amber-900' => $application->status?->key === 'pending',
                        'bg-emerald-100 text-emerald-900' => $application->status?->key === 'approved',
                        'bg-rose-100 text-rose-900' => $application->status?->key === 'rejected',
                        'bg-slate-100 text-slate-700' => ! in_array($application->status?->key, ['pending', 'approved', 'rejected'], true),
                    ])>{{ $application->status?->label ?? 'Unknown' }}</span>
                </div>
            </div>

            <div class="border-b border-slate-200 bg-slate-50/70 p-5 sm:p-7">
                <h2 class="text-lg font-bold text-slate-900">Applicant</h2>
                <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Name</dt><dd class="mt-1 text-sm text-slate-800">{{ $application->user?->name }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Email</dt><dd class="mt-1 text-sm text-slate-800">{{ $application->user?->email }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Phone</dt><dd class="mt-1 text-sm text-slate-800">{{ $application->contact_phone }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Household size</dt><dd class="mt-1 text-sm text-slate-800">{{ $application->family_member_count }} people</dd></div>
                    <div class="sm:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Home address</dt><dd class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-800">{{ $application->home_address }}</dd></div>
                </dl>
            </div>

            <div class="space-y-6 p-5 sm:p-7">
                <div>
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Requested amount</h2>
                    <p class="mt-1 text-2xl font-bold text-slate-950">{{ $currency->format($application->requested_amount) }}</p>
                </div>
                <div>
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Reason for assistance</h2>
                    <p class="mt-2 whitespace-pre-line text-sm leading-7 text-slate-700">{{ $application->reason }}</p>
                </div>
                <div>
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Current situation</h2>
                    <p class="mt-2 whitespace-pre-line text-sm leading-7 text-slate-700">{{ $application->current_situation }}</p>
                </div>

                @if ($application->documents->isNotEmpty())
                <div>
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Supporting documents</h2>
                    <ul class="mt-3 space-y-2">
                        @foreach ($application->documents as $document)
                        <li>
                            <a href="{{ route(
                                $applicationRoutePrefix.'financial-assistance-applications.documents.download',
                                $applicationRouteParams + ['application' => $application, 'document' => $document]
                            ) }}"
                                class="inline-flex items-center gap-2 text-sm font-semibold text-[#1F4730] underline decoration-emerald-300 underline-offset-4 hover:text-emerald-800">
                                <x-icon name="file-text" class="h-4 w-4" />
                                {{ $document->original_filename }}
                            </a>
                        </li>
                        @endforeach
                    </ul>
                </div>
                @endif

                @if ($application->review_note)
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <h2 class="text-sm font-semibold text-slate-800">Reviewer note</h2>
                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $application->review_note }}</p>
                    @if ($application->reviewer)
                    <p class="mt-2 text-xs text-slate-500">Reviewed by {{ $application->reviewer->name }} on {{ $application->reviewed_at?->format('M j, Y') }}</p>
                    @endif
                </div>
                @endif
            </div>

            @if ($canReview && $application->status?->key === 'pending')
            <div class="grid gap-5 border-t border-slate-200 bg-slate-50/70 p-5 sm:grid-cols-2 sm:p-7">
                <form method="POST" action="{{ route(
                    $applicationRoutePrefix.'financial-assistance-applications.approve',
                    $applicationRouteParams + ['application' => $application]
                ) }}" class="space-y-3">
                    @csrf
                    @method('PATCH')
                    <label for="approval_note" class="block text-sm font-semibold text-slate-700">Approval note <span class="font-normal text-slate-500">(optional)</span></label>
                    <textarea id="approval_note" name="review_note" rows="3" maxlength="2000" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm leading-6 outline-none focus:border-[#1F4730] focus:ring-4 focus:ring-emerald-900/10">{{ old('review_note') }}</textarea>
                    @error('review_note')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                    <x-primary-button type="submit">Approve application</x-primary-button>
                </form>
                <form method="POST" action="{{ route(
                    $applicationRoutePrefix.'financial-assistance-applications.reject',
                    $applicationRouteParams + ['application' => $application]
                ) }}" class="space-y-3">
                    @csrf
                    @method('PATCH')
                    <label for="rejection_note" class="block text-sm font-semibold text-slate-700">Reason for rejection <span class="text-rose-600">*</span></label>
                    <textarea id="rejection_note" name="review_note" rows="3" minlength="5" maxlength="2000" required class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm leading-6 outline-none focus:border-rose-600 focus:ring-4 focus:ring-rose-900/10">{{ old('review_note') }}</textarea>
                    @error('review_note')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                    <x-danger-button type="submit">Reject application</x-danger-button>
                </form>
            </div>
            @endif
        </div>
    </div>
</section>
@endsection
