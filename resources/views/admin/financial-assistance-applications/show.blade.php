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
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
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

            <div class="grid gap-0 lg:grid-cols-[minmax(0,1fr)_22rem]">
                <div class="space-y-7 p-5 sm:p-7">
                    <section>
                        <h2 class="text-lg font-bold text-slate-900">Applicant details</h2>
                        <dl class="mt-4 grid gap-5 sm:grid-cols-2">
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Name</dt>
                                <dd class="mt-1 text-sm font-medium text-slate-800">{{ $application->user?->name }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Email</dt>
                                <dd class="mt-1 break-words text-sm font-medium text-slate-800">{{ $application->user?->email }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Phone</dt>
                                <dd class="mt-1 text-sm font-medium text-slate-800">{{ $application->contact_phone }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Household size</dt>
                                <dd class="mt-1 text-sm font-medium text-slate-800">
                                    {{ $application->family_member_count }}
                                    {{ (int) $application->family_member_count === 1 ? 'person' : 'people' }}
                                </dd>
                            </div>
                            <div class="sm:col-span-2">
                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Home address</dt>
                                <dd class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-800">{{ $application->home_address }}</dd>
                            </div>
                        </dl>
                    </section>

                    <section class="border-t border-slate-100 pt-6">
                        <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Reason for assistance</h2>
                        <p class="mt-2 whitespace-pre-line text-sm leading-7 text-slate-700">{{ $application->reason }}</p>
                    </section>

                    @if ($application->media->isNotEmpty())
                    <section class="border-t border-slate-100 pt-6">
                        <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Supporting documents</h2>
                        <ul class="mt-3 divide-y divide-slate-100">
                            @foreach ($application->media as $media)
                            <li class="py-3 first:pt-0 last:pb-0">
                                <a href="{{ route(
                                    $applicationRoutePrefix.'financial-assistance-applications.documents.download',
                                    $applicationRouteParams + ['application' => $application, 'document' => $media]
                                ) }}"
                                    class="inline-flex items-center gap-2 text-sm font-semibold text-[#1F4730] underline decoration-emerald-300 underline-offset-4 hover:text-emerald-800">
                                    <x-icon name="file-text" class="h-4 w-4 shrink-0" />
                                    <span class="break-all">{{ $media->original_filename }}</span>
                                </a>
                            </li>
                            @endforeach
                        </ul>
                    </section>
                    @endif

                    @if ($application->review_note)
                    <section class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <h2 class="text-sm font-semibold text-slate-800">Reviewer note</h2>
                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $application->review_note }}</p>
                        @if ($application->reviewer)
                        <p class="mt-2 text-xs text-slate-500">Reviewed by {{ $application->reviewer->name }} on {{ $application->reviewed_at?->format('M j, Y') }}</p>
                        @endif
                    </section>
                    @endif
                </div>

                <aside class="space-y-5 border-t border-slate-200 bg-slate-50/70 p-5 sm:p-7 lg:border-l lg:border-t-0">
                    <section class="rounded-2xl bg-[#163f32] p-5 text-white shadow-sm">
                        <p class="text-xs font-bold uppercase tracking-wide text-emerald-100/75">Requested amount</p>
                        <p class="mt-2 text-3xl font-bold tracking-tight">{{ $currency->format($application->requested_amount) }}</p>
                        @if ($application->approved_amount !== null)
                            <div class="mt-4 border-t border-white/15 pt-3">
                                <p class="text-xs font-bold uppercase tracking-wide text-emerald-100/75">Approved amount</p>
                                <p class="mt-1 text-xl font-bold">{{ $currency->format($application->approved_amount) }}</p>
                            </div>
                        @endif
                        <div class="mt-4 border-t border-white/15 pt-3 text-sm text-emerald-50/85">
                            <span>Case #{{ $application->getKey() }}</span>
                        </div>
                    </section>

                    @if ($canReview && $application->status?->key === 'pending')
                    <section class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Review decision</h2>
                            <p class="mt-1 text-sm text-slate-500">Approve the request or provide a reason for rejection.</p>
                        </div>

                        <form method="POST" action="{{ route(
                            $applicationRoutePrefix.'financial-assistance-applications.approve',
                            $applicationRouteParams + ['application' => $application]
                        ) }}" class="space-y-3">
                            @csrf
                            @method('PATCH')
                            <div>
                                <label for="approved_amount" class="mb-1.5 block text-sm font-semibold text-slate-700">
                                    Approved amount <span class="text-rose-600">*</span>
                                </label>
                                <input id="approved_amount" name="approved_amount" type="number" min="0.01" max="{{ $application->requested_amount }}" step="0.01" required
                                    value="{{ old('approved_amount', $application->requested_amount) }}"
                                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none focus:border-emerald-600 focus:ring-4 focus:ring-emerald-900/10">
                                <p class="mt-1 text-xs text-slate-500">Cannot exceed the requested amount of {{ $currency->format($application->requested_amount) }}.</p>
                                @error('approved_amount')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                            </div>
                            <x-primary-button class="w-full justify-center" type="submit">Approve application</x-primary-button>
                        </form>

                        <form method="POST" action="{{ route(
                            $applicationRoutePrefix.'financial-assistance-applications.reject',
                            $applicationRouteParams + ['application' => $application]
                        ) }}" class="space-y-3 border-t border-slate-100 pt-5">
                            @csrf
                            @method('PATCH')
                            <label for="rejection_note" class="block text-sm font-semibold text-slate-700">
                                Reason for rejection <span class="text-rose-600">*</span>
                            </label>
                            <textarea id="rejection_note" name="review_note" rows="4" minlength="5" maxlength="2000" required
                                class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm leading-6 outline-none focus:border-rose-600 focus:ring-4 focus:ring-rose-900/10">{{ old('review_note') }}</textarea>
                            @error('review_note')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                            <x-danger-button class="w-full justify-center" type="submit">Reject application</x-danger-button>
                        </form>
                    </section>
                    @endif
                </aside>
            </div>
        </div>
    </div>
</section>
@endsection
